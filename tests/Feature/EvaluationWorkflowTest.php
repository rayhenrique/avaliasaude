<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use App\Models\TemplateQuestion;
use App\Models\User;
use App\Services\EvaluationSubmissionService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class EvaluationWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_managers_edit_cycle_dates_and_transition_draft_to_open_to_closed(): void
    {
        $manager = User::factory()->create(['role' => UserRole::Secretario]);
        EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $this->actingAs($manager);
        $fields = ['name' => 'Ciclo de teste', 'starts_at' => '2026-02-01', 'ends_at' => '2026-03-01'];
        $this->postJson(route('cycles.store'), [...$fields, 'ends_at' => '2026-01-30'])->assertUnprocessable()
            ->assertJsonValidationErrors('ends_at');
        $this->postJson(route('cycles.store'), [...$fields, 'status' => 'open'])->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $id = $this->postJson(route('cycles.store'), $fields)->assertCreated()->assertJsonPath('status', 'draft')->assertJsonPath('created_by', $manager->id)->json('id');
        $this->patchJson(route('cycles.update', $id), ['starts_at' => '2026-03-02'])->assertUnprocessable();
        $this->patchJson(route('cycles.update', $id), ['name' => 'Ciclo atualizado'])->assertOk()->assertJsonPath('name', 'Ciclo atualizado');
        $this->postJson(route('cycles.close', $id))->assertUnprocessable();
        $this->postJson(route('cycles.open', $id))->assertOk()->assertJsonPath('status', 'open');

        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador]));
        $this->getJson(route('cycles.index'))->assertOk()->assertJsonPath('total', 1);
        $this->postJson(route('cycles.close', $id))->assertForbidden();

        $this->actingAs($manager)->postJson(route('cycles.close', $id))->assertOk()->assertJsonPath('status', 'closed');
        $this->postJson(route('cycles.open', $id))->assertUnprocessable();
        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador]))
            ->getJson(route('cycles.index'))->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('cycles.show', $id))->assertForbidden();
    }

    public function test_submission_scores_only_current_questions_and_preserves_historical_snapshots(): void
    {
        [$actor, $cycle, $employee, $first, $second] = $this->scenario();
        $other = Employee::factory()->create();
        $inactive = Employee::factory()->for($employee->department)->create(['is_active' => false]);
        $this->actingAs($actor);
        $this->getJson(route('evaluations.eligible', $cycle))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.evaluated', false);
        $this->getJson(route('evaluations.questionnaire', [$cycle, $employee]))
            ->assertOk()->assertJsonCount(2, 'questionnaires.0.questions')->assertJsonPath('questionnaires.0.questions.0.id', $first->id);
        $this->getJson(route('evaluations.questionnaire', [$cycle, $other]))->assertForbidden();
        $this->getJson(route('evaluations.questionnaire', [$cycle, $inactive]))->assertForbidden();

        $route = route('evaluations.store', [$cycle, $employee]);
        $this->postJson($route, ['answers' => [$first->id => 9]])->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->postJson($route, ['answers' => [$first->id => 9, $second->id => 11]])->assertUnprocessable();
        $this->postJson($route, ['answers' => [$first->id => true, $second->id => 7]])->assertUnprocessable();
        $this->postJson($route, ['answers' => [$first->id => 9, $second->id => 7], 'average_score' => 10])->assertUnprocessable();
        $this->assertDatabaseCount('evaluations', 0);

        $response = $this->postJson($route, ['answers' => [$first->id => '9', $second->id => 7], 'notes' => 'Observação'])
            ->assertCreated()->assertJsonPath('average_score', '8.00')->assertJsonPath('classification', 'good')
            ->assertJsonPath('evaluator_id', $actor->id)->assertJsonPath('department_id', $employee->department_id)
            ->assertJsonPath('job_title_id', $employee->job_title_id)->assertJsonPath('answers.0.question_text_snapshot', $first->question_text);
        $this->getJson(route('evaluations.eligible', $cycle))->assertOk()->assertJsonPath('data.0.evaluated', true);
        $this->postJson($route, ['answers' => [$first->id => 9, $second->id => 7]])->assertUnprocessable()->assertJsonValidationErrors('evaluation');
        $this->assertDatabaseCount('evaluations', 1);
        $this->assertDatabaseCount('evaluation_answers', 2);

        $original = $first->question_text;
        $first->update(['question_text' => 'Texto revisto']);
        $oldDepartment = $employee->department_id;
        $oldJob = $employee->job_title_id;
        $employee->update(['department_id' => Department::factory()->create()->id, 'job_title_id' => JobTitle::factory()->create()->id]);
        $this->getJson(route('evaluations.show', $response->json('id')))->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson(route('evaluations.show', $response->json('id')))->assertOk()
            ->assertJsonPath('department_id', $oldDepartment)->assertJsonPath('job_title_id', $oldJob)
            ->assertJsonPath('answers.0.question_text_snapshot', $original);
    }

    public function test_missing_template_closed_cycle_and_read_only_roles_cannot_submit(): void
    {
        $employee = Employee::factory()->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $staff = User::factory()->create();
        $this->actingAs($staff)->getJson(route('evaluations.questionnaire', [$cycle, $employee]))
            ->assertUnprocessable()->assertJsonValidationErrors('template');
        foreach ([UserRole::Secretario, UserRole::Subsecretario] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->getJson(route('evaluations.eligible', $cycle))->assertForbidden();
            $this->postJson(route('evaluations.store', [$cycle, $employee]), ['answers' => [1 => 8]])->assertForbidden();
        }
        $cycle->update(['status' => CycleStatus::Closed]);
        $this->actingAs($staff)->postJson(route('evaluations.store', [$cycle, $employee]), ['answers' => [1 => 8]])
            ->assertForbidden();
    }

    public function test_a_duplicate_key_race_is_reported_without_leaving_a_partial_evaluation(): void
    {
        [$actor, $cycle, $employee, $first, $second] = $this->scenario();
        Event::listen('eloquent.creating: '.Evaluation::class, function (Evaluation $evaluation): void {
            DB::table('evaluations')->insert($evaluation->getAttributes());
        });

        $this->actingAs($actor)->postJson(route('evaluations.store', [$cycle, $employee]), [
            'answers' => [$first->id => 7, $second->id => 8],
        ])->assertUnprocessable()->assertJsonValidationErrors('evaluation');

        $this->assertDatabaseEmpty('evaluations');
        $this->assertDatabaseEmpty('evaluation_answers');
    }

    public function test_an_independent_connection_cannot_bypass_the_submission_locks(): void
    {
        [$actor, $cycle, $employee, $first, $second] = $this->scenario();
        $primary = DB::getDefaultConnection();
        config(['database.connections.evaluation_contender' => config('database.connections.'.$primary)]);
        $contender = DB::connection('evaluation_contender');
        $contender->statement('set session innodb_lock_wait_timeout = 1');
        DB::setDefaultConnection('evaluation_contender');

        try {
            app(EvaluationSubmissionService::class)->submit($actor, $cycle, $employee, [$first->id => 7, $second->id => 8], null);
            $this->fail('A segunda conexão deveria aguardar o bloqueio da primeira transação.');
        } catch (QueryException $exception) {
            $this->assertSame(1205, (int) $exception->errorInfo[1]);
        } finally {
            DB::setDefaultConnection($primary);
            DB::purge('evaluation_contender');
        }

        $this->assertDatabaseEmpty('evaluations');
        $this->assertDatabaseEmpty('evaluation_answers');
    }

    /** @return array{User, EvaluationCycle, Employee, TemplateQuestion, TemplateQuestion} */
    private function scenario(): array
    {
        $employee = Employee::factory()->create();
        $actor = User::factory()->for($employee->department)->create(['role' => UserRole::Coordenador]);
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $template = EvaluationTemplate::factory()->standard()->create();
        $first = TemplateQuestion::factory()->for($template)->create(['sort_order' => 1]);
        $second = TemplateQuestion::factory()->for($template)->create(['sort_order' => 2]);
        TemplateQuestion::factory()->for($template)->create(['is_active' => false]);

        return [$actor, $cycle, $employee, $first, $second];
    }
}
