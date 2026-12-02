<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\HelpArticleTargetRole;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ValueError;

class HelpArticleTargetRoleTest extends TestCase
{
    public function test_has_the_documented_number_of_cases(): void
    {
        $this->assertCount(4, HelpArticleTargetRole::cases());
    }

    #[DataProvider('documentedCases')]
    public function test_case_has_the_documented_value_and_can_be_resolved(HelpArticleTargetRole $case, string $value): void
    {
        $this->assertSame($value, $case->value);
        $this->assertSame($case, HelpArticleTargetRole::from($value));
        $this->assertSame($case, HelpArticleTargetRole::tryFrom($value));
    }

    public function test_from_throws_for_an_invalid_value(): void
    {
        $this->expectException(ValueError::class);

        HelpArticleTargetRole::from('invalid');
    }

    public function test_try_from_returns_null_for_an_invalid_value(): void
    {
        $this->assertNull(HelpArticleTargetRole::tryFrom('invalid'));
    }

    /** @return array<string, array{HelpArticleTargetRole, string}> */
    public static function documentedCases(): array
    {
        return [
            'all' => [HelpArticleTargetRole::All, 'all'],
            'coordenador' => [HelpArticleTargetRole::Coordenador, 'coordenador'],
            'rh' => [HelpArticleTargetRole::Rh, 'rh'],
            'gestao' => [HelpArticleTargetRole::Gestao, 'gestao'],
        ];
    }
}
