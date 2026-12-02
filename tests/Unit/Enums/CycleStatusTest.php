<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\CycleStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class CycleStatusTest extends TestCase
{
    public function test_has_the_documented_number_of_cases(): void
    {
        $this->assertCount(3, CycleStatus::cases());
    }

    #[DataProvider('documentedCases')]
    public function test_case_has_the_documented_value_and_can_be_resolved(CycleStatus $case, string $value): void
    {
        $this->assertSame($value, $case->value);
        $this->assertSame($case, CycleStatus::from($value));
        $this->assertSame($case, CycleStatus::tryFrom($value));
    }

    public function test_from_throws_for_an_invalid_value(): void
    {
        $this->expectException(ValueError::class);

        CycleStatus::from('invalid');
    }

    public function test_try_from_returns_null_for_an_invalid_value(): void
    {
        $this->assertNull(CycleStatus::tryFrom('invalid'));
    }

    /** @return array<string, array{CycleStatus, string}> */
    public static function documentedCases(): array
    {
        return [
            'draft' => [CycleStatus::Draft, 'draft'],
            'open' => [CycleStatus::Open, 'open'],
            'closed' => [CycleStatus::Closed, 'closed'],
        ];
    }
}
