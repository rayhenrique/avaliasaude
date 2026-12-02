<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\SystemRelease;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ReleaseSyncService
{
    private const string API_URL = 'https://api.github.com/repos/rayhenrique/avaliasaude/releases';

    private const string RELEASE_URL = 'https://github.com/rayhenrique/avaliasaude/releases/tag/';

    public function __construct(private readonly ReleaseNotesFormatter $formatter) {}

    public static function isStableTag(string $tag): bool
    {
        return strlen($tag) <= 30 && preg_match('/\Av(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)\z/', $tag) === 1;
    }

    /**
     * Sincroniza uma tag exata ou o catálogo de releases estáveis, opcionalmente limitado à versão implantada.
     *
     * @return array{total: int, changed: int}
     */
    public function sync(?string $version = null, ?string $upTo = null): array
    {
        $releases = $version === null ? $this->catalogue($upTo) : $this->exactRelease($version);
        ksort($releases);

        return DB::transaction(function () use ($releases): array {
            $changed = 0;

            foreach ($releases as $tag => $attributes) {
                $release = SystemRelease::query()->lockForUpdate()->firstOrNew(['version' => $tag]);

                // O MySQL reordena as chaves de colunas JSON; a comparação ignora a ordem para manter a idempotência.
                if ($release->exists && $release->changes == $attributes['changes']) {
                    unset($attributes['changes']);
                }

                $release->fill($attributes)->save();
                $changed += (int) ($release->wasRecentlyCreated || $release->wasChanged());
            }

            return ['total' => count($releases), 'changed' => $changed];
        }, 3);
    }

    /** @return array<string, array<string, mixed>> */
    private function catalogue(?string $upTo): array
    {
        $releases = [];
        $page = 1;

        do {
            $response = $this->fetch(self::API_URL, ['per_page' => 100, 'page' => $page]);
            $payload = $response->json();
            if (! is_array($payload) || ! array_is_list($payload)) {
                throw new RuntimeException('A API do GitHub não retornou uma lista de releases em JSON válido.');
            }

            foreach ($payload as $release) {
                if (! is_array($release)) {
                    throw new RuntimeException('A API do GitHub retornou um item de release inválido.');
                }

                $tag = $this->string($release, 'tag_name');
                if (self::isStableTag($tag) && ($release['draft'] ?? false) === false && ($release['prerelease'] ?? false) === false
                    && ($upTo === null || version_compare(substr($tag, 1), substr($upTo, 1), '<='))) {
                    $releases[$tag] = $this->attributes($release, $tag);
                }
            }

            $page++;
        } while (preg_match('/;\s*rel="next"/i', $response->header('Link')) === 1);

        return $releases;
    }

    /** @return array<string, array<string, mixed>> */
    private function exactRelease(string $version): array
    {
        $payload = $this->fetch(self::API_URL.'/tags/'.rawurlencode($version))->json();
        if (! is_array($payload) || array_is_list($payload)) {
            throw new RuntimeException('A resposta da API do GitHub não contém um objeto JSON válido.');
        }
        if (($payload['tag_name'] ?? null) !== $version) {
            throw new RuntimeException('A tag retornada pelo GitHub não corresponde à versão solicitada.');
        }
        if (($payload['draft'] ?? false) !== false) {
            throw new RuntimeException('A release está marcada como rascunho no GitHub.');
        }
        if (($payload['prerelease'] ?? false) !== false) {
            throw new RuntimeException('A release está marcada como pré-lançamento no GitHub.');
        }

        return [$version => $this->attributes($payload, $version)];
    }

    /** @param array<string, int> $query */
    private function fetch(string $url, array $query = []): Response
    {
        try {
            $response = Http::accept('application/vnd.github+json')
                ->withHeaders([
                    'User-Agent' => 'AvaliaSaude',
                    'X-GitHub-Api-Version' => '2022-11-28',
                ])
                ->connectTimeout(5)
                ->timeout(10)
                ->get($url, $query);
        } catch (ConnectionException) {
            throw new RuntimeException('A API do GitHub não respondeu dentro do tempo esperado.');
        }

        if ($response->status() === 404) {
            throw new RuntimeException('A release ou o repositório não foi encontrado na API do GitHub.');
        }
        if ($response->status() === 429 || ($response->status() === 403
            && ($response->header('X-RateLimit-Remaining') === '0' || $response->header('Retry-After') !== ''))) {
            throw new RuntimeException('A API do GitHub atingiu o limite de requisições. Aguarde antes de tentar novamente.');
        }
        if (! $response->successful()) {
            throw new RuntimeException('A API do GitHub retornou o status HTTP '.$response->status().'.');
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function attributes(array $payload, string $tag): array
    {
        $body = is_string($payload['body'] ?? null) ? $payload['body'] : null;
        $url = $this->string($payload, 'html_url');
        $publishedAt = $this->string($payload, 'published_at');
        try {
            if (preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/', $publishedAt) !== 1) {
                throw new RuntimeException;
            }
            $date = Carbon::parse($publishedAt);
            if ($date->format('Y-m-d\TH:i:s\Z') !== $publishedAt) {
                throw new RuntimeException;
            }
        } catch (Throwable) {
            throw new RuntimeException('A release possui uma data de publicação ausente ou inválida.');
        }

        return [
            ...$this->formatter->format($tag, $body, $this->string($payload, 'name')),
            'source_notes' => $body,
            'is_published' => true,
            'published_at' => $date->setTimezone((string) config('app.timezone')),
            'github_tag_url' => str_starts_with($url, 'https://github.com/rayhenrique/avaliasaude/releases/') && strlen($url) <= 255
                ? $url
                : self::RELEASE_URL.rawurlencode($tag),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function string(array $payload, string $key): string
    {
        return is_string($payload[$key] ?? null) ? trim($payload[$key]) : '';
    }
}
