<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\SystemRelease;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReleaseSyncCommandTest extends TestCase
{
    use DatabaseTransactions;

    private const string RELEASE_URL = 'https://api.github.com/repos/rayhenrique/avaliasaude/releases/tags/v1.2.3';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    public function test_published_release_is_synchronized_with_friendly_notes(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload())]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('sincronizada com sucesso')
            ->assertExitCode(0);

        $release = SystemRelease::query()->sole();

        $this->assertSame('v1.2.3', $release->version);
        $this->assertSame('Atualização de usuários', $release->title);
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

        $this->assertSame('Atualização v1.2.3', $release->title);
        $this->assertSame(
            'Esta atualização inclui ajustes internos e melhorias de manutenção, sem mudanças visíveis na interface.',
            $release->summary,
        );
        $this->assertSame([], $release->changes);
    }

    public function test_repeated_sync_does_not_duplicate_or_overwrite_administrative_data(): void
    {
        Http::fake([self::RELEASE_URL => Http::response($this->payload())]);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])->assertExitCode(0);
        $release = SystemRelease::query()->sole();
        $release->update(['title' => 'Título revisado pelo administrador']);

        $this->artisan('releases:sync', ['version' => 'v1.2.3'])
            ->expectsOutputToContain('já estava sincronizada')
            ->assertExitCode(0);

        $this->assertDatabaseCount('system_releases', 1);
        $this->assertSame('Título revisado pelo administrador', $release->fresh()->title);
    }

    public function test_existing_draft_is_published_without_overwriting_administrative_content(): void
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
            ->expectsOutputToContain('sincronizada com sucesso')
            ->assertExitCode(0);

        $draft->refresh();

        $this->assertDatabaseCount('system_releases', 1);
        $this->assertTrue($draft->is_published);
        $this->assertSame('Título administrativo', $draft->title);
        $this->assertSame('Resumo administrativo', $draft->summary);
        $this->assertEquals([['type' => 'new', 'text' => 'Texto administrativo']], $draft->changes);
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
            ->expectsOutputToContain('não foi encontrada')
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
