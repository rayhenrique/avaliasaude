<?php

declare(strict_types=1);

namespace App\Enums;

enum HelpArticleTargetRole: string
{
    case All = 'all';
    case Coordenador = 'coordenador';
    case Rh = 'rh';
    case Gestao = 'gestao';
}
