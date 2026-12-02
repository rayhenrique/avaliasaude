<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\EvaluationClassification;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class EvaluationClassificationTest extends TestCase
{
    public function test_has_the_documented_number_of_cases(): void
    {
        $this->assertCount(4, EvaluationClassification::cases());
    }

    #[DataProvider('documentedCases')]
    public function test_case_has_the_documented_value_and_can_be_resolved(EvaluationClassification $case, string $value): void
    {
        $this->assertSame($value, $case->value);
        $this->assertSame($case, EvaluationClassification::from($value));
        $this->assertSame($case, EvaluationClassification::tryFrom($value));
    }

    public function test_from_throws_for_an_invalid_value(): void
    {
        $this->expectException(ValueError::class);

        EvaluationClassification::from('invalid');
    }

    public function test_try_from_returns_null_for_an_invalid_value(): void
    {
        $this->assertNull(EvaluationClassification::tryFrom('invalid'));
    }

    /** @return array<string, array{EvaluationClassification, string}> */
    public static function documentedCases(): array
    {
        return [
            'critical' => [EvaluationClassification::Critical, 'critical'],
            'warning' => [EvaluationClassification::Warning, 'warning'],
            'good' => [EvaluationClassification::Good, 'good'],
            'highlight' => [EvaluationClassification::Highlight, 'highlight'],
        ];
    }
}
