<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\ReleaseSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class SyncRelease extends Command
{
    protected $signature = 'releases:sync {version : Tag exata implantada, por exemplo v1.0.1}';

    protected $description = 'Sincroniza com o GitHub a release da versão efetivamente implantada';

    public function handle(ReleaseSyncService $service): int
    {
        $version = trim((string) $this->argument('version'));

        if (preg_match('/^v(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)$/', $version) !== 1) {
            $this->error('Versão inválida. Informe a tag exata no formato vX.Y.Z, por exemplo v1.0.1.');

            return self::FAILURE;
        }

        try {
            $release = $service->sync($version);
        } catch (RuntimeException $exception) {
            Log::warning('Falha ao sincronizar release do GitHub.', [
                'version' => $version,
                'reason' => $exception->getMessage(),
            ]);
            $this->error('Não foi possível sincronizar a release '.$version.': '.$exception->getMessage());

            return self::FAILURE;
        }

        if ($release->wasRecentlyCreated || $release->wasChanged()) {
            Log::info('Release sincronizada a partir do GitHub.', ['version' => $version]);
            $this->info('Release '.$version.' sincronizada com sucesso.');

            return self::SUCCESS;
        }

        $this->info('Release '.$version.' já estava sincronizada; nenhum dado foi alterado.');

        return self::SUCCESS;
    }
}
