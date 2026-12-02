<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\CycleStatus;
use App\Enums\EvaluationClassification;
use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\HelpArticle;
use App\Models\JobTitle;
use App\Models\SystemRelease;
use App\Models\TemplateQuestion;
use App\Models\User;
use App\Rules\ValidCpf;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class ModelFactoriesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_planned_factories_persist_records_with_compatible_relationships_and_casts(): void
    {
        $this->freezeSecond();
        $department = Department::factory()->create();
        $jobTitle = JobTitle::factory()->create();
        $approver = User::factory()->create(['role' => UserRole::Superadmin]);
        $coordinator = User::factory()->for($department)->for($approver, 'approvedBy')->create([
            'role' => UserRole::Coordenador,
            'approval_status' => ApprovalStatus::Approved,
            'approved_at' => now(),
            'password' => 'password-for-test',
        ]);
        $employee = Employee::factory()->for($department)->for($jobTitle)->for($coordinator, 'createdBy')->create();
        $template = EvaluationTemplate::factory()->for($jobTitle)->for($department)->for($approver, 'createdBy')->create();
        $question = TemplateQuestion::factory()->for($template)->create();
        $cycle = EvaluationCycle::factory()->for($approver, 'createdBy')->create();
        $evaluation = Evaluation::factory()
            ->for($cycle, 'evaluationCycle')
            ->for($employee)
            ->for($template)
            ->for($coordinator, 'evaluator')
            ->create();
        $release = SystemRelease::factory()->for($approver, 'createdBy')->create([
            'is_published' => true,
            'published_at' => now(),
        ]);
        $article = HelpArticle::factory()->for($approver, 'createdBy')->create();

        $coordinator->refresh();
        $employee->refresh();
        $template->refresh();
        $question->refresh();
        $cycle->refresh();
        $evaluation->refresh();
        $release->refresh();
        $article->refresh();

        $this->assertTrue($department->is($coordinator->department));
        $this->assertTrue($approver->is($coordinator->approvedBy));
        $this->assertTrue($coordinator->is($approver->approvedUsers()->sole()));
        $this->assertTrue($coordinator->is($employee->createdBy));
        $this->assertTrue($employee->is($department->employees()->sole()));
        $this->assertTrue($employee->is($jobTitle->employees()->sole()));
        $this->assertTrue($template->is($question->evaluationTemplate));
        $this->assertTrue($question->is($template->questions()->sole()));
        $this->assertTrue($evaluation->is($cycle->evaluations()->sole()));
        $this->assertTrue($evaluation->is($coordinator->evaluations()->sole()));
        $this->assertTrue($release->is($approver->createdSystemReleases()->sole()));
        $this->assertTrue($article->is($approver->createdHelpArticles()->sole()));

        $this->assertSame(UserRole::Coordenador, $coordinator->role);
        $this->assertSame(ApprovalStatus::Approved, $coordinator->approval_status);
        $this->assertTrue(now()->equalTo($coordinator->approved_at));
        $this->assertInstanceOf(CarbonInterface::class, $coordinator->email_verified_at);
        $this->assertTrue($coordinator->is_active);
        $this->assertTrue(Hash::check('password-for-test', $coordinator->password));
        $this->assertArrayNotHasKey('password', $coordinator->toArray());
        $this->assertArrayNotHasKey('remember_token', $coordinator->toArray());

        $this->assertTrue($department->refresh()->is_active);
        $this->assertTrue($jobTitle->refresh()->is_active);
        $this->assertTrue($employee->is_active);
        $this->assertTrue($template->is_active);
        $this->assertTrue($question->is_active);
        $this->assertSame(1, $question->sort_order);
        $this->assertSame(CycleStatus::Draft, $cycle->status);
        $this->assertTrue(today()->subDays(7)->equalTo($cycle->starts_at));
        $this->assertTrue(today()->addDays(7)->equalTo($cycle->ends_at));
        $this->assertSame(EvaluationClassification::Good, $evaluation->classification);
        $this->assertSame('8.50', $evaluation->average_score);
        $this->assertTrue(now()->equalTo($evaluation->submitted_at));
        $this->assertTrue($release->is_published);
        $this->assertTrue(now()->equalTo($release->published_at));
        $this->assertCount(1, $release->changes);
        $this->assertSame('improved', $release->changes[0]['type']);
        $this->assertSame('Melhorias na apresentação das informações.', $release->changes[0]['text']);
        $this->assertSame(HelpArticleTargetRole::All, $article->target_role);
        $this->assertSame(1, $article->sort_order);
        $this->assertTrue($article->is_published);
    }

    public function test_evaluation_defaults_copy_the_employee_snapshot_and_use_a_compatible_template(): void
    {
        $evaluations = Evaluation::factory()->count(2)->create();

        foreach ($evaluations as $evaluation) {
            $evaluation->load(['employee', 'evaluationTemplate', 'evaluationCycle', 'evaluator']);
            $this->assertSame($evaluation->employee->department_id, $evaluation->department_id);
            $this->assertSame($evaluation->employee->job_title_id, $evaluation->job_title_id);
            $this->assertSame($evaluation->job_title_id, $evaluation->evaluationTemplate->job_title_id);
            $this->assertSame($evaluation->department_id, $evaluation->evaluationTemplate->department_id);
            $this->assertSame(CycleStatus::Open, $evaluation->evaluationCycle->status);
            $this->assertSame(UserRole::Rh, $evaluation->evaluator->role);
        }
        $this->assertCount(2, $evaluations->pluck('evaluation_cycle_id')->unique());
        $this->assertCount(2, $evaluations->pluck('employee_id')->unique());
    }

    public function test_explicit_cycle_and_employee_relationships_allow_distinct_factory_records(): void
    {
        $first = Evaluation::factory()->create();
        $sameCycle = Evaluation::factory()->for($first->evaluationCycle)->create();
        $sameEmployee = Evaluation::factory()->for($first->employee)->for($first->evaluationTemplate)->create();

        $this->assertSame($first->evaluation_cycle_id, $sameCycle->evaluation_cycle_id);
        $this->assertNotSame($first->employee_id, $sameCycle->employee_id);
        $this->assertSame($first->employee_id, $sameEmployee->employee_id);
        $this->assertNotSame($first->evaluation_cycle_id, $sameEmployee->evaluation_cycle_id);
    }

    public function test_factories_generate_unique_fields_and_valid_cpf_values(): void
    {
        $department = Department::factory()->create();
        $jobTitle = JobTitle::factory()->create();
        $employees = Employee::factory()->for($department)->for($jobTitle)->count(5)->create();
        $releases = SystemRelease::factory()->count(2)->create();
        $articles = HelpArticle::factory()->count(2)->create();

        $this->assertCount(5, $employees->pluck('cpf')->unique());
        foreach ($employees as $employee) {
            $this->assertSame($employee->cpf, ValidCpf::validatedDigits($employee->cpf));
            $this->assertTrue(Validator::make(
                ['cpf' => $employee->formatted_cpf],
                ['cpf' => ['required', new ValidCpf]],
            )->passes());
        }
        $this->assertCount(2, $releases->pluck('version')->unique());
        $this->assertCount(2, $articles->pluck('slug')->unique());
    }
}
