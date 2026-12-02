<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\JobTitle;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JobTitle> */
class JobTitleFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Cargo de teste ####-????'),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }
}
