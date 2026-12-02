<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\ApprovalStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class ApprovalStatusTest extends TestCase
{
    public function test_has_the_documented_number_of_cases(): void
    {
        $this->assertCount(3, ApprovalStatus::cases());
    }

    #[DataProvider('documentedCases')]
    public function test_case_has_the_documented_value_and_can_be_resolved(ApprovalStatus $case, string $value): void
    {
        $this->assertSame($value, $case->value);
        $this->assertSame($case, ApprovalStatus::from($value));
        $this->assertSame($case, ApprovalStatus::tryFrom($value));
    }

    public function test_from_throws_for_an_invalid_value(): void
    {
        $this->expectException(ValueError::class);

        ApprovalStatus::from('invalid');
    }

    public function test_try_from_returns_null_for_an_invalid_value(): void
    {
        $this->assertNull(ApprovalStatus::tryFrom('invalid'));
    }

    /** @return array<string, array{ApprovalStatus, string}> */
    public static function documentedCases(): array
    {
        return [
            'pending' => [ApprovalStatus::Pending, 'pending'],
            'approved' => [ApprovalStatus::Approved, 'approved'],
            'rejected' => [ApprovalStatus::Rejected, 'rejected'],
        ];
    }
}
