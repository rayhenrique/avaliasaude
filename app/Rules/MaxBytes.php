<?php

declare(strict_types=1);

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MaxBytes implements ValidationRule
{
    public function __construct(private readonly int $limit) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && strlen($value) > $this->limit) {
            $fail("O campo :attribute deve ter no máximo {$this->limit} bytes.");
        }
    }
}
