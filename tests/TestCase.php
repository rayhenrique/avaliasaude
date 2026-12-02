<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

abstract class TestCase extends BaseTestCase
{
    /**
     * Garante que nenhum trait de banco (RefreshDatabase, DatabaseMigrations)
     * rode antes da validação do banco de testes.
     */
    protected function setUpTraits(): void
    {
        $this->ensureTestDatabaseIsIsolated();

        parent::setUpTraits();
    }

    /**
     * Segunda camada de proteção, agora sobre a configuração já resolvida
     * pelo Laravel (incluindo eventuais overrides de .env.testing ou cache).
     */
    private function ensureTestDatabaseIsIsolated(): void
    {
        if ($this->app->configurationIsCached()) {
            throw new RuntimeException(
                'Execução bloqueada: a configuração está em cache e pode conter valores de desenvolvimento. '
                .'Execute `php artisan config:clear` antes dos testes.'
            );
        }

        $connectionName = (string) config('database.default');
        $connection = (array) config("database.connections.{$connectionName}", []);

        $expected = [
            'app.env' => 'testing',
            'connection.driver' => 'mysql',
            'connection.host' => '127.0.0.1',
            'connection.port' => '3306',
            'connection.database' => 'avaliasaude_test',
            'connection.username' => 'root',
            'connection.url' => '',
        ];

        $actual = [
            'app.env' => (string) config('app.env'),
            'connection.driver' => (string) ($connection['driver'] ?? ''),
            'connection.host' => (string) ($connection['host'] ?? ''),
            'connection.port' => (string) ($connection['port'] ?? ''),
            'connection.database' => (string) ($connection['database'] ?? ''),
            'connection.username' => (string) ($connection['username'] ?? ''),
            'connection.url' => (string) ($connection['url'] ?? ''),
        ];

        $problems = [];

        foreach ($expected as $key => $value) {
            if ($actual[$key] !== $value) {
                $problems[] = sprintf('%s=%s (esperado: %s)', $key, var_export($actual[$key], true), var_export($value, true));
            }
        }

        if ($problems !== []) {
            throw new RuntimeException(
                'Execução bloqueada: os testes exigem MySQL em 127.0.0.1:3306, banco "avaliasaude_test", '
                .'usuário root e APP_ENV=testing. Configuração resolvida divergente: '.implode(', ', $problems).'.'
            );
        }

        try {
            DB::connection($connectionName)->getPdo();
        } catch (Throwable $exception) {
            throw new RuntimeException(
                'Execução bloqueada: não foi possível conectar ao banco de testes "avaliasaude_test". '
                .'Verifique o MySQL em 127.0.0.1:3306 e o arquivo .env.testing. Detalhe: '.$exception->getMessage(),
                0,
                $exception
            );
        }
    }
}
