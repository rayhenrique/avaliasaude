<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ReleaseSyncService;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncRelease extends Command
{
    protected $signature = 'releases:sync
        {version? : Tag exata para sincronizar apenas uma versão}
        {--up-to= : Ignora releases posteriores à tag implantada, por exemplo v1.2.0}';

    protected $description = 'Sincroniza as releases estáveis publicadas no GitHub';

    public function handle(ReleaseSyncService $service): int
    {
        $version = $this->argument('version');
        $version = $version === null ? null : trim((string) $version);

        if ($version !== null && ! ReleaseSyncService::isStableTag($version)) {
            $this->error('Versão inválida. Informe a tag exata no formato vX.Y.Z, por exemplo v1.0.1.');

            return self::FAILURE;
        }

        $upTo = $this->option('up-to');
        $upTo = $upTo === null ? null : trim((string) $upTo);

        if ($upTo !== null && ($version !== null || ! ReleaseSyncService::isStableTag($upTo))) {
            $this->error('Opção --up-to inválida. Informe somente a tag implantada no formato vX.Y.Z, sem uma versão exata.');

            return self::FAILURE;
        }

        try {
            $result = $service->sync($version, $upTo);
        } catch (QueryException) {
            return $this->failed($version, 'Não foi possível gravar as releases no banco. Confira as migrations e a conexão.');
        } catch (RuntimeException $exception) {
            return $this->failed($version, $exception->getMessage());
        }

        Log::info('Sincronização de releases concluída.', ['version' => $version, 'up_to' => $upTo, ...$result]);
        $this->info(sprintf(
            'Sincronização concluída. Publicadas consultadas: %d. Novas ou atualizadas: %d.',
            $result['total'],
            $result['changed'],
        ));

        return self::SUCCESS;
    }

    private function failed(?string $version, string $reason): int
    {
        Log::warning('Falha ao sincronizar releases do GitHub.', ['version' => $version, 'reason' => $reason]);
        $this->error($reason);

        return self::FAILURE;
    }
}
