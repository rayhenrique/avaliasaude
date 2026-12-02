<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\TemplateQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DatabaseTextValidationTest extends TestCase
{
    use DatabaseTransactions;

    #[DataProvider('textFields')]
    public function test_mysql_text_fields_reject_overflow_in_bytes_and_accept_the_column_limit(string $resource, string $field, string $table): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Superadmin]));
        [$url, $payload] = $this->textForm($resource);

        $this->postJson($url, [...$payload, $field => str_repeat('ç', 32_768)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
        $this->assertDatabaseEmpty($table);

        $text = 'a'.str_repeat('ç', 32_767);
        $id = $this->postJson($url, [...$payload, $field => $text])->assertCreated()->json('id');
        $this->assertDatabaseHas($table, ['id' => $id, $field => $text]);
    }

    public static function textFields(): array
    {
        return [
            'job description' => ['job', 'description', 'job_titles'],
            'question text' => ['question', 'question_text', 'template_questions'],
            'evaluation notes' => ['evaluation', 'notes', 'evaluations'],
            'release summary' => ['release', 'summary', 'system_releases'],
        ];
    }

    /** @return array{string, array<string, mixed>} */
    private function textForm(string $resource): array
    {
        if ($resource === 'evaluation') {
            $employee = Employee::factory()->create();
            $cycle = EvaluationCycle::factory()->create(['status' => CycleStatus::Open]);
            $template = EvaluationTemplate::factory()->for($employee->jobTitle)->create();
            $question = TemplateQuestion::factory()->for($template)->create();

            return [route('evaluations.store', [$cycle, $employee]), ['answers' => [$question->id => 6]]];
        }

        return match ($resource) {
            'job' => [route('job-titles.store'), ['name' => 'Cargo de teste']],
            'question' => [route('templates.questions.store', EvaluationTemplate::factory()->create()), ['sort_order' => 1]],
            'release' => [route('manage.releases.store'), [
                'version' => 'v1.0.0', 'title' => 'Release de teste', 'changes' => [['type' => 'new', 'text' => 'Novidade']],
            ]],
        };
    }
}
