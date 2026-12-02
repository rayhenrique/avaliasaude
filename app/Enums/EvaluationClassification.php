<?php

declare(strict_types=1);

namespace App\Enums;

enum EvaluationClassification: string
{
    case Critical = 'critical';
    case Warning = 'warning';
    case Good = 'good';
    case Highlight = 'highlight';
}
