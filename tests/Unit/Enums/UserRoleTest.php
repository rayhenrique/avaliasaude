<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\UserRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class UserRoleTest extends TestCase
{
    public function test_has_the_documented_number_of_cases(): void
    {
        $this->assertCount(5, UserRole::cases());
    }

    #[DataProvider('documentedCases')]
    public function test_case_has_the_documented_value_and_can_be_resolved(UserRole $case, string $value): void
    {
        $this->assertSame($value, $case->value);
        $this->assertSame($case, UserRole::from($value));
        $this->assertSame($case, UserRole::tryFrom($value));
    }

    public function test_from_throws_for_an_invalid_value(): void
    {
        $this->expectException(ValueError::class);

        UserRole::from('invalid');
    }

    public function test_try_from_returns_null_for_an_invalid_value(): void
    {
        $this->assertNull(UserRole::tryFrom('invalid'));
    }

    /** @return array<string, array{UserRole, string}> */
    public static function documentedCases(): array
    {
        return [
            'superadmin' => [UserRole::Superadmin, 'superadmin'],
            'secretario' => [UserRole::Secretario, 'secretario'],
            'subsecretario' => [UserRole::Subsecretario, 'subsecretario'],
            'rh' => [UserRole::Rh, 'rh'],
            'coordenador' => [UserRole::Coordenador, 'coordenador'],
        ];
    }
}
