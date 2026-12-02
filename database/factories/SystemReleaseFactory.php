<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\SystemRelease;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SystemRelease> */
class SystemReleaseFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'version' => 'v1.0.'.fake()->unique()->numberBetween(1, 999999999),
            'title' => fake()->sentence(4),
            'summary' => fake()->paragraph(),
            'changes' => [
                ['type' => 'improved', 'text' => 'Melhorias na apresentação das informações.'],
            ],
            'is_published' => false,
        ];
    }
}
