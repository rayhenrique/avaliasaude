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
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReportWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_metrics_are_scoped_and_completion_uses_active_members_of_the_selected_cycle(): void
    {
        $department = Department::factory()->create();
        $employee = Employee::factory()->for($department)->create();
        Employee::factory()->for($department)->create();
        Employee::factory()->for($department)->create(['is_active' => false]);
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $own = Evaluation::factory()->for($employee)->for($cycle)->create([
            'average_score' => '5.00',
            'classification' => EvaluationClassification::Critical,
        ]);
        Evaluation::factory()->for($cycle)->create();
        $actor = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);

        $this->actingAs($actor)->getJson(route('dashboard'))
            ->assertOk()->assertJsonPath('total_evaluations', 1)->assertJsonPath('by_classification.critical', 1)
            ->assertJsonPath('by_classification.good', 0)->assertJsonPath('completion_cycle_id', $cycle->id)
            ->assertJsonCount(1, 'completion_by_department')
            ->assertJsonPath('completion_by_department.0.eligible_count', 2)
            ->assertJsonPath('completion_by_department.0.completed_count', 1)
            ->assertJsonPath('completion_by_department.0.completion_rate', 50)
            ->assertJsonPath('recent_critical_alerts.0.id', $own->id);

        $this->actingAs(User::factory()->create(['role' => UserRole::Secretario]))
            ->getJson(route('dashboard', ['evaluation_cycle_id' => $cycle->id]))
            ->assertOk()->assertJsonPath('total_evaluations', 2)->assertJsonCount(2, 'completion_by_department');
    }

    public function test_reports_apply_filters_history_pagination_and_scope_before_returning_rows(): void
    {
        $department = Department::factory()->create();
        $employee = Employee::factory()->for($department)->create(['name' => 'Nome pesquisável', 'cpf' => '52998224725']);
        $own = Evaluation::factory()->for($employee)->create();
        $foreign = Evaluation::factory()->create();
        $coordinator = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);

        $this->actingAs($coordinator)->getJson(route('reports.index', [
            'evaluation_cycle_id' => $own->evaluation_cycle_id,
            'department_id' => $department->id,
            'job_title_id' => $employee->job_title_id,
            'classification' => 'good',
            'search' => '529.982.247-25',
            'per_page' => 1,
        ]))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('per_page', 1)->assertJsonPath('data.0.id', $own->id);
        $this->getJson(route('reports.index', ['search' => 'pesquisável']))->assertOk()->assertJsonPath('total', 1);
        $this->getJson(route('reports.index', ['search' => 'sem resultado']))->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('reports.index', ['per_page' => 500]))->assertUnprocessable();
        $this->getJson(route('reports.history', $employee))->assertOk()->assertJsonPath('data.0.id', $own->id);
        $this->getJson(route('reports.history', $foreign->employee))->assertForbidden();
        $this->getJson(route('reports.index', ['department_id' => $foreign->department_id]))->assertForbidden();
        $this->getJson(route('evaluations.index'))->assertOk()->assertJsonPath('total', 1);
        $this->getJson(route('evaluations.show', $foreign))->assertForbidden();
    }

    public function test_csv_preserves_scope_and_neutralizes_spreadsheet_formulas(): void
    {
        $department = Department::factory()->create(['name' => '  =1+1']);
        $job = JobTitle::factory()->create(['name' => '+5']);
        $employee = Employee::factory()->for($department)->for($job)->create(['name' => '@TESTE', 'cpf' => '01234567890']);
        $cycle = EvaluationCycle::factory()->create(['name' => '-5']);
        Evaluation::factory()->for($employee)->for($cycle)->create();
        $outside = Evaluation::factory()->for($cycle)->create();
        $coordinator = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);

        $response = $this->actingAs($coordinator)->get(route('reports.export', ['evaluation_cycle_id' => $cycle->id]));
        $response->assertOk()->assertDownload('avaliacoes.csv')->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $csv = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $lines = explode("\r\n", trim(substr($csv, 3)));
        $this->assertCount(2, $lines);
        $this->assertSame(['Funcionário', 'CPF', 'Setor', 'Cargo', 'Ciclo', 'Classificação', 'Média', 'Enviada em'], str_getcsv($lines[0], ';', '"', ''));
        $row = str_getcsv($lines[1], ';', '"', '');
        $this->assertSame(["'@TESTE", '012.345.678-90', "'  =1+1", "'+5", "'-5", 'good', '8,50'], array_slice($row, 0, 7));
        $this->assertStringNotContainsString($outside->employee->name, $csv);
        $this->getJson(route('reports.export', ['department_id' => $outside->department_id]))->assertForbidden();
    }

    public function test_routes_apply_authentication_and_approval_before_querying_backend(): void
    {
        $this->getJson(route('reports.index'))->assertUnauthorized();
        $pending = User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);
        $this->actingAs($pending)->getJson(route('reports.index'))->assertForbidden();
        $this->getJson(route('departments.index'))->assertForbidden();
        $this->getJson(route('employees.show', 9999999))->assertForbidden();
    }
}
