<?php

declare(strict_types=1);

namespace App\Enums;

enum QuestionnaireType: string
{
    case Standard = 'standard';
    case Complementary = 'complementary';
}
