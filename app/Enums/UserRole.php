<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Superadmin = 'superadmin';
    case Secretario = 'secretario';
    case Subsecretario = 'subsecretario';
    case Rh = 'rh';
    case Coordenador = 'coordenador';
}
