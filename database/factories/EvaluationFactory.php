<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\CycleStatus;
use App\Enums\EvaluationClassification;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Evaluation> */
class EvaluationFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $employee = null;
        $employeeFor = static function (array $attributes) use (&$employee): ?Employee {
            if (! isset($attributes['employee_id'])) {
                return null;
            }

            return $employee ??= Employee::withTrashed()->findOrFail($attributes['employee_id']);
        };

        return [
            'evaluation_cycle_id' => EvaluationCycle::factory()->state(['status' => CycleStatus::Open]),
            'employee_id' => Employee::factory(),
            'evaluator_id' => User::factory(),
            'department_id' => static fn (array $attributes): ?int => $employeeFor($attributes)?->department_id,
            'job_title_id' => static fn (array $attributes): ?int => $employeeFor($attributes)?->job_title_id,
            'evaluation_template_id' => static fn (array $attributes): ?EvaluationTemplateFactory => isset($attributes['job_title_id'])
                ? EvaluationTemplate::factory()->state([
                    'job_title_id' => $attributes['job_title_id'],
                    'department_id' => $attributes['department_id'],
                ])
                : null,
            'average_score' => '8.50',
            'classification' => EvaluationClassification::Good,
            'submitted_at' => now(),
        ];
    }
}
