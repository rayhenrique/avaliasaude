<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemRelease;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class ReleaseSyncService
{
    private const string REPOSITORY = 'rayhenrique/avaliasaude';

    public function __construct(private readonly ReleaseNotesFormatter $formatter) {}

    public function sync(string $version): SystemRelease
    {
        $payload = $this->fetch($version);
        $this->ensurePublishable($payload, $version);
        $publishedAt = $this->publishedAt($payload);

        try {
            return DB::transaction(function () use ($payload, $publishedAt, $version): SystemRelease {
                $existing = SystemRelease::query()->where('version', $version)->lockForUpdate()->first();

                if ($existing !== null) {
                    if (! $existing->is_published) {
                        $existing->fill([
                            'is_published' => true,
                            'published_at' => $existing->published_at ?? $publishedAt,
                            'github_tag_url' => $existing->github_tag_url ?? $this->tagUrl($payload),
                        ])->save();
                    }

                    return $existing;
                }

                $notes = $this->formatter->format($version, $this->string($payload, 'body'), $this->string($payload, 'name'));

                $release = new SystemRelease([
                    'version' => $version,
                    'title' => $notes['title'],
                    'summary' => $notes['summary'],
                    'changes' => $notes['changes'],
                    'github_tag_url' => $this->tagUrl($payload),
                    'is_published' => true,
                    'published_at' => $publishedAt,
                ]);
                $release->created_by = null;
                $release->save();

                return $release->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return SystemRelease::query()->where('version', $version)->firstOrFail();
        }
    }

    /** @return array<string, mixed> */
    private function fetch(string $version): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders([
                    'User-Agent' => 'AvaliaSaude',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ])
                ->connectTimeout(5)
                ->timeout(10)
                ->get('https://api.github.com/repos/'.self::REPOSITORY.'/releases/tags/'.rawurlencode($version));
        } catch (ConnectionException $exception) {
            throw new RuntimeException('A API do GitHub não respondeu dentro do tempo esperado.', 0, $exception);
        }

        if ($response->status() === 404) {
            throw new RuntimeException('A release não foi encontrada no GitHub para a tag informada.');
        }

        if (! $response->successful()) {
            throw new RuntimeException('A API do GitHub retornou o status HTTP '.$response->status().'.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('A resposta da API do GitHub não contém um JSON válido.');
        }

        return $payload;
    }

    /** @param array<string, mixed> $payload */
    private function ensurePublishable(array $payload, string $version): void
    {
        if (($payload['tag_name'] ?? null) !== $version) {
            throw new RuntimeException('A tag retornada pelo GitHub não corresponde à versão implantada.');
        }

        if (($payload['draft'] ?? false) === true) {
            throw new RuntimeException('A release está marcada como rascunho no GitHub.');
        }

        if (($payload['prerelease'] ?? false) === true) {
            throw new RuntimeException('A release está marcada como pré-lançamento no GitHub.');
        }
    }

    /** @param array<string, mixed> $payload */
    private function publishedAt(array $payload): Carbon
    {
        $value = $this->string($payload, 'published_at');

        if ($value === '') {
            throw new RuntimeException('A release não possui data de publicação.');
        }

        try {
            return Carbon::parse($value)->setTimezone((string) config('app.timezone'));
        } catch (Throwable) {
            throw new RuntimeException('A data de publicação retornada pelo GitHub é inválida.');
        }
    }

    /** @param array<string, mixed> $payload */
    private function tagUrl(array $payload): ?string
    {
        $url = $this->string($payload, 'html_url');

        return $url !== '' && Str::startsWith($url, ['https://', 'http://']) && Str::length($url) <= 255
            ? $url
            : null;
    }

    /** @param array<string, mixed> $payload */
    private function string(array $payload, string $key): string
    {
        $value = $payload[$key] ?? null;

        return is_string($value) ? trim($value) : '';
    }
}
