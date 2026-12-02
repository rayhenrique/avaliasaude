<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\EvaluationClassification;
use InvalidArgumentException;

class EvaluationScoringService
{
    /** @param list<int> $scores */
    public function average(array $scores): string
    {
        if ($scores === []) {
            throw new InvalidArgumentException('Informe pelo menos uma nota.');
        }

        foreach ($scores as $score) {
            if (! is_int($score) || $score < 0 || $score > 10) {
                throw new InvalidArgumentException('As notas devem ser números inteiros de 0 a 10.');
            }
        }

        return number_format(array_sum($scores) / count($scores), 2, '.', '');
    }

    public function classify(float $average): EvaluationClassification
    {
        if (! is_finite($average) || $average < 0 || $average > 10) {
            throw new InvalidArgumentException('A média deve estar entre 0 e 10.');
        }

        return match (true) {
            $average < 6 => EvaluationClassification::Critical,
            $average < 8 => EvaluationClassification::Warning,
            $average <= 9 => EvaluationClassification::Good,
            default => EvaluationClassification::Highlight,
        };
    }
}
