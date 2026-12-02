<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\CycleStatus;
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
use App\Models\User;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\EvaluationCyclePolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\EvaluationTemplatePolicy;
use App\Policies\HelpArticlePolicy;
use App\Policies\JobTitlePolicy;
use App\Policies\SystemReleasePolicy;
use App\Policies\UserPolicy;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RbacPoliciesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_all_nine_policies_are_resolved_by_the_gate(): void
    {
        foreach ([
            User::class => UserPolicy::class,
            Department::class => DepartmentPolicy::class,
            JobTitle::class => JobTitlePolicy::class,
            Employee::class => EmployeePolicy::class,
            EvaluationTemplate::class => EvaluationTemplatePolicy::class,
            EvaluationCycle::class => EvaluationCyclePolicy::class,
            Evaluation::class => EvaluationPolicy::class,
            SystemRelease::class => SystemReleasePolicy::class,
            HelpArticle::class => HelpArticlePolicy::class,
        ] as $model => $policy) {
            $this->assertInstanceOf($policy, Gate::getPolicyFor($model));
        }
    }

    #[DataProvider('rolePermissions')]
    public function test_role_permissions_match_the_prd(
        UserRole $role,
        bool $manageBase,
        bool $manageTemplatesAndCycles,
        bool $evaluate,
        bool $manageReleases,
    ): void {
        $department = Department::factory()->create();
        $employee = Employee::factory()->for($department)->create();
        $jobTitle = $employee->jobTitle;
        $template = EvaluationTemplate::factory()->for($jobTitle)->make();
        $cycle = EvaluationCycle::factory()->make(['status' => CycleStatus::Open]);
        $pending = User::factory()->for($department)->make([
            'role' => UserRole::Coordenador,
            'approval_status' => ApprovalStatus::Pending,
        ]);
        $belongsToDepartment = $role === UserRole::Coordenador;
        $actor = User::factory()->create([
            'role' => $role,
            'department_id' => $belongsToDepartment ? $department->id : null,
        ]);
        $gate = Gate::forUser($actor);
        $publishedRelease = SystemRelease::factory()->make(['is_published' => true]);
        $draftRelease = SystemRelease::factory()->make();
        $article = HelpArticle::factory()->make();

        foreach ([
            ['viewAny', User::class, $role === UserRole::Superadmin],
            ['approve', $pending, $role === UserRole::Superadmin],
            ['reject', $pending, $role === UserRole::Superadmin],
            ['viewAny', Department::class, true],
            ['view', $department, true],
            ['create', Department::class, $manageBase],
            ['update', $department, $manageBase],
            ['delete', $department, $manageBase],
            ['viewAny', JobTitle::class, true],
            ['view', $jobTitle, true],
            ['create', JobTitle::class, $manageBase],
            ['update', $jobTitle, $manageBase],
            ['delete', $jobTitle, $manageBase],
            ['view', $employee, true],
            ['viewAny', [Employee::class, $department->id], true],
            ['create', [Employee::class, $department->id], $manageBase || $belongsToDepartment],
            ['update', [$employee, $department->id], $manageBase || $belongsToDepartment],
            ['deactivate', $employee, $manageBase || $belongsToDepartment],
            ['viewAny', EvaluationTemplate::class, $manageTemplatesAndCycles],
            ['view', $template, $manageTemplatesAndCycles],
            ['create', EvaluationTemplate::class, $manageTemplatesAndCycles],
            ['update', $template, $manageTemplatesAndCycles],
            ['duplicate', $template, $manageTemplatesAndCycles],
            ['view', $cycle, true],
            ['viewAny', [EvaluationCycle::class, CycleStatus::Open], true],
            ['create', EvaluationCycle::class, $manageTemplatesAndCycles],
            ['open', $cycle, $manageTemplatesAndCycles],
            ['close', $cycle, $manageTemplatesAndCycles],
            ['create', [Evaluation::class, $employee, $cycle], $evaluate],
            ['view', $publishedRelease, true],
            ['view', $draftRelease, $manageReleases],
            ['create', SystemRelease::class, $manageReleases],
            ['update', $draftRelease, $manageReleases],
            ['publish', $draftRelease, $manageReleases],
            ['create', HelpArticle::class, $manageBase],
            ['update', $article, $manageBase],
        ] as [$ability, $target, $allowed]) {
            $this->assertSame($allowed, $gate->allows($ability, $target), $role->value.' '.$ability);
        }

        foreach (HelpArticleTargetRole::cases() as $targetRole) {
            $allowed = $role === UserRole::Superadmin || match ($targetRole) {
                HelpArticleTargetRole::All => true,
                HelpArticleTargetRole::Rh => $role === UserRole::Rh,
                HelpArticleTargetRole::Coordenador => $role === UserRole::Coordenador,
                HelpArticleTargetRole::Gestao => false,
            };
            $article->target_role = $targetRole;
            $this->assertSame($allowed, $gate->allows('view', $article), $role->value.' '.$targetRole->value);
        }

        $article->target_role = HelpArticleTargetRole::All;
        $article->is_published = false;
        $this->assertSame($manageReleases, $gate->allows('view', $article));
    }

    public function test_coordinator_cannot_list_or_write_outside_the_assigned_department(): void
    {
        $department = Department::factory()->create();
        $own = Employee::factory()->for($department)->create();
        $other = Employee::factory()->create();
        $cycle = EvaluationCycle::factory()->make(['status' => CycleStatus::Open]);
        $actor = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);
        $gate = Gate::forUser($actor);

        $this->assertFalse($gate->allows('view', $other->department));
        $this->assertTrue($gate->allows('viewAny', Employee::class));
        $this->assertFalse($gate->allows('viewAny', [Employee::class, $other->department_id]));
        $this->assertFalse($gate->allows('view', $other));
        $this->assertTrue($gate->allows('create', Employee::class));
        $this->assertFalse($gate->allows('create', [Employee::class, $other->department_id]));
        $this->assertFalse($gate->allows('update', $own));
        $this->assertFalse($gate->allows('update', [$own, $other->department_id]));
        $this->assertFalse($gate->allows('update', [$other, $department->id]));
        $this->assertFalse($gate->allows('deactivate', $other));
        $this->assertFalse($gate->allows('create', [Evaluation::class, $other, $cycle]));
        $this->assertTrue($gate->allows('viewAny', Evaluation::class));
        $this->assertTrue($gate->allows('view', new Evaluation(['department_id' => $department->id, 'employee_id' => $own->id])));
        $this->assertFalse($gate->allows('view', new Evaluation(['department_id' => $other->department_id])));

        $actor->coordinatorDepartments()->detach($department->id);
        $this->assertFalse($gate->allows('view', $own));
        $this->assertFalse($gate->allows('create', [Evaluation::class, $own, $cycle]));
    }

    public function test_evaluations_require_an_active_employee_and_an_open_cycle(): void
    {
        $employee = Employee::factory()->create();
        $actor = User::factory()->for($employee->department)->create(['role' => UserRole::Coordenador]);
        $gate = Gate::forUser($actor);
        $cycle = EvaluationCycle::factory()->make(['status' => CycleStatus::Open]);

        $this->assertFalse($gate->allows('viewAny', EvaluationCycle::class));
        $this->assertFalse($gate->allows('create', Evaluation::class));

        foreach ([CycleStatus::Draft, CycleStatus::Closed] as $status) {
            $cycle->status = $status;
            $this->assertFalse($gate->allows('view', $cycle));
            $this->assertFalse($gate->allows('create', [Evaluation::class, $employee, $cycle]));
        }

        $cycle->status = CycleStatus::Open;
        $employee->is_active = false;
        $this->assertFalse($gate->allows('create', [Evaluation::class, $employee, $cycle]));
        $employee->is_active = true;
        $employee->delete();
        $this->assertFalse($gate->allows('create', [Evaluation::class, $employee, $cycle]));
    }

    public function test_approval_decisions_apply_only_to_pending_coordinators(): void
    {
        $gate = Gate::forUser(User::factory()->make(['role' => UserRole::Rh]));
        foreach ([
            [UserRole::Coordenador, ApprovalStatus::Approved],
            [UserRole::Coordenador, ApprovalStatus::Rejected],
            [UserRole::Rh, ApprovalStatus::Pending],
        ] as [$role, $status]) {
            $candidate = User::factory()->make(['role' => $role, 'approval_status' => $status]);
            $this->assertFalse($gate->allows('approve', $candidate));
            $this->assertFalse($gate->allows('reject', $candidate));
        }
    }

    public function test_inactive_and_unapproved_users_are_denied_even_with_an_administrative_role(): void
    {
        foreach ([
            ['is_active' => false],
            ['approval_status' => ApprovalStatus::Pending],
            ['approval_status' => ApprovalStatus::Rejected],
        ] as $state) {
            $gate = Gate::forUser(User::factory()->make(['role' => UserRole::Superadmin, ...$state]));

            foreach ([
                User::class,
                Department::class,
                JobTitle::class,
                Employee::class,
                EvaluationTemplate::class,
                EvaluationCycle::class,
                Evaluation::class,
                SystemRelease::class,
                HelpArticle::class,
            ] as $model) {
                $this->assertFalse($gate->allows('viewAny', $model), $model);
            }
        }
    }

    public function test_undocumented_evaluation_and_release_deletions_are_denied(): void
    {
        $gate = Gate::forUser(User::factory()->make(['role' => UserRole::Superadmin]));

        $this->assertFalse($gate->allows('update', new Evaluation));
        $this->assertFalse($gate->allows('delete', new Evaluation));
        $this->assertFalse($gate->allows('delete', new SystemRelease));
        $this->assertFalse($gate->allows('delete', new HelpArticle));
    }

    public static function rolePermissions(): array
    {
        return [
            'superadmin' => [UserRole::Superadmin, true, true, true, true],
            'secretary' => [UserRole::Secretario, false, true, false, false],
            'deputy secretary' => [UserRole::Subsecretario, false, true, false, false],
            'human resources' => [UserRole::Rh, true, true, true, false],
            'coordinator' => [UserRole::Coordenador, false, false, true, false],
        ];
    }
}
