<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CycleStatus;
use App\Models\EvaluationCycle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EvaluationCycle> */
class EvaluationCycleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'starts_at' => today()->subDays(7),
            'ends_at' => today()->addDays(7),
            'status' => CycleStatus::Draft,
        ];
    }
}
