<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ApprovalAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guests_cannot_access_dashboard_or_approval_status(): void
    {
        $this->get(route('dashboard'))->assertRedirectToRoute('login');
        $this->get(route('approval.status'))->assertRedirectToRoute('login');
        $this->post(route('logout'))->assertRedirectToRoute('login');
    }

    public function test_pending_coordinator_can_see_status_but_cannot_access_dashboard(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Coordenador,
            'approval_status' => ApprovalStatus::Pending,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirectToRoute('approval.status');
        $this->getJson(route('dashboard'))->assertForbidden();
        $this->get(route('approval.status'))->assertOk()->assertSee('Aguardando aprovação');
        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_rejected_coordinator_can_see_the_escaped_reason_but_cannot_access_dashboard(): void
    {
        $reason = '<em>Cadastro incompleto</em>';
        $user = User::factory()->create([
            'role' => UserRole::Coordenador,
            'approval_status' => ApprovalStatus::Rejected,
            'rejection_reason' => $reason,
        ]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirectToRoute('approval.status');
        $this->get(route('approval.status'))->assertOk()
            ->assertSee('Cadastro rejeitado')
            ->assertSee($reason)
            ->assertDontSee($reason, false);
    }

    public function test_rejected_coordinator_without_reason_still_sees_the_rejected_status(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::Coordenador,
            'approval_status' => ApprovalStatus::Rejected,
        ]);

        $this->actingAs($user)->get(route('approval.status'))->assertOk()
            ->assertSee('Cadastro rejeitado')
            ->assertDontSee('Motivo da rejeição');
    }

    public function test_approved_active_user_can_access_the_dashboard(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('approval.status'))->assertRedirectToRoute('dashboard');
        $this->get(route('dashboard'))->assertOk()->assertSee('Painel de desempenho');
    }

    public function test_deactivated_user_is_logged_out_when_accessing_dashboard_or_status(): void
    {
        $user = User::factory()->create(['is_active' => false]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirectToRoute('login')
            ->assertSessionHasErrors(['email' => 'Sua conta está inativa. Procure a administração.']);
        $this->assertGuest();

        $this->actingAs($user)->getJson(route('approval.status'))->assertForbidden();
        $this->assertGuest();
    }
}
