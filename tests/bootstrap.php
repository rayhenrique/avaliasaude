<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

/**
 * Impede que a suíte de testes rode contra o banco de desenvolvimento
 * (`avaliasaude`), bancos externos ou produção.
 *
 * A verificação acontece antes do bootstrap do Laravel e antes de qualquer
 * trait de banco de dados (RefreshDatabase/DatabaseMigrations).
 */
$read = static function (string $key): ?string {
    $value = getenv($key);

    if ($value === false || $value === '') {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? null;
    }

    return is_string($value) && $value !== '' ? $value : null;
};

$expected = [
    'APP_ENV' => 'testing',
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => '127.0.0.1',
    'DB_PORT' => '3306',
    'DB_DATABASE' => 'avaliasaude_test',
    'DB_USERNAME' => 'root',
];

$actual = [];

foreach ($expected as $key => $value) {
    $actual[$key] = $read($key);
}

$problems = [];

foreach ($expected as $key => $value) {
    if ($actual[$key] !== $value) {
        $problems[] = sprintf('%s=%s (esperado: %s)', $key, var_export($actual[$key], true), $value);
    }
}

if ($read('DB_URL') !== null) {
    $problems[] = 'DB_URL deve ficar vazio no ambiente de testes';
}

if ($problems !== []) {
    throw new RuntimeException(
        'Execução bloqueada: os testes só podem rodar no banco isolado "avaliasaude_test" '
        .'via MySQL em 127.0.0.1:3306 com APP_ENV=testing e usuário root. '
        .'Configuração encontrada: '.implode(', ', $problems).'.'
    );
}
