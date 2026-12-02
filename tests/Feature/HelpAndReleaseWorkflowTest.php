<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Models\HelpArticle;
use App\Models\SystemRelease;
use App\Models\User;
use App\Models\UserReleaseRead;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HelpAndReleaseWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_help_search_and_slug_reads_are_filtered_by_publication_and_target_role(): void
    {
        $all = HelpArticle::factory()->create(['target_role' => HelpArticleTargetRole::All, 'category' => 'Acesso']);
        $coordinator = HelpArticle::factory()->create(['target_role' => HelpArticleTargetRole::Coordenador]);
        $hr = HelpArticle::factory()->create(['target_role' => HelpArticleTargetRole::Rh]);
        $management = HelpArticle::factory()->create(['target_role' => HelpArticleTargetRole::Gestao]);
        $draft = HelpArticle::factory()->create(['is_published' => false]);

        $this->actingAs(User::factory()->create(['role' => UserRole::Coordenador]))
            ->getJson(route('help-articles.index'))->assertOk()->assertJsonPath('total', 2);
        $this->getJson(route('help-articles.index', ['category' => 'Acesso', 'target_role' => 'all']))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $all->id);
        $this->getJson(route('help-articles.index', ['target_role' => 'rh']))->assertOk()->assertJsonPath('total', 0);
        $this->getJson(route('help-articles.show', $coordinator->slug))->assertOk();
        $this->getJson(route('help-articles.show', $hr->slug))->assertNotFound();
        $this->getJson(route('help-articles.show', $draft->slug))->assertNotFound();

        $this->actingAs(User::factory()->create(['role' => UserRole::Secretario]));
        $this->getJson(route('help-articles.show', $management->slug))->assertNotFound();
        $this->getJson(route('manage.help-articles.index'))->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]))
            ->getJson(route('help-articles.show', $management->slug))->assertOk();
        $this->getJson(route('manage.help-articles.show', $draft))->assertOk();
    }

    public function test_hr_edits_publication_but_cannot_manage_articles_for_undefined_management_group(): void
    {
        $staff = User::factory()->create();
        $this->actingAs($staff);
        $fields = ['title' => 'Acesso', 'slug' => 'acesso', 'category' => 'Início', 'content' => 'Veja os passos.', 'is_published' => false];
        $this->postJson(route('manage.help-articles.store'), [...$fields, 'target_role' => 'gestao'])->assertForbidden();
        $id = $this->postJson(route('manage.help-articles.store'), $fields)->assertCreated()->assertJsonPath('is_published', false)->assertJsonPath('created_by', $staff->id)->json('id');
        $this->postJson(route('manage.help-articles.store'), $fields)->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->getJson(route('help-articles.show', 'acesso'))->assertNotFound();
        $this->patchJson(route('manage.help-articles.update', $id), ['is_published' => true, 'target_role' => 'rh'])
            ->assertOk()->assertJsonPath('target_role', 'rh');
        $this->getJson(route('help-articles.show', 'acesso'))->assertOk();
        $this->patchJson(route('manage.help-articles.update', $id), ['is_published' => false])->assertOk();
        $this->getJson(route('help-articles.show', 'acesso'))->assertNotFound();

        $management = HelpArticle::factory()->create(['target_role' => HelpArticleTargetRole::Gestao]);
        $this->getJson(route('manage.help-articles.show', $management))->assertForbidden();
        $this->patchJson(route('manage.help-articles.update', $management), ['title' => 'Tentativa'])->assertForbidden();
    }

    public function test_superadmin_validates_creates_edits_and_publishes_releases_preserving_the_publication_date(): void
    {
        $this->freezeSecond();
        $admin = User::factory()->create(['role' => UserRole::Superadmin]);
        $this->actingAs($admin);
        $fields = [
            'version' => 'v1.2.3',
            'title' => 'Atualização do sistema',
            'summary' => 'Agora você pode consultar as novidades.',
            'changes' => [['type' => 'improved', 'text' => 'Melhorias na consulta.']],
        ];
        $this->postJson(route('manage.releases.store'), [...$fields, 'changes' => [['type' => 'wrong', 'text' => 'Inválido']]])
            ->assertUnprocessable()->assertJsonValidationErrors('changes.0.type');
        $id = $this->postJson(route('manage.releases.store'), $fields)->assertCreated()
            ->assertJsonPath('is_published', false)->assertJsonPath('created_by', $admin->id)->json('id');
        $this->postJson(route('manage.releases.store'), $fields)->assertUnprocessable()->assertJsonValidationErrors('version');
        $this->patchJson(route('manage.releases.update', $id), ['title' => 'Título revisto'])
            ->assertOk()->assertJsonPath('title', 'Título revisto');

        $publishedAt = $this->postJson(route('manage.releases.publish', $id))->assertOk()
            ->assertJsonPath('is_published', true)->json('published_at');
        $this->assertNotNull($publishedAt);
        $this->travel(1)->days();
        $this->postJson(route('manage.releases.publish', $id))->assertOk()->assertJsonPath('published_at', $publishedAt);
    }

    public function test_published_releases_can_be_marked_once_per_user_without_replacing_the_first_read_time(): void
    {
        $this->freezeSecond();
        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);
        $unpublished = SystemRelease::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user)->getJson(route('releases.index'))->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.id', $release->id)->assertJsonPath('data.0.read', false);
        $this->postJson(route('manage.releases.publish', $unpublished))->assertForbidden();
        $this->postJson(route('releases.mark-read', $unpublished))->assertNotFound();
        $this->postJson(route('releases.mark-read', $release), ['user_id' => -1])->assertNoContent();
        $first = UserReleaseRead::query()->sole();
        $this->assertSame($user->id, $first->user_id);
        $this->travel(1)->days();
        $this->postJson(route('releases.mark-read', $release))->assertNoContent();
        $this->assertDatabaseCount('user_release_reads', 1);
        $this->assertTrue($first->read_at->equalTo($first->fresh()->read_at));
        $this->getJson(route('releases.index'))->assertOk()->assertJsonPath('data.0.read', true);

        $this->actingAs(User::factory()->create(['role' => UserRole::Secretario]))
            ->getJson(route('releases.index'))->assertOk()->assertJsonPath('data.0.read', false);
    }
}
