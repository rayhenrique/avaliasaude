<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Guidelines excluídas
    |--------------------------------------------------------------------------
    |
    | O guia de deploy para Laravel Cloud não se aplica ao ambiente WAMP local
    | deste projeto. Os demais guias (Laravel, PHP, PHPUnit e Pint) permanecem.
    |
    */

    'guidelines' => [
        'exclude' => [
            'deployments',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Skills excluídas
    |--------------------------------------------------------------------------
    |
    | Mantemos apenas as skills diretamente relacionadas à stack do projeto:
    | Laravel, testes com PHPUnit e Tailwind CSS 4.
    |
    */

    'skills' => [
        'exclude' => [
            'infer-conventions',
        ],
    ],

];
