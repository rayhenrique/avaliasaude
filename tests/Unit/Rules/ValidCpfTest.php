<?php

declare(strict_types=1);

namespace Tests\Unit\Rules;

use App\Rules\ValidCpf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ValidCpfTest extends TestCase
{
    #[DataProvider('cpfCases')]
    public function test_rule_accepts_only_valid_cpf_and_returns_the_normalized_digits(mixed $value, ?string $expected): void
    {
        $errors = [];
        $rule = new ValidCpf;
        $rule->validate('cpf', $value, static function (string $message) use (&$errors): void {
            $errors[] = $message;
        });

        $this->assertSame($expected, ValidCpf::validatedDigits($value));
        $this->assertCount($expected === null ? 1 : 0, $errors);
    }

    /** @return array<string, array{mixed, ?string}> */
    public static function cpfCases(): array
    {
        return [
            'unformatted' => ['52998224725', '52998224725'],
            'formatted' => ['529.982.247-25', '52998224725'],
            'leading zero' => ['012.345.678-90', '01234567890'],
            'outside whitespace' => [' 111.444.777-35 ', '11144477735'],
            'first check digit wrong' => ['52998224735', null],
            'second check digit wrong' => ['52998224724', null],
            'all zeros' => ['000.000.000-00', null],
            'repeated non-zero digit' => ['11111111111', null],
            'too short' => ['5299822472', null],
            'too long' => ['529982247255', null],
            'invalid punctuation' => ['529-982-247.25', null],
            'with letters' => ['a529.982.247-25', null],
            'internal whitespace' => ['529 98224725', null],
            'trailing null byte' => ["52998224725\0", null],
            'number instead of text' => [52998224725, null],
            'array instead of text' => [['52998224725'], null],
            'null' => [null, null],
        ];
    }
}
