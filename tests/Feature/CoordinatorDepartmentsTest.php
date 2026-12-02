<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\CycleStatus;
use App\Enums\EvaluationClassification;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\TemplateQuestion;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class CoordinatorDepartmentsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_migration_backfills_legacy_primary_sectors_once_and_only_for_coordinators(): void
    {
        $department = Department::factory()->create();
        $legacy = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);
        $legacy->coordinatorDepartments()->detach();
        $withoutSector = User::factory()->create(['role' => UserRole::Coordenador]);
        $staff = User::factory()->for($department)->create();
        $department->delete();
        $migration = require database_path('migrations/2026_12_02_145833_create_coordinator_department_table.php');

        $migration->backfill();
        $migration->backfill();

        $foreignKeys = collect(Schema::getForeignKeys('coordinator_department'))
            ->mapWithKeys(fn (array $key): array => [$key['columns'][0] => $key['foreign_table']])->sortKeys()->all();
        $this->assertSame(['assigned_by' => 'users', 'department_id' => 'departments', 'user_id' => 'users'], $foreignKeys);
        $this->assertDatabaseCount('coordinator_department', 1);
        $this->assertDatabaseHas('coordinator_department', [
            'user_id' => $legacy->id, 'department_id' => $department->id, 'assigned_by' => null,
        ]);
        $this->assertDatabaseMissing('coordinator_department', ['user_id' => $withoutSector->id]);
        $this->assertDatabaseMissing('coordinator_department', ['user_id' => $staff->id]);
        $this->assertSame($department->id, $legacy->refresh()->department_id);
    }

    public function test_database_prevents_duplicate_links(): void
    {
        $department = Department::factory()->create();
        $coordinator = $this->coordinator($department);

        $this->expectException(UniqueConstraintViolationException::class);
        $coordinator->coordinatorDepartments()->attach($department->id);
    }

    public function test_superadmin_creates_links_changes_the_primary_and_clears_links_on_role_change(): void
    {
        [$first, $second, $third] = Department::factory()->count(3)->create()->all();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $this->actingAs($admin);

        $this->get(route('panel.module', ['section' => 'usuarios']))->assertOk()
            ->assertSee('Setores vinculados')->assertSee('Setor principal')->assertSee('Confirmar alterações');
        $id = $this->postJson(route('users.store'), [
            'name' => 'Coordenação', 'email' => 'coordenacao-setores@example.test', 'role' => 'coordenador',
            'department_id' => $first->id, 'department_ids' => [$first->id, (string) $second->id],
            'password' => 'Senha-inicial-01', 'password_confirmation' => 'Senha-inicial-01',
        ])->assertCreated()->assertJsonPath('department_id', $first->id)
            ->assertJsonPath('approval_status', 'pending')->assertJsonCount(2, 'coordinator_departments')->json('id');
        $this->assertSame($id, $second->coordinators()->sole()->id);
        $this->assertDatabaseHas('coordinator_department', ['user_id' => $id, 'department_id' => $second->id, 'assigned_by' => $admin->id]);
        $this->getJson(route('users.index', ['department_id' => $second->id]))->assertOk()->assertJsonPath('data.0.id', $id);

        $this->patchJson(route('users.update', $id), [
            'department_id' => $third->id, 'department_ids' => [$second->id, $third->id],
        ])->assertOk()->assertJsonPath('department_id', $third->id)->assertJsonCount(2, 'coordinator_departments');
        $this->assertDatabaseMissing('coordinator_department', ['user_id' => $id, 'department_id' => $first->id]);
        $this->getJson(route('users.show', $id))->assertOk()
            ->assertJsonFragment(['id' => $third->id, 'name' => $third->name, 'is_available' => true]);

        $this->patchJson(route('users.update', $id), ['role' => 'rh'])->assertOk()
            ->assertJsonPath('department_id', $third->id)->assertJsonCount(0, 'coordinator_departments');
        $this->assertDatabaseMissing('coordinator_department', ['user_id' => $id]);
    }

    public function test_assignments_require_a_primary_member_and_reject_invalid_or_unavailable_sectors(): void
    {
        [$primary, $other, $inactive, $deleted] = Department::factory()->count(4)->create()->all();
        $inactive->update(['is_active' => false]);
        $deleted->delete();
        $coordinator = $this->coordinator($primary);
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $this->actingAs($admin);
        $path = route('users.update', $coordinator);

        $this->patchJson($path, ['department_ids' => []])->assertUnprocessable()->assertJsonValidationErrors('department_ids');
        $this->patchJson($path, ['department_ids' => [$other->id]])->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson($path, ['department_id' => null])->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson($path, ['department_ids' => [$primary->id, (string) $primary->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('department_ids.0');
        foreach ([$inactive, $deleted] as $unavailable) {
            $this->patchJson($path, ['department_ids' => [$primary->id, $unavailable->id]])
                ->assertUnprocessable()->assertJsonValidationErrors('department_ids');
        }
        $this->patchJson($path, ['department_ids' => [$primary->id], 'assigned_by' => $admin->id])
            ->assertUnprocessable()->assertJsonValidationErrors('assigned_by');
        $this->patchJson(route('users.update', User::factory()->create()), ['role' => 'coordenador'])
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $legacy = User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);
        $this->postJson(route('users.approve', $legacy))->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->assertDatabaseCount('coordinator_department', 1);
        $this->assertSame($primary->id, $coordinator->refresh()->department_id);
    }

    #[TestWith([UserRole::Rh])]
    #[TestWith([UserRole::Secretario])]
    #[TestWith([UserRole::Subsecretario])]
    #[TestWith([UserRole::Coordenador])]
    public function test_other_profiles_cannot_read_or_change_assignments(UserRole $role): void
    {
        [$primary, $outside] = Department::factory()->count(2)->create()->all();
        $actor = User::factory()->for($primary)->create(['role' => $role]);
        $this->actingAs($actor);

        $this->getJson(route('users.show', $actor))->assertForbidden();
        $this->patchJson(route('users.update', $actor), [
            'department_id' => $outside->id, 'department_ids' => [$outside->id],
        ])->assertForbidden();
        $this->assertDatabaseMissing('coordinator_department', ['user_id' => $actor->id, 'department_id' => $outside->id]);
    }

    public function test_coordinator_can_work_in_both_sectors_but_cannot_transfer_or_use_external_ids(): void
    {
        [$primary, $additional, $external] = Department::factory()->count(3)->create()->all();
        $coordinator = $this->coordinator($primary, $additional);
        $first = Employee::factory()->for($primary)->create();
        $second = Employee::factory()->for($additional)->create();
        $outside = Employee::factory()->for($external)->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $standard = EvaluationTemplate::factory()->standard()->create();
        $officialQuestion = TemplateQuestion::factory()->for($standard)->create();
        $template = EvaluationTemplate::factory()->for($second->jobTitle)->for($additional)->create();
        $question = TemplateQuestion::factory()->for($template)->create();
        $this->actingAs($coordinator);

        $this->getJson(route('departments.index'))->assertOk()->assertJsonPath('total', 2);
        $this->getJson(route('departments.show', $additional))->assertOk();
        $this->getJson(route('departments.show', $external))->assertForbidden();
        $this->getJson(route('employees.index'))->assertOk()->assertJsonPath('total', 2);
        $this->getJson(route('employees.index', ['search' => $second->formatted_cpf]))
            ->assertOk()->assertJsonPath('data.0.id', $second->id);
        $this->getJson(route('employees.index', ['search' => $outside->formatted_cpf]))->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('employees.show', $first))->assertOk();
        $this->getJson(route('employees.show', $outside))->assertForbidden();
        $this->getJson(route('employees.edit', $outside))->assertForbidden();
        $this->patchJson(route('employees.update', $second), ['name' => 'Nome alterado'])->assertOk();
        $this->patchJson(route('employees.update', $second), ['department_id' => $primary->id])->assertForbidden();
        $this->patchJson(route('employees.update', $outside), ['department_id' => $additional->id])->assertForbidden();
        $new = Employee::factory()->for($additional)->for($second->jobTitle)->make();
        $fields = $new->only(['name', 'cpf', 'department_id', 'job_title_id']);
        $this->postJson(route('employees.store'), [...$fields, 'department_id' => $external->id])->assertForbidden();
        $this->postJson(route('employees.store'), $fields)->assertCreated()->assertJsonPath('department_id', $additional->id);

        $this->getJson(route('evaluations.eligible', $cycle))->assertOk()->assertJsonPath('total', 3);
        $this->getJson(route('evaluations.questionnaire', [$cycle, $outside]))->assertForbidden();
        $this->postJson(route('evaluations.store', [$cycle, $outside]), ['answers' => [$question->id => 9]])->assertForbidden();
        $this->getJson(route('evaluations.questionnaire', [$cycle, $second]))->assertOk()
            ->assertJsonPath('questionnaires.0.id', $standard->id)->assertJsonPath('questionnaires.1.id', $template->id);
        $this->postJson(route('evaluations.store', [$cycle, $second]), ['answers' => [$officialQuestion->id => 8, $question->id => 9]])
            ->assertCreated()->assertJsonPath('department_id', $additional->id);
    }

    public function test_dashboard_reports_export_and_history_follow_live_links_and_keep_snapshots(): void
    {
        [$primary, $additional, $external] = Department::factory()->count(3)->create()->all();
        $coordinator = $this->coordinator($primary, $additional);
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $first = $this->criticalEvaluation($primary, $cycle, 'Equipe de origem');
        $second = $this->criticalEvaluation($additional, $cycle, 'Equipe de apoio');
        $outside = $this->criticalEvaluation($external, $cycle, 'Equipe externa');
        $moved = $this->criticalEvaluation($additional, $cycle, 'Pessoa transferida');
        $moved->employee()->update(['department_id' => $external->id]);
        $this->actingAs($coordinator);

        $this->getJson(route('dashboard'))->assertOk()->assertJsonPath('total_evaluations', 2)
            ->assertJsonCount(2, 'completion_by_department')->assertJsonCount(2, 'recent_critical_alerts');
        $this->getJson(route('evaluations.index'))->assertOk()->assertJsonPath('total', 2);
        $this->getJson(route('evaluations.show', $second))->assertOk();
        $this->getJson(route('evaluations.show', $moved))->assertForbidden();
        $this->getJson(route('reports.options'))->assertOk()->assertJsonCount(2, 'departments');
        $this->getJson(route('reports.index'))->assertOk()->assertJsonPath('total', 2);
        $this->getJson(route('reports.index', ['department_id' => $additional->id]))
            ->assertOk()->assertJsonPath('data.0.id', $second->id);
        $this->getJson(route('reports.index', ['department_id' => $external->id]))->assertForbidden();
        $this->getJson(route('reports.history', $outside->employee_id))->assertForbidden();
        $this->getJson(route('reports.history', $second->employee_id))->assertOk()->assertJsonPath('total', 1);
        $csv = $this->get(route('reports.export'))->assertDownload('avaliacoes.csv')->streamedContent();
        $this->assertStringContainsString('Equipe de origem', $csv);
        $this->assertStringContainsString('Equipe de apoio', $csv);
        $this->assertStringNotContainsString('Equipe externa', $csv);
        $this->assertStringNotContainsString('Pessoa transferida', $csv);

        $this->actingAs($admin)->patchJson(route('users.update', $coordinator), [
            'department_id' => $additional->id, 'department_ids' => [$additional->id],
        ])->assertOk();
        $this->actingAs($coordinator)->getJson(route('employees.show', $first->employee_id))->assertForbidden();
        $this->getJson(route('reports.history', $first->employee_id))->assertForbidden();
        $this->getJson(route('reports.export', ['department_id' => $primary->id]))->assertForbidden();
        $this->getJson(route('dashboard'))->assertOk()->assertJsonPath('total_evaluations', 1);
        $this->assertDatabaseHas('evaluations', ['id' => $first->id, 'department_id' => $primary->id]);
        $this->actingAs($admin)->getJson(route('evaluations.show', $moved))->assertOk()->assertJsonPath('department_id', $additional->id);
    }

    public function test_inactive_and_soft_deleted_sectors_stop_granting_access_even_with_existing_links(): void
    {
        [$primary, $additional] = Department::factory()->count(2)->create()->all();
        $coordinator = $this->coordinator($primary, $additional);
        $first = Employee::factory()->for($primary)->create();
        $second = Employee::factory()->for($additional)->create();
        $this->actingAs($coordinator)->getJson(route('employees.index'))->assertOk()->assertJsonPath('total', 2);

        $primary->update(['is_active' => false]);
        $this->getJson(route('employees.show', $first))->assertForbidden();
        $this->getJson(route('employees.index'))->assertOk()->assertJsonPath('data.0.id', $second->id);
        $additional->delete();
        $this->getJson(route('employees.show', $second))->assertForbidden();
        $this->getJson(route('dashboard'))->assertForbidden();
        $this->assertDatabaseCount('coordinator_department', 2);
    }

    private function coordinator(Department $primary, ?Department $additional = null): User
    {
        $coordinator = User::factory()->for($primary)->create(['role' => UserRole::Coordenador]);
        if ($additional !== null) {
            $coordinator->coordinatorDepartments()->attach($additional->id);
        }

        return $coordinator;
    }

    private function criticalEvaluation(Department $department, EvaluationCycle $cycle, string $name): Evaluation
    {
        $employee = Employee::factory()->for($department)->create(['name' => $name]);

        return Evaluation::factory()->for($employee)->for($cycle)->create([
            'classification' => EvaluationClassification::Critical, 'average_score' => '5.00',
        ]);
    }
}
