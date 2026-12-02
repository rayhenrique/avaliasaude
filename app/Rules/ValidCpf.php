<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidCpf implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (self::validatedDigits($value) === null) {
            $fail('O campo :attribute deve conter um CPF válido.');
        }
    }

    public static function validatedDigits(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value, " \t\n\r\v\f");
        if (preg_match('/\A(?:[0-9]{11}|[0-9]{3}\.[0-9]{3}\.[0-9]{3}-[0-9]{2})\z/', $value) !== 1) {
            return null;
        }

        $digits = str_replace(['.', '-'], '', $value);
        if ($digits === str_repeat($digits[0], 11)) {
            return null;
        }

        if ((int) $digits[9] !== self::checkDigit($digits, 9) || (int) $digits[10] !== self::checkDigit($digits, 10)) {
            return null;
        }

        return $digits;
    }

    private static function checkDigit(string $digits, int $length): int
    {
        $sum = 0;
        for ($index = 0; $index < $length; $index++) {
            $sum += (int) $digits[$index] * ($length + 1 - $index);
        }

        $remainder = $sum % 11;

        return $remainder < 2 ? 0 : 11 - $remainder;
    }
}
