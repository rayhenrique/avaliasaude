<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationTemplate;
use App\Models\SystemRelease;
use App\Models\TemplateQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhaseFiveInterfaceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_landing_renders_seven_sections_with_real_links_without_creating_records(): void
    {
        $this->get(route('landing'))->assertOk()
            ->assertSee('Avaliação de desempenho simples, justa e')
            ->assertSee('no bolso do coordenador.')
            ->assertSee('Adeus aos 18 links soltos no WhatsApp.')
            ->assertSee('Do cadastro à avaliação em menos de 3 minutos.')
            ->assertSee('Transparência total nas notas e alertas.')
            ->assertSee('Cada perfil vê exatamente o que precisa.')
            ->assertSee('Pronto para iniciar o ciclo avaliativo?')
            ->assertSee('Funcionário ilustrativo')
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertDontSee('data-release-notice', false);

        foreach (['departments', 'job_titles', 'employees', 'system_releases', 'user_release_reads', 'help_articles'] as $table) {
            $this->assertDatabaseEmpty($table);
        }
    }

    #[DataProvider('navigationCases')]
    public function test_panel_renders_navigation_for_each_profile(UserRole $role, array $allowed, array $denied): void
    {
        $actor = User::factory()->for(Department::factory())->create(['role' => $role]);

        $dashboard = $this->actingAs($actor)->get(route('dashboard'))->assertOk()
            ->assertSee('Painel de desempenho')->assertSee('Nenhum alerta crítico');

        foreach ($allowed as $section) {
            $url = route('panel.module', ['section' => $section]);
            $dashboard->assertSee($url);
            $this->get($url)->assertOk()->assertViewIs('panel.module')->assertViewHas('section', $section);
        }
        foreach ($denied as $section) {
            $url = route('panel.module', ['section' => $section]);
            $dashboard->assertDontSee($url);
            $this->get($url)->assertForbidden();
        }
    }

    public function test_guest_and_pending_coordinator_cannot_render_protected_pages(): void
    {
        $url = route('panel.module', ['section' => 'funcionarios']);
        $this->get($url)->assertRedirectToRoute('login');
        $user = User::factory()->create(['role' => UserRole::Coordenador, 'approval_status' => ApprovalStatus::Pending]);
        $this->actingAs($user)->get($url)->assertRedirectToRoute('approval.status');
    }

    public function test_public_release_link_leads_to_github_and_reading_prevents_the_modal_from_reopening(): void
    {
        $release = SystemRelease::factory()->create([
            'title' => 'Mais clareza nos relatórios',
            'is_published' => true,
            'published_at' => now(),
        ]);
        SystemRelease::factory()->create(['title' => 'Rascunho privado']);

        $this->get(route('landing'))->assertOk()->assertSee($release->version)
            ->assertSee('https://github.com/rayhenrique/avaliasaude/releases')->assertDontSee('Rascunho privado')
            ->assertDontSee('data-release-notice', false)
            ->assertDontSee(route('releases.mark-read', $release));
        $this->assertDatabaseEmpty('user_release_reads');

        $user = User::factory()->create();
        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$release->id.'"', false)->assertSee('Entendi')
            ->assertDontSee('Rascunho privado');
        $this->postJson(route('releases.mark-read', $release))->assertNoContent();
        $this->get(route('panel.module', ['section' => 'versoes']))->assertOk()
            ->assertDontSee('data-release-notice', false)->assertSee($release->version);
        $this->assertDatabaseHas('user_release_reads', ['user_id' => $user->id, 'system_release_id' => $release->id]);
    }

    public function test_employee_page_supplies_existing_routes_for_json_forms_and_search_keeps_department_scope(): void
    {
        $department = Department::factory()->create();
        $own = Employee::factory()->for($department)->create(['name' => 'Pessoa do setor', 'cpf' => '52998224725']);
        $outside = Employee::factory()->create(['name' => 'Pessoa externa', 'cpf' => '01234567890']);
        $actor = User::factory()->for($department)->create(['role' => UserRole::Coordenador]);

        $this->actingAs($actor)->get(route('panel.module', ['section' => 'funcionarios']))->assertOk()
            ->assertViewHas('config', fn (array $config): bool => $config['store'] === route('employees.store')
                && $config['primaryDepartment'] === $department->id && $config['canWrite'] && ! $config['canDelete']);
        $this->getJson(route('employees.index', ['search' => $own->formatted_cpf]))->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $own->id);
        $this->getJson(route('employees.index', ['search' => $outside->formatted_cpf]))->assertOk()->assertJsonPath('total', 0);
        $this->postJson(route('employees.store'), [
            'name' => 'Duplicado', 'department_id' => $department->id, 'job_title_id' => $own->job_title_id, 'cpf' => $own->formatted_cpf,
        ])->assertUnprocessable()->assertJsonPath('errors.cpf.0', 'CPF já cadastrado. Procure o RH para verificar o cadastro ou solicitar a transferência.');
    }

    public function test_report_options_and_employee_export_are_scoped_to_authorized_history(): void
    {
        $own = Evaluation::factory()->create();
        $outside = Evaluation::factory()->create();
        $actor = User::factory()->for($own->department)->create(['role' => UserRole::Coordenador]);

        $this->actingAs($actor)->getJson(route('reports.options'))->assertOk()->assertJsonCount(1, 'cycles')
            ->assertJsonPath('cycles.0.id', $own->evaluation_cycle_id)->assertJsonCount(1, 'departments')
            ->assertJsonPath('departments.0.id', $own->department_id)->assertJsonCount(1, 'jobs');
        $this->get(route('reports.export', ['employee_id' => $own->employee_id]))->assertOk()->assertDownload();
        $this->getJson(route('reports.export', ['employee_id' => $outside->employee_id]))->assertForbidden();
    }

    public function test_question_reordering_is_atomic_and_rejects_questions_from_another_template(): void
    {
        $template = EvaluationTemplate::factory()->create();
        $first = TemplateQuestion::factory()->for($template)->create(['sort_order' => 1]);
        $second = TemplateQuestion::factory()->for($template)->create(['sort_order' => 2, 'is_active' => false]);
        $outside = TemplateQuestion::factory()->create();
        $path = route('templates.questions.reorder', $template);

        $this->actingAs(User::factory()->create(['role' => UserRole::Secretario]))
            ->patchJson($path, ['question_ids' => [$second->id, $outside->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('question_ids');
        $this->assertSame(1, $first->refresh()->sort_order);
        $this->assertSame(2, $second->refresh()->sort_order);

        $this->patchJson($path, ['question_ids' => [$second->id, $first->id]])
            ->assertOk()->assertJsonPath('0.id', $second->id)->assertJsonPath('0.is_active', false);
        $this->assertSame(2, $first->refresh()->sort_order);

        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador]))
            ->patchJson($path, ['question_ids' => [$first->id, $second->id]])->assertForbidden();
    }

    public static function navigationCases(): array
    {
        return [
            'superadmin' => [UserRole::Superadmin, ['aprovacoes', 'usuarios', 'questionarios', 'versoes'], []],
            'rh' => [UserRole::Rh, ['setores', 'avaliacoes', 'ajuda'], ['aprovacoes', 'usuarios']],
            'secretário' => [UserRole::Secretario, ['questionarios', 'ciclos', 'relatorios'], ['aprovacoes', 'avaliacoes']],
            'subsecretário' => [UserRole::Subsecretario, ['setores', 'cargos', 'funcionarios'], ['aprovacoes', 'avaliacoes']],
            'coordenador' => [UserRole::Coordenador, ['setores', 'funcionarios', 'avaliacoes', 'relatorios'], ['aprovacoes', 'questionarios']],
        ];
    }
}
