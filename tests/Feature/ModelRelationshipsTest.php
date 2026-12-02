<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\HelpArticle;
use App\Models\JobTitle;
use App\Models\SystemRelease;
use App\Models\TemplateQuestion;
use App\Models\User;
use App\Models\UserReleaseRead;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ModelRelationshipsTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @param  class-string<Model>  $modelClass
     * @param  array<string, array{class-string<Model>, string}>  $belongsTo
     * @param  array<string, array{class-string<Model>, string}>  $hasMany
     */
    #[DataProvider('relationshipCases')]
    public function test_model_relations_match_the_schema_cardinality_and_foreign_keys(string $modelClass, array $belongsTo, array $hasMany): void
    {
        $model = new $modelClass;

        foreach ($belongsTo as $method => [$related, $key]) {
            $relation = $model->{$method}();

            $this->assertInstanceOf(BelongsTo::class, $relation);
            $this->assertInstanceOf($related, $relation->getRelated());
            $this->assertSame($key, $relation->getForeignKeyName());
        }

        foreach ($hasMany as $method => [$related, $key]) {
            $relation = $model->{$method}();

            $this->assertInstanceOf(HasMany::class, $relation);
            $this->assertInstanceOf($related, $relation->getRelated());
            $this->assertSame($key, $relation->getForeignKeyName());
        }
    }

    public function test_user_profile_and_approval_fields_are_protected_from_mass_assignment(): void
    {
        $user = new User([
            'name' => 'Nome de teste',
            'email' => 'perfil@example.test',
            'role' => UserRole::Superadmin,
            'approval_status' => ApprovalStatus::Approved,
            'is_active' => true,
            'department_id' => 1,
            'approved_by' => 1,
            'approved_at' => now(),
            'rejection_reason' => 'Motivo de teste',
            'email_verified_at' => now(),
            'remember_token' => 'test-token',
        ]);

        $this->assertSame(['name', 'email', 'password'], $user->getFillable());
        $this->assertSame(['name' => 'Nome de teste', 'email' => 'perfil@example.test'], $user->getAttributes());
    }

    public function test_models_protect_managed_columns_and_use_soft_deletes_only_where_defined(): void
    {
        $softDeleteModels = [Department::class, Employee::class, EvaluationTemplate::class, JobTitle::class];

        foreach (array_column(self::relationshipCases(), 0) as $modelClass) {
            $model = new $modelClass;

            $this->assertNotEmpty($model->getFillable(), $modelClass);
            foreach (['id', 'created_at', 'updated_at', 'deleted_at'] as $column) {
                $this->assertFalse($model->isFillable($column), $modelClass.' '.$column);
            }
            $this->assertSame(
                in_array($modelClass, $softDeleteModels, true),
                in_array(SoftDeletes::class, class_uses_recursive($model), true),
                $modelClass,
            );
        }
    }

    /** @param class-string<Model> $modelClass */
    #[DataProvider('softDeleteCases')]
    public function test_soft_deleted_records_can_be_restored(string $modelClass): void
    {
        $model = $modelClass::factory()->create();

        $model->delete();

        $this->assertSoftDeleted($model);
        $this->assertInstanceOf(CarbonInterface::class, $model->deleted_at);
        $this->assertNull($modelClass::find($model->getKey()));

        $model->restore();
        $this->assertNotSoftDeleted($model);
    }

    public function test_employee_stores_and_formats_cpf_on_create_and_update(): void
    {
        $employee = Employee::factory()->create(['cpf' => '529.982.247-25']);
        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'cpf' => '52998224725']);
        $this->assertSame('529.982.247-25', $employee->refresh()->formatted_cpf);

        $employee->update(['cpf' => '012.345.678-90']);

        $this->assertDatabaseHas('employees', ['id' => $employee->id, 'cpf' => '01234567890']);
        $this->assertSame('012.345.678-90', $employee->refresh()->formatted_cpf);
    }

    public function test_employee_rejects_invalid_cpf_written_directly_to_the_model(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Employee(['cpf' => '529.982.247-24']);
    }

    public function test_evaluation_keeps_historical_department_and_job_title_after_employee_moves(): void
    {
        $evaluation = Evaluation::factory()->create();
        $employee = $evaluation->employee;
        $originalDepartment = $evaluation->department;
        $originalJobTitle = $evaluation->jobTitle;

        $employee->update([
            'department_id' => Department::factory()->create()->id,
            'job_title_id' => JobTitle::factory()->create()->id,
        ]);
        $originalDepartment->delete();
        $originalJobTitle->delete();
        $evaluation->refresh();

        $this->assertTrue($originalDepartment->is($evaluation->department));
        $this->assertTrue($originalJobTitle->is($evaluation->jobTitle));
        $this->assertFalse($originalDepartment->is($evaluation->employee->department));
        $this->assertFalse($originalJobTitle->is($evaluation->employee->jobTitle));
    }

    public function test_answer_keeps_its_snapshot_after_original_question_changes_and_is_deleted(): void
    {
        $evaluation = Evaluation::factory()->create();
        $question = TemplateQuestion::factory()->for($evaluation->evaluationTemplate)->create();
        $original = $question->question_text;
        $answer = $evaluation->answers()->create([
            'template_question_id' => $question->id,
            'question_text_snapshot' => $original,
            'score' => '9',
        ]);

        $question->update(['question_text' => 'Enunciado revisado para o teste.']);
        $this->assertSame($original, $answer->refresh()->question_text_snapshot);
        $this->assertTrue($question->is($answer->templateQuestion));
        $this->assertTrue($evaluation->is($answer->evaluation));
        $this->assertSame(9, $answer->score);

        $question->delete();
        $this->assertNull($answer->refresh()->templateQuestion);
        $this->assertSame($original, $answer->question_text_snapshot);

        $evaluation->delete();
        $this->assertModelMissing($answer);
    }

    public function test_release_reads_are_linked_and_cascaded_while_authored_content_is_preserved(): void
    {
        $this->freezeSecond();
        $author = User::factory()->create(['role' => UserRole::Superadmin]);
        $reader = User::factory()->create();
        $release = $author->createdSystemReleases()->save(SystemRelease::factory()->make());
        $article = $author->createdHelpArticles()->save(HelpArticle::factory()->make());
        $authorsRead = $author->releaseReads()->create(['system_release_id' => $release->id, 'read_at' => now()]);
        $read = $release->reads()->create(['user_id' => $reader->id, 'read_at' => now()]);

        $this->assertTrue($reader->is($read->user));
        $this->assertTrue($release->is($read->systemRelease));
        $this->assertSame([$authorsRead->id, $read->id], $release->reads()->orderBy('id')->pluck('id')->all());
        $this->assertTrue(now()->equalTo($read->refresh()->read_at));
        $this->assertFalse($read->usesTimestamps());

        $author->delete();
        $this->assertNull($release->refresh()->createdBy);
        $this->assertNull($article->refresh()->createdBy);
        $this->assertModelMissing($authorsRead);

        $release->delete();
        $this->assertModelMissing($read);
    }

    public static function softDeleteCases(): array
    {
        return [
            'department' => [Department::class],
            'job title' => [JobTitle::class],
            'employee' => [Employee::class],
            'evaluation template' => [EvaluationTemplate::class],
        ];
    }

    /** @return array<string, array{class-string<Model>, array<string, array{class-string<Model>, string}>, array<string, array{class-string<Model>, string}>}> */
    public static function relationshipCases(): array
    {
        return [
            'User' => [
                User::class,
                [
                    'department' => [Department::class, 'department_id'],
                    'approvedBy' => [User::class, 'approved_by'],
                ],
                [
                    'approvedUsers' => [User::class, 'approved_by'],
                    'createdEmployees' => [Employee::class, 'created_by'],
                    'createdEvaluationTemplates' => [EvaluationTemplate::class, 'created_by'],
                    'createdEvaluationCycles' => [EvaluationCycle::class, 'created_by'],
                    'evaluations' => [Evaluation::class, 'evaluator_id'],
                    'createdSystemReleases' => [SystemRelease::class, 'created_by'],
                    'releaseReads' => [UserReleaseRead::class, 'user_id'],
                    'createdHelpArticles' => [HelpArticle::class, 'created_by'],
                ],
            ],
            'Department' => [
                Department::class,
                [],
                [
                    'users' => [User::class, 'department_id'],
                    'employees' => [Employee::class, 'department_id'],
                    'evaluationTemplates' => [EvaluationTemplate::class, 'department_id'],
                    'evaluations' => [Evaluation::class, 'department_id'],
                ],
            ],
            'JobTitle' => [
                JobTitle::class,
                [],
                [
                    'employees' => [Employee::class, 'job_title_id'],
                    'evaluationTemplates' => [EvaluationTemplate::class, 'job_title_id'],
                    'evaluations' => [Evaluation::class, 'job_title_id'],
                ],
            ],
            'Employee' => [
                Employee::class,
                [
                    'department' => [Department::class, 'department_id'],
                    'jobTitle' => [JobTitle::class, 'job_title_id'],
                    'createdBy' => [User::class, 'created_by'],
                ],
                [
                    'evaluations' => [Evaluation::class, 'employee_id'],
                ],
            ],
            'EvaluationTemplate' => [
                EvaluationTemplate::class,
                [
                    'jobTitle' => [JobTitle::class, 'job_title_id'],
                    'department' => [Department::class, 'department_id'],
                    'createdBy' => [User::class, 'created_by'],
                ],
                [
                    'questions' => [TemplateQuestion::class, 'evaluation_template_id'],
                    'evaluations' => [Evaluation::class, 'evaluation_template_id'],
                ],
            ],
            'TemplateQuestion' => [
                TemplateQuestion::class,
                [
                    'evaluationTemplate' => [EvaluationTemplate::class, 'evaluation_template_id'],
                ],
                [
                    'answers' => [EvaluationAnswer::class, 'template_question_id'],
                ],
            ],
            'EvaluationCycle' => [
                EvaluationCycle::class,
                [
                    'createdBy' => [User::class, 'created_by'],
                ],
                [
                    'evaluations' => [Evaluation::class, 'evaluation_cycle_id'],
                ],
            ],
            'Evaluation' => [
                Evaluation::class,
                [
                    'evaluationCycle' => [EvaluationCycle::class, 'evaluation_cycle_id'],
                    'employee' => [Employee::class, 'employee_id'],
                    'evaluator' => [User::class, 'evaluator_id'],
                    'department' => [Department::class, 'department_id'],
                    'jobTitle' => [JobTitle::class, 'job_title_id'],
                    'evaluationTemplate' => [EvaluationTemplate::class, 'evaluation_template_id'],
                ],
                [
                    'answers' => [EvaluationAnswer::class, 'evaluation_id'],
                ],
            ],
            'EvaluationAnswer' => [
                EvaluationAnswer::class,
                [
                    'evaluation' => [Evaluation::class, 'evaluation_id'],
                    'templateQuestion' => [TemplateQuestion::class, 'template_question_id'],
                ],
                [],
            ],
            'SystemRelease' => [
                SystemRelease::class,
                [
                    'createdBy' => [User::class, 'created_by'],
                ],
                [
                    'reads' => [UserReleaseRead::class, 'system_release_id'],
                ],
            ],
            'UserReleaseRead' => [
                UserReleaseRead::class,
                [
                    'user' => [User::class, 'user_id'],
                    'systemRelease' => [SystemRelease::class, 'system_release_id'],
                ],
                [],
            ],
            'HelpArticle' => [
                HelpArticle::class,
                [
                    'createdBy' => [User::class, 'created_by'],
                ],
                [],
            ],
        ];
    }
}
