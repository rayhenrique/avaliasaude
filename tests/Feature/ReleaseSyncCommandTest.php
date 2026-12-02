<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SystemRelease;
use App\Models\User;
use App\Models\UserReleaseRead;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReleaseSyncCommandTest extends TestCase
{
    use DatabaseTransactions;

    private const string RELEASE_URL = 'https://api.github.com/repos/rayhenrique/avaliasaude/releases/tags/v1.2.3';

    private const string CATALOGUE_URL = 'https://api.github.com/repos/rayhenrique/avaliasaude/releases';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_published_release_is_synchronized_with_friendly_notes(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload())]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('Novas ou atualizadas: 1')
            ->assertExitCode(0);

        $release = SystemRelease::query()->sole();

        $this->assertSame('v1.2.3', $release->version);
        $this->assertSame('Atualização de usuários', $release->title);
        $this->assertSame($this->payload()['body'], $release->source_notes);
        $this->assertSame('Esta atualização traz 1 novidade, 1 correção e 1 melhoria.', $release->summary);
        $this->assertEquals([
            ['type' => 'new', 'text' => 'Adiciona gestão de usuários'],
            ['type' => 'fixed', 'text' => 'Corrige exibição do modal'],
            ['type' => 'improved', 'text' => 'Melhora desempenho da listagem'],
        ], $release->changes);
        $this->assertTrue($release->is_published);
        $this->assertSame('2026-12-02', $release->published_at->format('Y-m-d'));
        $this->assertSame('https://github.com/rayhenrique/avaliasaude/releases/tag/v1.2.3', $release->github_tag_url);
        $this->assertNull($release->created_by);

        Http::assertSent(fn (Request $request): bool => $request->url() === self::RELEASE_URL
            && $request->hasHeader('User-Agent', 'AvaliaSaude')
            && $request->hasHeader('X-GitHub-Api-Version', '2022-11-28'));
    }

    public function test_release_without_user_facing_changes_uses_a_maintenance_summary(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload([
            'name' => 'v1.2.3',
            'body' => "### Documentação\n\n* atualiza manual ([abc1234](https://github.com/rayhenrique/avaliasaude/commit/abc1234))\n\n### Manutenção\n\n* configura pipeline ([def5678](https://github.com/rayhenrique/avaliasaude/commit/def5678))",
        ]))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])->assertExitCode(0);

        $release = SystemRelease::query()->sole();

        $this->assertSame('v1.2.3', $release->title);
        $this->assertSame(
            'Esta atualização inclui ajustes internos e melhorias de manutenção, sem mudanças visíveis na interface.',
            $release->summary,
        );
        $this->assertSame([], $release->changes);
    }

    public function test_refreshing_official_notes_keeps_the_row_and_read_receipt_and_is_idempotent(): void
    {
        $revised = $this->payload(['name' => 'Título revisto no GitHub', 'body' => "### Correções\n\n* corrige detalhes"]);
        Http::fake([
            self::RELEASE_URL => Http::sequence()
                ->push($this->payload())
                ->push($revised)
                ->push($revised),
        ]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])->assertExitCode(0);
        $release = SystemRelease::query()->sole();
        $reader = User::factory()->create();
        $readAt = now()->subDay()->startOfSecond();
        UserReleaseRead::query()->create(['user_id' => $reader->id, 'system_release_id' => $release->id, 'read_at' => $readAt]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('Novas ou atualizadas: 1')->assertExitCode(0);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('Novas ou atualizadas: 0')
            ->assertExitCode(0);

        $this->assertDatabaseCount('system_releases', 1);
        $this->assertSame($revised['name'], $release->refresh()->title);
        $this->assertSame($revised['body'], $release->source_notes);
        $this->assertEquals([['type' => 'fixed', 'text' => 'Corrige detalhes']], $release->changes);
        $this->assertDatabaseCount('user_release_reads', 1);
        $this->assertDatabaseHas('user_release_reads', ['user_id' => $reader->id, 'system_release_id' => $release->id, 'read_at' => $readAt]);
    }

    public function test_a_local_draft_with_the_same_tag_is_updated_from_the_official_release(): void
    {
        $draft = SystemRelease::factory()->create([
            'version' => 'v1.2.3',
            'title' => 'Título administrativo',
            'summary' => 'Resumo administrativo',
            'changes' => [['type' => 'new', 'text' => 'Texto administrativo']],
            'is_published' => false,
            'published_at' => null,
        ]);
        Http::fake([self::RELEASE_URL => Http::response($this->payload())]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('Novas ou atualizadas: 1')
            ->assertExitCode(0);

        $draft->refresh();

        $this->assertDatabaseCount('system_releases', 1);
        $this->assertTrue($draft->is_published);
        $this->assertSame($this->payload()['name'], $draft->title);
        $this->assertSame($this->payload()['body'], $draft->source_notes);
        $this->assertNotNull($draft->published_at);
        $this->assertSame('https://github.com/rayhenrique/avaliasaude/releases/tag/v1.2.3', $draft->github_tag_url);
    }

    public function test_draft_release_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload(['draft' => true]))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('rascunho')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_prerelease_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload(['prerelease' => true]))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('pré-lançamento')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_missing_release_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response(['message' => 'Not Found'], 404)]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('não foi encontrado')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_http_error_is_rejected_without_changing_existing_releases(): void
    {
        $existing = SystemRelease::factory()->create(['version' => 'v1.2.3']);
        Http::fake([self::RELEASE_URL => Http::response(['message' => 'Server Error'], 500)]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('status HTTP 500')
            ->assertExitCode(1);

        $this->assertDatabaseCount('system_releases', 1);
        $this->assertSame($existing->title, $existing->fresh()->title);
    }

    public function test_timeout_is_reported_without_changing_existing_releases(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('tempo esperado')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_invalid_json_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response('not-json', 200, ['Content-Type' => 'application/json'])]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('JSON válido')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_invalid_tag_format_is_rejected_before_any_request(): void
    {
        Http::fake();

        $this->artisan('releases:sync', ['version' => '1.2.3'])
            ->expectsOutputToContain('Versão inválida')
            ->assertExitCode(1);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_release_with_a_different_tag_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload(['tag_name' => 'v9.9.9']))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('não corresponde')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_release_without_a_valid_publication_date_is_rejected(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload(['published_at' => null]))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('data de publicação')
            ->assertExitCode(1);

        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_sync_without_a_tag_imports_every_page_and_preserves_other_historical_records(): void
    {
        $legacy = SystemRelease::factory()->create(['version' => 'v1.0.0', 'is_published' => true, 'published_at' => now()->subYears(2)]);
        Http::fake([
            self::CATALOGUE_URL.'?per_page=100&page=1' => Http::response([
                $this->payload(),
                $this->payload(['tag_name' => 'v3.0.0', 'draft' => true]),
                $this->payload(['tag_name' => 'v4.0.0', 'prerelease' => true]),
                $this->payload(['tag_name' => 'preview-tag']),
            ], 200, ['Link' => '<'.self::CATALOGUE_URL.'?page=2>; rel="next"']),
            self::CATALOGUE_URL.'?per_page=100&page=2' => Http::response([
                $this->payload([
                    'tag_name' => 'v1.1.0', 'published_at' => '2026-11-01T11:00:00Z',
                    'html_url' => 'https://github.com/rayhenrique/avaliasaude/releases/tag/v1.1.0',
                ]),
            ]),
        ]);

        $this->artisan('releases:sync')->expectsOutputToContain('Novas ou atualizadas: 2')->assertExitCode(0);

        Http::assertSentCount(2);
        Http::assertNotSent(fn (Request $request): bool => $request->hasHeader('Authorization'));
        $this->assertSame(['v1.0.0', 'v1.1.0', 'v1.2.3'], SystemRelease::query()->orderBy('version')->pluck('version')->all());
        $this->assertModelExists($legacy);
        $this->actingAs(User::factory()->create())->getJson(route('releases.index'))->assertOk()
            ->assertJsonPath('total', 3)->assertJsonPath('data.0.version', 'v1.2.3')->assertJsonPath('data.2.id', $legacy->id);
        $this->get(route('dashboard'))->assertOk()->assertSee('data-release-notice="'.$legacy->id.'"', false);
    }

    public function test_catalogue_limited_to_the_deployed_tag_ignores_later_releases(): void
    {
        Http::fake([
            self::CATALOGUE_URL.'?per_page=100&page=1' => Http::response([
                $this->payload(['tag_name' => 'v1.10.0', 'html_url' => 'https://github.com/rayhenrique/avaliasaude/releases/tag/v1.10.0']),
                $this->payload(['tag_name' => 'v1.3.0', 'html_url' => 'https://github.com/rayhenrique/avaliasaude/releases/tag/v1.3.0']),
                $this->payload(),
                $this->payload(['tag_name' => 'v1.2.10', 'html_url' => 'https://github.com/rayhenrique/avaliasaude/releases/tag/v1.2.10']),
            ]),
        ]);

        $this->artisan('releases:sync', ['--up-to' => 'v1.2.10'])->expectsOutputToContain('Novas ou atualizadas: 2')->assertExitCode(0);

        $this->assertEqualsCanonicalizing(['v1.2.3', 'v1.2.10'], SystemRelease::query()->pluck('version')->all());
    }

    public function test_invalid_up_to_option_is_rejected_before_any_request(): void
    {
        Http::fake();

        $this->artisan('releases:sync', ['--up-to' => '1.2.0'])->expectsOutputToContain('--up-to inválida')->assertExitCode(1);
        $this->artisan('releases:sync', ['version' => 'v1.2.3', '--up-to' => 'v1.2.3'])->expectsOutputToContain('--up-to inválida')->assertExitCode(1);

        Http::assertNothingSent();
        $this->assertDatabaseEmpty('system_releases');
    }

    public function test_rate_limit_on_a_later_page_preserves_the_entire_previous_history(): void
    {
        $existing = SystemRelease::factory()->create(['version' => 'v1.2.3', 'title' => 'Título anterior']);
        Http::fake([
            self::CATALOGUE_URL.'?per_page=100&page=1' => Http::response([$this->payload()], 200, [
                'Link' => '<'.self::CATALOGUE_URL.'?page=2>; rel="next"',
            ]),
            self::CATALOGUE_URL.'?per_page=100&page=2' => Http::response(['message' => 'Rate limit'], 429),
        ]);

        $this->artisan('releases:sync')->expectsOutputToContain('limite de requisições')->assertExitCode(1);

        Http::assertSentCount(2);
        $this->assertDatabaseCount('system_releases', 1);
        $this->assertSame('Título anterior', $existing->refresh()->title);
    }

    public function test_original_notes_and_full_title_are_preserved_for_history_details(): void
    {
        $title = str_repeat('Título ', 35);
        $notes = "### Alterações relevantes\n\n* Ajusta o fluxo existente\n\n### Documentação\n\n".str_repeat('á', 40_000);
        Http::fake([self::RELEASE_URL => Http::response($this->payload(['name' => $title, 'body' => $notes]))]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])->assertExitCode(0);

        $release = SystemRelease::query()->sole();
        $this->assertSame(trim($title), $release->title);
        $this->assertSame($notes, $release->source_notes);
        $this->assertEquals([['type' => 'relevant', 'text' => 'Ajusta o fluxo existente']], $release->changes);
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return [
            'tag_name' => 'v1.2.3',
            'name' => 'Atualização de usuários',
            'body' => implode("\n\n", [
                '## [1.2.3](https://github.com/rayhenrique/avaliasaude/compare/v1.2.2...v1.2.3) (2026-12-02)',
                '### Novidades',
                '* **users:** adiciona gestão de usuários ([abc1234](https://github.com/rayhenrique/avaliasaude/commit/abc1234))',
                '### Correções',
                '* corrige exibição do modal ([def5678](https://github.com/rayhenrique/avaliasaude/commit/def5678))',
                '### Melhorias',
                '* melhora desempenho da listagem ([aaa1111](https://github.com/rayhenrique/avaliasaude/commit/aaa1111))',
                '### Documentação',
                '* atualiza manual ([bbb2222](https://github.com/rayhenrique/avaliasaude/commit/bbb2222))',
                '### Manutenção',
                '* configura pipeline ([ccc3333](https://github.com/rayhenrique/avaliasaude/commit/ccc3333))',
            ]),
            'html_url' => 'https://github.com/rayhenrique/avaliasaude/releases/tag/v1.2.3',
            'published_at' => '2026-12-02T16:40:08Z',
            'draft' => false,
            'prerelease' => false,
            ...$overrides,
        ];
    }
}
