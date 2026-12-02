<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<EvaluationTemplate> */
class EvaluationTemplateFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(4),
            'job_title_id' => JobTitle::factory(),
            'department_id' => null,
            'is_active' => true,
        ];
    }

    public function standard(): static
    {
        return $this->state(['job_title_id' => null, 'department_id' => null]);
    }
}
