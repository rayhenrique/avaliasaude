<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\EvaluationTemplate;
use App\Models\TemplateQuestion;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TemplateQuestion> */
class TemplateQuestionFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'evaluation_template_id' => EvaluationTemplate::factory(),
            'question_text' => fake()->sentence(),
            'sort_order' => 1,
            'is_active' => true,
        ];
    }
}
