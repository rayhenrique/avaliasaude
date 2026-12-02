<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoordinatorApprovalWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('approvers')]
    public function test_allowed_roles_list_and_decide_only_pending_coordinators(UserRole $role): void
    {
        $this->freezeSecond();
        $staff = User::factory()->create(['role' => $role]);
        $pending = ['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending];
        $approved = User::factory()->create($pending);
        $rejected = User::factory()->create($pending);
        User::factory()->create(['role' => UserRole::Coordenador]);
        User::factory()->create(['approval_status' => ApprovalStatus::Pending]);

        $this->actingAs($staff)->getJson(route('coordinator-approvals.index'))
            ->assertOk()->assertJsonPath('total', 2)->assertJsonMissingPath('data.0.password');
        $this->postJson(route('coordinator-approvals.approve', $approved), ['role' => 'superadmin'])
            ->assertOk()->assertJsonPath('approval_status', 'approved')->assertJsonPath('approved_by', $staff->id);
        $this->assertSame(UserRole::Coordenador, $approved->refresh()->role);
        $this->assertTrue(now()->equalTo($approved->approved_at));
        $this->postJson(route('coordinator-approvals.reject', $rejected), ['rejection_reason' => str_repeat('x', 256)])
            ->assertUnprocessable()->assertJsonValidationErrors('rejection_reason');
        $this->postJson(route('coordinator-approvals.reject', $rejected), ['rejection_reason' => 'Dados incompletos'])
            ->assertOk()->assertJsonPath('approval_status', 'rejected')->assertJsonPath('rejection_reason', 'Dados incompletos');
        $this->postJson(route('coordinator-approvals.approve', $rejected))->assertForbidden();
        $this->postJson(route('coordinator-approvals.reject', $approved))->assertForbidden();
    }

    #[DataProvider('deniedRoles')]
    public function test_other_roles_cannot_list_or_approve_coordinators(UserRole $role): void
    {
        $actor = User::factory()->create(['role' => $role]);
        $candidate = User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);
        $this->actingAs($actor);
        $this->getJson(route('coordinator-approvals.index'))->assertForbidden();
        $this->postJson(route('coordinator-approvals.approve', $candidate))->assertForbidden();
        $this->postJson(route('coordinator-approvals.reject', $candidate))->assertForbidden();
        $this->assertSame(ApprovalStatus::Pending, $candidate->refresh()->approval_status);
    }

    public static function approvers(): array
    {
        return [[UserRole::Superadmin], [UserRole::Rh]];
    }

    public static function deniedRoles(): array
    {
        return [[UserRole::Secretario], [UserRole::Subsecretario], [UserRole::Coordenador]];
    }
}
