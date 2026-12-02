<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CycleStatus;
use App\Enums\EvaluationClassification;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use App\Models\TemplateQuestion;
use App\Models\User;
use App\Services\EvaluationSubmissionService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class InstitutionalQuestionnaireTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cycle_requires_an_active_standard_with_an_active_question(): void
    {
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Draft]);
        EvaluationTemplate::factory()->has(TemplateQuestion::factory(), 'questions')->create();
        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]));
        $path = route('cycles.open', $cycle);

        $this->postJson($path)->assertUnprocessable()->assertJsonValidationErrors('template');
        $standard = EvaluationTemplate::factory()->standard()->create(['is_active' => false]);
        $this->postJson($path)->assertUnprocessable()->assertJsonValidationErrors('template');
        $standard->update(['is_active' => true]);
        $this->postJson($path)->assertUnprocessable()->assertJsonValidationErrors('template');
        $question = TemplateQuestion::factory()->for($standard)->create(['is_active' => false]);
        $this->postJson($path)->assertUnprocessable()->assertJsonValidationErrors('template');
        $this->assertSame(CycleStatus::Draft, $cycle->refresh()->status);
        $question->update(['is_active' => true]);
        $this->postJson($path)->assertOk()->assertJsonPath('status', 'open');
    }

    public function test_only_one_active_template_is_allowed_for_each_exact_scope(): void
    {
        $department = Department::factory()->create();
        $job = JobTitle::factory()->create();
        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]));
        $this->get(route('panel.module', ['section' => 'questionarios']))->assertOk()->assertSee('padrão institucional');

        foreach ([
            [null, null, 'template'],
            [null, $department->id, 'department_id'],
            [$job->id, null, 'job_title_id'],
            [$job->id, $department->id, 'job_title_id'],
        ] as [$jobId, $departmentId, $error]) {
            $fields = ['title' => 'Modelo de teste', 'job_title_id' => $jobId, 'department_id' => $departmentId];
            $this->postJson(route('templates.store'), $fields)->assertCreated();
            $this->postJson(route('templates.store'), $fields)->assertUnprocessable()->assertJsonValidationErrors($error);
            $this->postJson(route('templates.store'), [...$fields, 'is_active' => false])->assertCreated();
        }
        $this->assertDatabaseCount('evaluation_templates', 8);

        $this->expectException(UniqueConstraintViolationException::class);
        EvaluationTemplate::factory()->standard()->create();
    }

    public function test_open_cycles_freeze_active_templates_and_questions_but_allow_inactive_preparation(): void
    {
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $question = $standard->questions()->sole();
        $first = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $second = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]));

        $this->patchJson(route('templates.update', $standard), ['title' => 'Título posterior'])
            ->assertUnprocessable()->assertJsonValidationErrors('template');
        $this->patchJson(route('templates.update', $standard), ['is_active' => false])->assertUnprocessable();
        $this->postJson(route('templates.store'), ['title' => 'Modelo ativo'])->assertUnprocessable();
        $this->postJson(route('templates.questions.store', $standard), ['question_text' => 'Nova'])->assertUnprocessable();
        $this->patchJson(route('templates.questions.update', [$standard, $question]), ['is_active' => false])->assertUnprocessable();
        $this->patchJson(route('templates.questions.reorder', $standard), ['question_ids' => [$question->id]])->assertUnprocessable();
        $this->postJson(route('templates.duplicate', $standard))->assertUnprocessable();

        $draftId = $this->postJson(route('templates.duplicate', $standard), ['is_active' => false])
            ->assertCreated()->assertJsonCount(1, 'questions')->json('id');
        $this->patchJson(route('templates.update', $draftId), ['title' => 'Padrão futuro'])->assertOk();
        $this->postJson(route('templates.questions.store', $draftId), ['question_text' => 'Para o próximo ciclo'])->assertCreated();
        $this->patchJson(route('templates.update', $draftId), ['is_active' => true])->assertUnprocessable();

        $this->postJson(route('cycles.close', $first))->assertOk();
        $this->patchJson(route('templates.update', $standard), ['is_active' => false])->assertUnprocessable();
        $this->postJson(route('cycles.close', $second))->assertOk();
        $this->patchJson(route('templates.update', $standard), ['is_active' => false])->assertOk();
        $this->patchJson(route('templates.update', $draftId), ['is_active' => true])->assertOk();
    }

    public function test_opening_a_cycle_holds_the_same_database_lock_used_by_template_writes(): void
    {
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Draft]);
        $primary = DB::getDefaultConnection();
        config(['database.connections.questionnaire_contender' => config('database.connections.'.$primary)]);
        $contender = DB::connection('questionnaire_contender');
        $contended = [];
        $checkLock = function ($model) use ($contender, &$contended): void {
            try {
                $contender->transaction(fn () => $contender->table('evaluation_configuration')->where('id', 1)
                    ->lock('for update nowait')->first());
            } catch (QueryException $exception) {
                $this->assertSame(3572, (int) $exception->errorInfo[1]);
                $contended[] = $model::class;
            }
        };
        Event::listen('eloquent.updated: '.EvaluationTemplate::class, $checkLock);
        Event::listen('eloquent.updated: '.EvaluationCycle::class, $checkLock);

        try {
            $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]))
                ->patchJson(route('templates.update', $standard), ['title' => 'Padrão revisado'])->assertOk();
            $this->postJson(route('cycles.open', $cycle))->assertOk();
            $this->assertSame([EvaluationTemplate::class, EvaluationCycle::class], $contended);
        } finally {
            DB::purge('questionnaire_contender');
        }
    }

    public function test_complete_submission_keeps_complementary_scores_out_of_the_official_result_and_reports(): void
    {
        $employee = Employee::factory()->create();
        $manager = User::factory()->create(['role' => UserRole::Superadmin]);
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $standard = EvaluationTemplate::factory()->standard()->create(['title' => 'Institucional']);
        $first = TemplateQuestion::factory()->for($standard)->create(['question_text' => 'Primeira oficial', 'sort_order' => 2]);
        $second = TemplateQuestion::factory()->for($standard)->create(['sort_order' => 8]);
        $bySector = EvaluationTemplate::factory()->for($employee->department)->create(['title' => 'Rotina setorial', 'job_title_id' => null]);
        $sectorQuestion = TemplateQuestion::factory()->for($bySector)->create(['question_text' => 'Questão setorial', 'sort_order' => 7]);
        $byJob = EvaluationTemplate::factory()->for($employee->jobTitle)->create(['title' => 'Rotina do cargo']);
        $jobQuestion = TemplateQuestion::factory()->for($byJob)->create();
        $this->actingAs($manager);
        $path = route('evaluations.store', [$cycle, $employee]);

        $this->getJson(route('evaluations.questionnaire', [$cycle, $employee]))->assertOk()
            ->assertJsonPath('questionnaires.0.type', 'standard')->assertJsonCount(2, 'questionnaires.0.questions')
            ->assertJsonPath('questionnaires.1.type', 'complementary')->assertJsonPath('questionnaires.2.id', $byJob->id);
        $answers = [$first->id => 8, $second->id => 9, $sectorQuestion->id => 0];
        $this->postJson($path, ['answers' => $answers])->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->postJson($path, ['answers' => $answers + [99999999 => 10]])->assertUnprocessable()->assertJsonValidationErrors('answers');
        $this->assertDatabaseEmpty('evaluation_questionnaires');

        $id = $this->postJson($path, ['answers' => $answers + [$jobQuestion->id => 10]])
            ->assertCreated()->assertJsonPath('average_score', '8.50')->assertJsonPath('classification', 'good')
            ->assertJsonPath('evaluation_template_id', $standard->id)
            ->assertJsonPath('questionnaires.0.average_score', '8.50')
            ->assertJsonPath('questionnaires.0.answers.1.question_order_snapshot', 8)
            ->assertJsonPath('questionnaires.1.average_score', '0.00')
            ->assertJsonPath('questionnaires.2.average_score', '10.00')
            ->assertJsonMissingPath('questionnaires.1.classification')->json('id');
        $this->postJson($path, ['answers' => $answers + [$jobQuestion->id => 10]])->assertUnprocessable()->assertJsonValidationErrors('evaluation');
        $this->getJson(route('dashboard'))->assertOk()->assertJsonPath('total_evaluations', 1)
            ->assertJsonPath('by_classification.good', 1)->assertJsonPath('by_classification.critical', 0);
        $this->getJson(route('reports.index', ['classification' => 'good']))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.average_score', '8.50');
        $this->getJson(route('reports.history', $employee))->assertOk()->assertJsonPath('total', 1);
        $csv = $this->get(route('reports.export'))->assertDownload('avaliacoes.csv')->streamedContent();
        $this->assertSame(1, substr_count($csv, $employee->name));
        $this->assertStringContainsString(';good;8,50;', $csv);

        $this->postJson(route('cycles.close', $cycle))->assertOk();
        $this->patchJson(route('templates.update', $bySector), ['title' => 'Nome novo'])->assertOk();
        $this->patchJson(route('templates.questions.update', [$bySector, $sectorQuestion]), [
            'question_text' => 'Enunciado novo', 'sort_order' => 1,
        ])->assertOk();
        $this->getJson(route('evaluations.show', $id))->assertOk()
            ->assertJsonPath('average_score', '8.50')
            ->assertJsonPath('questionnaires.1.evaluation_template_id', $bySector->id)
            ->assertJsonPath('questionnaires.1.title_snapshot', 'Rotina setorial')
            ->assertJsonPath('questionnaires.1.type', 'complementary')
            ->assertJsonPath('questionnaires.1.answers.0.question_text_snapshot', 'Questão setorial')
            ->assertJsonPath('questionnaires.1.answers.0.question_order_snapshot', 7)
            ->assertJsonPath('questionnaires.1.answers.0.score', 0);
    }

    public function test_empty_complement_has_no_average_and_does_not_block_submission(): void
    {
        $employee = Employee::factory()->create();
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $empty = EvaluationTemplate::factory()->for($employee->jobTitle)->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $actor = User::factory()->create();

        $this->actingAs($actor)->postJson(route('evaluations.store', [$cycle, $employee]), [
            'answers' => [$standard->questions()->sole()->id => 9],
        ])->assertCreated()->assertJsonPath('classification', 'good')
            ->assertJsonPath('questionnaires.1.evaluation_template_id', $empty->id)
            ->assertJsonPath('questionnaires.1.average_score', null)->assertJsonCount(0, 'questionnaires.1.answers');
    }

    public function test_legacy_history_retains_stored_scores_without_reclassifying_old_answers(): void
    {
        $legacy = Evaluation::factory()->create(['average_score' => '7.20', 'classification' => EvaluationClassification::Warning]);
        $legacy->answers()->create(['question_text_snapshot' => 'Pergunta legada', 'score' => 2]);
        EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();

        $this->actingAs(User::factory()->create())->getJson(route('evaluations.show', $legacy))->assertOk()
            ->assertJsonPath('average_score', '7.20')->assertJsonPath('classification', 'warning')
            ->assertJsonCount(0, 'questionnaires')->assertJsonPath('answers.0.question_text_snapshot', 'Pergunta legada')
            ->assertJsonPath('answers.0.evaluation_questionnaire_id', null)->assertJsonPath('answers.0.score', 2);
    }

    public function test_failing_a_complementary_answer_rolls_back_the_evaluation_and_all_snapshots(): void
    {
        $employee = Employee::factory()->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $complementary = EvaluationTemplate::factory()->for($employee->jobTitle)->has(TemplateQuestion::factory(), 'questions')->create();
        $officialQuestion = $standard->questions()->sole();
        $complementaryQuestion = $complementary->questions()->sole();
        Event::listen('eloquent.creating: '.EvaluationAnswer::class, function (EvaluationAnswer $answer) use ($complementaryQuestion): void {
            if ($answer->template_question_id === $complementaryQuestion->id) {
                throw new RuntimeException('Falha simulada na resposta complementar.');
            }
        });

        try {
            app(EvaluationSubmissionService::class)->submit(User::factory()->create(), $cycle, $employee, [
                $officialQuestion->id => 9, $complementaryQuestion->id => 4,
            ], null);
            $this->fail('A gravação incompleta deve falhar.');
        } catch (RuntimeException $exception) {
            $this->assertSame('Falha simulada na resposta complementar.', $exception->getMessage());
        }

        $this->assertDatabaseEmpty('evaluations');
        $this->assertDatabaseEmpty('evaluation_questionnaires');
        $this->assertDatabaseEmpty('evaluation_answers');
    }

    public function test_migration_runs_idempotently_under_mysql_only_full_group_by_with_all_questionnaire_scopes(): void
    {
        $mode = (string) DB::selectOne('SELECT @@session.sql_mode AS mode')->mode;
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', $mode);

        $department = Department::factory()->create();
        $job = JobTitle::factory()->create();

        EvaluationTemplate::factory()->standard()->create(['is_active' => true, 'deleted_at' => now()]);
        EvaluationTemplate::factory()->standard()->create(['is_active' => true]);
        EvaluationTemplate::factory()->standard()->create(['is_active' => false]);

        EvaluationTemplate::factory()->for($department)->create(['job_title_id' => null, 'is_active' => true]);
        EvaluationTemplate::factory()->for($department)->create(['job_title_id' => null, 'is_active' => false]);
        EvaluationTemplate::factory()->for($job)->create(['department_id' => null, 'is_active' => true]);
        EvaluationTemplate::factory()->for($job)->for($department)->create(['is_active' => true]);
        EvaluationTemplate::factory()->for($job)->for($department)->create(['is_active' => false]);

        $migration = require database_path('migrations/2026_12_02_151719_add_institutional_questionnaires.php');
        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::hasIndex('evaluation_templates', 'uq_active_template_scope'));
        $this->assertTrue(Schema::hasTable('evaluation_configuration'));
        $this->assertTrue(Schema::hasTable('evaluation_questionnaires'));
        $this->assertTrue(Schema::hasColumn('evaluation_answers', 'evaluation_questionnaire_id'));
        $this->assertTrue(Schema::hasColumn('evaluation_answers', 'question_order_snapshot'));
        $this->assertDatabaseCount('evaluation_configuration', 1);
    }

    #[DataProvider('duplicateActiveScopeCases')]
    public function test_migration_duplicate_detector_blocks_each_duplicate_active_scope_under_only_full_group_by(?int $jobTitleId, ?int $departmentId): void
    {
        $mode = (string) DB::selectOne('SELECT @@session.sql_mode AS mode')->mode;
        $this->assertStringContainsString('ONLY_FULL_GROUP_BY', $mode);

        $first = DB::query()->selectRaw(
            '1 as id, ? as job_title_id, ? as department_id, 1 as is_active, null as deleted_at',
            [$jobTitleId, $departmentId],
        );
        $second = DB::query()->selectRaw(
            '2 as id, ? as job_title_id, ? as department_id, 1 as is_active, null as deleted_at',
            [$jobTitleId, $departmentId],
        );
        $inactiveSameScope = DB::query()->selectRaw(
            '3 as id, ? as job_title_id, ? as department_id, 0 as is_active, null as deleted_at',
            [$jobTitleId, $departmentId],
        );
        $deletedSameScope = DB::query()->selectRaw(
            '4 as id, ? as job_title_id, ? as department_id, 1 as is_active, ? as deleted_at',
            [$jobTitleId, $departmentId, now()->toDateTimeString()],
        );

        $migration = require database_path('migrations/2026_12_02_151719_add_institutional_questionnaires.php');

        $validDataset = DB::query()->fromSub(
            (clone $first)->unionAll($inactiveSameScope)->unionAll($deletedSameScope),
            'evaluation_templates',
        );
        $migration->assertNoActiveScopeDuplicates($validDataset);

        $duplicateDataset = DB::query()->fromSub($first->unionAll($second), 'evaluation_templates');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Regularize os questionários ativos com escopo duplicado antes de aplicar a Fase 10B.');
        $migration->assertNoActiveScopeDuplicates($duplicateDataset);
    }

    /** @return array<string, array{0: ?int, 1: ?int}> */
    public static function duplicateActiveScopeCases(): array
    {
        return [
            'padrão institucional (geral)' => [null, null],
            'específico por setor' => [null, 10],
            'específico por cargo' => [20, null],
            'específico por setor e cargo' => [20, 10],
        ];
    }

    public function test_complementary_resolution_prioritizes_exact_sector_and_job_over_individual_complements(): void
    {
        $employee = Employee::factory()->create();
        $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
        $standard = EvaluationTemplate::factory()->standard()->has(TemplateQuestion::factory(), 'questions')->create();
        $bySector = EvaluationTemplate::factory()->for($employee->department)->has(TemplateQuestion::factory(), 'questions')->create(['job_title_id' => null]);
        $byJob = EvaluationTemplate::factory()->for($employee->jobTitle)->has(TemplateQuestion::factory(), 'questions')->create(['department_id' => null]);
        $actor = User::factory()->create(['role' => UserRole::Superadmin]);

        $this->actingAs($actor)->getJson(route('evaluations.questionnaire', [$cycle, $employee]))
            ->assertOk()
            ->assertJsonCount(3, 'questionnaires')
            ->assertJsonPath('questionnaires.0.id', $standard->id)
            ->assertJsonPath('questionnaires.1.id', $bySector->id)
            ->assertJsonPath('questionnaires.2.id', $byJob->id);

        $exact = EvaluationTemplate::factory()->for($employee->jobTitle)->for($employee->department)
            ->has(TemplateQuestion::factory(), 'questions')
            ->create();

        $this->getJson(route('evaluations.questionnaire', [$cycle, $employee]))
            ->assertOk()
            ->assertJsonCount(2, 'questionnaires')
            ->assertJsonPath('questionnaires.0.id', $standard->id)
            ->assertJsonPath('questionnaires.1.id', $exact->id);
    }
}
