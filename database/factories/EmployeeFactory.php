<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Rules\ValidCpf;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Employee> */
class EmployeeFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        do {
            $cpf = fake('pt_BR')->unique()->cpf(false);
        } while (ValidCpf::validatedDigits($cpf) === null);

        return [
            'cpf' => $cpf,
            'name' => fake()->name(),
            'department_id' => Department::factory(),
            'job_title_id' => JobTitle::factory(),
            'is_active' => true,
        ];
    }
}
