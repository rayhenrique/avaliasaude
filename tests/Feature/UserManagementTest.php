<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\TemplateQuestion;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('nonAdministrativeRoles')]
    public function test_non_administrative_roles_receive_403_for_the_panel_and_all_endpoints(UserRole $role): void
    {
        $target = User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);
        $this->actingAs(User::factory()->create(['role' => $role]));

        $this->get(route('panel.module', ['section' => 'usuarios']))->assertForbidden();
        $this->getJson(route('users.index'))->assertForbidden();
        $this->getJson(route('users.show', $target))->assertForbidden();
        $this->postJson(route('users.store'))->assertForbidden();
        $this->putJson(route('users.update', $target))->assertForbidden();
        $this->patchJson(route('users.update', $target))->assertForbidden();
        foreach (['activate', 'deactivate', 'approve', 'reject', 'password'] as $action) {
            $this->postJson(route('users.'.$action, $target))->assertForbidden();
        }
        $this->assertSame(ApprovalStatus::Pending, $target->refresh()->approval_status);
        $this->assertTrue($target->is_active);
    }

    public static function nonAdministrativeRoles(): array
    {
        return [
            'RH' => [UserRole::Rh],
            'Secretário' => [UserRole::Secretario],
            'Subsecretário' => [UserRole::Subsecretario],
            'Coordenador' => [UserRole::Coordenador],
        ];
    }

    public function test_guests_and_accounts_without_approved_access_cannot_manage_users(): void
    {
        $this->get(route('panel.module', ['section' => 'usuarios']))->assertRedirectToRoute('login');
        $this->getJson(route('users.index'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin, 'is_active' => false]));
        $this->getJson(route('users.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]));
        $this->get(route('panel.module', ['section' => 'usuarios']))->assertForbidden();
    }

    public function test_superadmin_can_open_the_panel_create_view_and_edit_a_user(): void
    {
        $admin = $this->signInAsSuperadmin();
        $department = Department::factory()->create();
        $password = 'Senha-inicial-17';

        $this->get(route('panel.module', ['section' => 'usuarios']))->assertOk()
            ->assertSee('Cadastrar usuário')->assertSee('aria-current="page"', false);

        $created = $this->postJson(route('users.store'), [
            'name' => 'Pessoa cadastrada',
            'email' => ' PESSOA@EXAMPLE.TEST ',
            'role' => 'rh',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertCreated()->assertJsonPath('email', 'pessoa@example.test')
            ->assertJsonPath('approval_status', 'approved')->assertJsonMissingPath('password');
        $user = User::query()->findOrFail($created->json('id'));
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertSame($admin->id, $user->approved_by);

        $this->patchJson(route('users.update', $user), [
            'name' => 'Pessoa atualizada', 'role' => 'coordenador', 'department_id' => $department->id,
        ])->assertOk()->assertJsonPath('name', 'Pessoa atualizada')->assertJsonPath('department.id', $department->id)
            ->assertJsonPath('approval_status', 'pending')->assertJsonPath('approved_at', null);
        $this->getJson(route('users.show', $user))->assertOk()->assertJsonPath('role', 'coordenador')
            ->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'department_id' => $department->id, 'approved_by' => null]);
    }

    public function test_search_filters_and_pagination_can_be_combined(): void
    {
        $this->signInAsSuperadmin();
        $department = Department::factory()->create();
        $matching = [
            'role' => UserRole::Coordenador, 'department_id' => $department->id,
            'is_active' => false, 'approval_status' => ApprovalStatus::Rejected,
        ];
        foreach (range(1, 16) as $number) {
            User::factory()->create([...$matching, 'name' => sprintf('Equipe %02d', $number)]);
        }
        User::factory()->create([...$matching, 'name' => 'Outra equipe', 'is_active' => true]);
        User::factory()->create([...$matching, 'name' => 'Equipe de outro setor', 'department_id' => Department::factory()]);
        User::factory()->create([...$matching, 'name' => 'Equipe pendente', 'approval_status' => ApprovalStatus::Pending]);
        User::factory()->create([...$matching, 'name' => 'Equipe do RH', 'role' => UserRole::Rh]);
        User::factory()->create([...$matching, 'name' => 'Fora da busca']);
        $filters = [
            'search' => 'Equipe ', 'role' => 'coordenador', 'department_id' => $department->id,
            'status' => 'inactive', 'approval' => 'rejected', 'sort' => 'name', 'direction' => 'asc',
        ];

        $firstPage = $this->getJson(route('users.index', $filters))->assertOk()->assertJsonPath('total', 16)
            ->assertJsonCount(15, 'data')->assertJsonPath('data.0.name', 'Equipe 01');
        $this->getJson($firstPage->json('next_page_url'))->assertOk()->assertJsonPath('current_page', 2)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Equipe 16');
    }

    public function test_invalid_user_data_does_not_change_the_account(): void
    {
        $this->signInAsSuperadmin();
        $existing = User::factory()->create(['email' => 'existing@example.test']);
        $target = User::factory()->create();
        $inactive = Department::factory()->create(['is_active' => false]);
        $deleted = Department::factory()->create();
        $deleted->delete();

        $this->postJson(route('users.store'))->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'email', 'role', 'password']);
        $this->patchJson(route('users.update', $target), [
            'email' => strtoupper($existing->email), 'role' => 'coordenador', 'department_id' => $inactive->id,
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'department_id']);
        $this->patchJson(route('users.update', $target), ['department_id' => $deleted->id])
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson(route('users.update', $target), ['department_id' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson(route('users.update', $target), ['role' => 'coordenador'])
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson(route('users.update', $target), ['role' => 'invalid'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->getJson(route('users.index', ['sort' => 'password', 'direction' => 'other']))
            ->assertUnprocessable()->assertJsonValidationErrors(['sort', 'direction']);
        $this->assertSame(UserRole::Rh, $target->refresh()->role);
    }

    public function test_coordinator_department_can_change_but_cannot_be_removed(): void
    {
        $this->signInAsSuperadmin();
        $previous = Department::factory()->create(['is_active' => false]);
        $current = Department::factory()->create();
        $user = User::factory()->for($previous)->create(['role' => UserRole::Coordenador]);

        $this->patchJson(route('users.update', $user), ['name' => 'Nome revisado', 'role' => 'coordenador'])
            ->assertOk()->assertJsonPath('department_id', $previous->id);
        $this->patchJson(route('users.update', $user), ['department_id' => null])
            ->assertUnprocessable()->assertJsonValidationErrors('department_id');
        $this->patchJson(route('users.update', $user), ['department_id' => (string) $current->id])
            ->assertOk()->assertJsonPath('department_id', $current->id)->assertJsonPath('approval_status', 'approved');
    }

    public function test_superadmin_can_approve_and_reject_pending_coordinators(): void
    {
        $admin = $this->signInAsSuperadmin();
        $department = Department::factory()->create();
        $candidateId = $this->postJson(route('users.store'), [
            'name' => 'Coordenador novo', 'email' => 'nova-conta@example.test', 'role' => 'coordenador',
            'department_id' => $department->id, 'password' => 'Senha-inicial', 'password_confirmation' => 'Senha-inicial',
        ])->assertCreated()->assertJsonPath('approval_status', 'pending')->json('id');
        $rejected = User::factory()->for($department)->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);

        $this->postJson(route('users.approve', $candidateId))->assertOk()->assertJsonPath('approval_status', 'approved');
        $this->assertDatabaseHas('users', ['id' => $candidateId, 'approved_by' => $admin->id, 'approval_status' => 'approved']);
        $this->postJson(route('users.reject', $rejected), ['rejection_reason' => 'Confira seu setor.'])
            ->assertOk()->assertJsonPath('approval_status', 'rejected')->assertJsonPath('rejection_reason', 'Confira seu setor.');
        $this->postJson(route('users.approve', $rejected))->assertForbidden();
        $this->postJson(route('users.reject', $admin))->assertForbidden();
    }

    public function test_deactivation_and_reactivation_preserve_evaluations_and_answers(): void
    {
        $this->signInAsSuperadmin();
        $evaluator = User::factory()->create();
        $evaluation = Evaluation::factory()->for($evaluator, 'evaluator')->create();
        $question = TemplateQuestion::factory()->for($evaluation->evaluationTemplate)->create();
        $answer = $evaluation->answers()->create([
            'template_question_id' => $question->id, 'question_text_snapshot' => $question->question_text, 'score' => '9',
        ]);

        $this->postJson(route('users.deactivate', $evaluator))->assertOk()->assertJsonPath('is_active', false);
        $this->assertModelExists($evaluator);
        $this->assertNull($evaluator->refresh()->remember_token);
        $this->actingAs($evaluator)->getJson(route('evaluations.index'))->assertForbidden();
        $this->signInAsSuperadmin();
        $this->postJson(route('users.activate', $evaluator))->assertOk()->assertJsonPath('is_active', true);
        $this->assertDatabaseHas('evaluations', ['id' => $evaluation->id, 'evaluator_id' => $evaluator->id, 'department_id' => $evaluation->department_id]);
        $this->assertDatabaseHas('evaluation_answers', ['id' => $answer->id, 'evaluation_id' => $evaluation->id, 'question_text_snapshot' => $question->question_text]);
    }

    public function test_password_reset_requires_confirmation_and_revokes_database_sessions(): void
    {
        $this->signInAsSuperadmin();
        $target = User::factory()->create();
        $password = 'Uma nova senha 24';
        $oldHash = $target->password;
        config(['session.driver' => 'database']);
        DB::table('sessions')->insert([
            'id' => 'user-management-password-test', 'user_id' => $target->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $this->postJson(route('users.password', $target), ['password' => $password])
            ->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertSame($oldHash, $target->refresh()->password);
        $this->postJson(route('users.password', $target), ['password' => $password, 'password_confirmation' => $password])
            ->assertOk()->assertJsonMissingPath('password')->assertJsonMissingPath('remember_token');
        $this->assertTrue(Hash::check($password, $target->refresh()->password));
        $this->assertNull($target->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $target->id]);
    }

    public function test_superadmin_cannot_deactivate_or_demote_their_own_account(): void
    {
        $admin = $this->signInAsSuperadmin();
        $this->postJson(route('users.deactivate', $admin))->assertForbidden();
        $this->patchJson(route('users.update', $admin), ['role' => 'rh'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'role' => 'superadmin', 'is_active' => true]);
    }

    public function test_sensitive_fields_cannot_be_changed_in_edit_and_users_cannot_be_deleted(): void
    {
        $this->signInAsSuperadmin();
        $user = User::factory()->create();

        $this->patchJson(route('users.update', $user), [
            'approval_status' => 'rejected', 'is_active' => false, 'password' => 'Unsafe-password',
            'approved_by' => 1, 'approved_at' => '2026-12-02', 'rejection_reason' => 'Indevido',
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'approval_status', 'is_active', 'password', 'approved_by', 'approved_at', 'rejection_reason',
        ]);
        $this->deleteJson(route('users.show', $user))->assertMethodNotAllowed();
        $this->assertModelExists($user);
        $this->assertTrue($user->refresh()->is_active);
        $this->assertSame(ApprovalStatus::Approved, $user->approval_status);
    }

    public function test_mutations_require_csrf_and_missing_users_return_404(): void
    {
        $this->partialMock(PreventRequestForgery::class, function ($middleware): void {
            $middleware->shouldAllowMockingProtectedMethods()->shouldReceive('runningUnitTests')->andReturnFalse();
        });
        $this->signInAsSuperadmin();
        $this->withSession(['_token' => str_repeat('t', 40)]);
        $target = User::factory()->create();

        $this->postJson(route('users.deactivate', $target))->assertStatus(419);
        $this->assertTrue($target->refresh()->is_active);
        $this->getJson(route('users.show', 0))->assertNotFound();
        $this->postJson(route('users.deactivate', $target), [], ['X-CSRF-TOKEN' => session()->token()])
            ->assertOk()->assertJsonPath('is_active', false);
    }

    private function signInAsSuperadmin(): User
    {
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $this->actingAs($admin);

        return $admin;
    }
}
