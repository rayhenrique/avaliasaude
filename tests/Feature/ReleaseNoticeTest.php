<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SystemRelease;
use App\Models\User;
use App\Models\UserReleaseRead;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ReleaseNoticeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_oldest_unread_release_is_presented_one_at_a_time(): void
    {
        $oldest = SystemRelease::factory()->create([
            'title' => 'Versão mais antiga',
            'is_published' => true,
            'published_at' => now()->subDays(2),
        ]);
        $newest = SystemRelease::factory()->create([
            'title' => 'Versão mais recente',
            'is_published' => true,
            'published_at' => now()->subDay(),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$oldest->id.'"', false)
            ->assertSee('Versão mais antiga')
            ->assertDontSee('data-release-notice="'.$newest->id.'"', false);

        $this->postJson(route('releases.mark-read', $oldest))->assertNoContent();

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$newest->id.'"', false)
            ->assertSee('Versão mais recente')
            ->assertDontSee('data-release-notice="'.$oldest->id.'"', false);

        $this->postJson(route('releases.mark-read', $newest))->assertNoContent();

        $this->get(route('dashboard'))->assertOk()->assertDontSee('data-release-notice', false);
    }

    public function test_reading_a_release_is_individual_per_user(): void
    {
        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);
        $reader = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($reader)->postJson(route('releases.mark-read', $release))->assertNoContent();
        $this->assertDatabaseHas('user_release_reads', [
            'user_id' => $reader->id,
            'system_release_id' => $release->id,
        ]);

        $this->actingAs($other)->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$release->id.'"', false);

        $this->actingAs($reader)->get(route('dashboard'))->assertOk()
            ->assertDontSee('data-release-notice', false);
    }

    public function test_closing_without_confirming_keeps_the_release_unread(): void
    {
        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$release->id.'"', false);
        $this->get(route('panel.module', ['section' => 'versoes']))->assertOk()
            ->assertSee('data-release-notice="'.$release->id.'"', false);

        $this->assertDatabaseEmpty('user_release_reads');
    }

    public function test_unpublished_releases_are_not_presented(): void
    {
        $published = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);
        $draft = SystemRelease::factory()->create(['title' => 'Rascunho privado']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$published->id.'"', false)
            ->assertDontSee('Rascunho privado');
        $this->assertFalse($draft->is_published);
    }

    public function test_new_release_appears_after_the_previous_one_was_read(): void
    {
        $first = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()->subDay()]);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('releases.mark-read', $first))->assertNoContent();

        $second = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$second->id.'"', false)
            ->assertDontSee('data-release-notice="'.$first->id.'"', false);
    }

    public function test_release_created_during_an_open_session_is_presented_on_the_next_request(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('data-release-notice', false);

        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);

        $this->get(route('dashboard'))->assertOk()
            ->assertSee('data-release-notice="'.$release->id.'"', false);
    }

    public function test_guests_do_not_receive_the_authenticated_read_notice(): void
    {
        $release = SystemRelease::factory()->create(['is_published' => true, 'published_at' => now()]);

        $this->get(route('login'))->assertOk()->assertDontSee('data-release-notice', false);
        $this->get(route('landing'))->assertOk()
            ->assertDontSee(route('releases.mark-read', $release));

        $this->assertDatabaseEmpty('user_release_reads');
        $this->assertSame(0, UserReleaseRead::query()->count());
    }
}
