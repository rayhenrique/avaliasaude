<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\JobTitle;
use App\Models\SystemRelease;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MvpAcceptanceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_a_coordinator_can_go_from_public_registration_to_an_evaluation_in_their_history(): void
    {
        $department = Department::factory()->create();
        $job = JobTitle::factory()->create();
        $hr = User::factory()->create();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $credentials = ['email' => 'mvp-coordinator@example.test', 'password' => 'Password-for-testing'];

        $this->post(route('register.store'), [
            ...$credentials,
            'name' => 'Coordenador de teste',
            'password_confirmation' => $credentials['password'],
            'department_id' => $department->id,
        ])->assertRedirectToRoute('approval.status');
        $coordinator = User::query()->where('email', $credentials['email'])->sole();
        $this->get(route('panel.module', ['section' => 'avaliacoes']))->assertRedirectToRoute('approval.status');
        $this->post(route('logout'))->assertRedirectToRoute('login');

        $this->actingAs($admin)->postJson(route('coordinator-approvals.approve', $coordinator))
            ->assertOk()->assertJsonPath('approval_status', ApprovalStatus::Approved->value);
        $this->actingAs($hr);
        $templateId = $this->postJson(route('templates.store'), [
            'title' => 'Questionário institucional de teste',
        ])->assertCreated()->json('id');
        $questionId = $this->postJson(route('templates.questions.store', $templateId), [
            'question_text' => 'Pergunta de teste', 'sort_order' => 1,
        ])->assertCreated()->json('id');
        $cycleId = $this->postJson(route('cycles.store'), [
            'name' => 'Ciclo de teste', 'starts_at' => '2026-12-01', 'ends_at' => '2026-12-31',
        ])->assertCreated()->json('id');
        $this->postJson(route('cycles.open', $cycleId))->assertOk();
        $this->post(route('logout'))->assertRedirectToRoute('login');

        $this->post(route('login.store'), $credentials)->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($coordinator->refresh());
        $this->get(route('panel.module', ['section' => 'funcionarios']))->assertOk();
        $employeeId = $this->postJson(route('employees.store'), [
            'name' => 'Funcionário de teste', 'cpf' => '529.982.247-25',
            'department_id' => $department->id, 'job_title_id' => $job->id,
        ])->assertCreated()->assertJsonPath('formatted_cpf', '529.982.247-25')->json('id');

        $this->get(route('panel.module', ['section' => 'avaliacoes']))->assertOk();
        $this->getJson(route('evaluations.questionnaire', [$cycleId, $employeeId]))
            ->assertOk()->assertJsonPath('questionnaires.0.id', $templateId)->assertJsonPath('questionnaires.0.questions.0.id', $questionId);
        $evaluationId = $this->postJson(route('evaluations.store', [$cycleId, $employeeId]), [
            'answers' => [$questionId => 10],
        ])->assertCreated()->assertJsonPath('classification', 'highlight')->json('id');
        $this->get(route('panel.module', ['section' => 'relatorios', 'employee' => $employeeId]))->assertOk();
        $this->getJson(route('reports.history', $employeeId))->assertOk()
            ->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $evaluationId)
            ->assertJsonPath('data.0.average_score', '10.00');
        $this->assertDatabaseHas('evaluations', ['id' => $evaluationId, 'evaluator_id' => $coordinator->id]);
    }

    public function test_the_release_modal_escapes_stored_content_and_is_absent_from_the_public_page(): void
    {
        $title = '<em>Título literal</em>';
        $summary = '<strong>Resumo literal</strong>';
        $change = '<b>Mudança literal</b>';
        SystemRelease::factory()->create([
            'title' => $title,
            'summary' => $summary,
            'changes' => [['type' => 'new', 'text' => $change]],
            'is_published' => true,
            'published_at' => now(),
        ]);

        $this->get(route('landing'))->assertOk()->assertDontSee([$title, $summary, $change])->assertDontSee('data-release-notice', false);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertOk()
            ->assertSee([$title, $summary, $change])->assertDontSee([$title, $summary, $change], false);
    }

    public function test_the_read_endpoint_requires_csrf_and_only_records_authenticated_reads(): void
    {
        // Keep the real middleware in the web stack and disable its PHPUnit shortcut here.
        $this->partialMock(PreventRequestForgery::class, function ($middleware): void {
            $middleware->shouldAllowMockingProtectedMethods()->shouldReceive('runningUnitTests')->andReturnFalse();
        });
        $actor = User::factory()->create();
        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);
        $path = route('releases.mark-read', ['release' => $release, 'next' => 1]);

        $this->actingAs($actor)->withSession(['_token' => str_repeat('t', 40)]);
        $this->postJson($path)->assertStatus(419);
        $this->assertDatabaseMissing('user_release_reads', ['user_id' => $actor->id, 'system_release_id' => $release->id]);

        $this->postJson($path, [], ['X-CSRF-TOKEN' => session()->token()])->assertOk()->assertJsonPath('has_unread', false);
        $this->assertDatabaseHas('user_release_reads', ['user_id' => $actor->id, 'system_release_id' => $release->id]);
    }
}
