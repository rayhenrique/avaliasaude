<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Enums\EvaluationClassification;
use App\Services\EvaluationScoringService;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EvaluationScoringServiceTest extends TestCase
{
    public function test_calculates_and_rounds_simple_average_to_two_decimal_places(): void
    {
        $service = new EvaluationScoringService;

        $this->assertSame('6.67', $service->average([10, 10, 0]));
        $this->assertSame('0.00', $service->average([0, 0]));
        $this->assertSame('10.00', $service->average([10]));
        $this->assertSame('5.99', $service->average([...array_fill(0, 99, 6), 5]));
    }

    #[DataProvider('boundaries')]
    public function test_classification_boundaries(float $average, EvaluationClassification $expected): void
    {
        $this->assertSame($expected, (new EvaluationScoringService)->classify($average));
    }

    public static function boundaries(): array
    {
        return [
            [0.00, EvaluationClassification::Critical],
            [5.99, EvaluationClassification::Critical],
            [6.00, EvaluationClassification::Warning],
            [7.99, EvaluationClassification::Warning],
            [8.00, EvaluationClassification::Good],
            [9.00, EvaluationClassification::Good],
            [9.01, EvaluationClassification::Highlight],
            [10.00, EvaluationClassification::Highlight],
        ];
    }

    #[DataProvider('invalidScores')]
    public function test_invalid_scores_are_rejected(array $scores): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new EvaluationScoringService)->average($scores);
    }

    public static function invalidScores(): array
    {
        return [[[]], [[-1]], [[11]], [[2.5]], [['5']], [[true]]];
    }
}
