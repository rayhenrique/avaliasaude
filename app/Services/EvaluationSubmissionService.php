<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\TemplateQuestion;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EvaluationSubmissionService
{
    public function __construct(
        private readonly TemplateResolverService $templates,
        private readonly EvaluationScoringService $scoring,
    ) {}

    /** @param array<int|string, mixed> $scores */
    public function submit(User $evaluator, EvaluationCycle $cycle, Employee $employee, array $scores, ?string $notes): Evaluation
    {
        try {
            return DB::transaction(function () use ($evaluator, $cycle, $employee, $scores, $notes): Evaluation {
                $cycle = EvaluationCycle::query()->sharedLock()->findOrFail($cycle->getKey());
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->getKey());

                Gate::forUser($evaluator)->authorize('create', [Evaluation::class, $employee, $cycle]);

                if (Evaluation::query()->whereBelongsTo($cycle)->whereBelongsTo($employee)->exists()) {
                    throw $this->duplicateEvaluation();
                }

                $template = $this->templates->resolve($employee, lock: true);

                if ($template === null) {
                    throw ValidationException::withMessages(['template' => TemplateResolverService::UNAVAILABLE]);
                }

                $questions = $template->questions()->where('is_active', true)->orderBy('sort_order')->orderBy('id')->sharedLock()->get();

                if ($questions->isEmpty() || count($scores) !== $questions->count()) {
                    throw ValidationException::withMessages(['answers' => 'Responda a todas as perguntas ativas do questionário.']);
                }

                $answers = $questions->map(function (TemplateQuestion $question) use ($scores): array {
                    $score = $scores[$question->getKey()] ?? null;
                    if ((! is_int($score) && (! is_string($score) || preg_match('/\A(?:[0-9]|10)\z/', $score) !== 1))
                        || (int) $score < 0 || (int) $score > 10) {
                        throw ValidationException::withMessages(['answers' => 'Use uma nota inteira de 0 a 10 para cada pergunta ativa.']);
                    }

                    return [
                        'template_question_id' => $question->getKey(),
                        'question_text_snapshot' => $question->question_text,
                        'score' => (int) $score,
                    ];
                })->all();

                $average = $this->scoring->average(array_column($answers, 'score'));
                $evaluation = Evaluation::query()->create([
                    'evaluation_cycle_id' => $cycle->getKey(),
                    'employee_id' => $employee->getKey(),
                    'evaluator_id' => $evaluator->getKey(),
                    'department_id' => $employee->department_id,
                    'job_title_id' => $employee->job_title_id,
                    'evaluation_template_id' => $template->getKey(),
                    'average_score' => $average,
                    'classification' => $this->scoring->classify((float) $average),
                    'notes' => $notes,
                    'submitted_at' => now(),
                ]);
                $evaluation->answers()->createMany($answers);

                return $evaluation->load('answers');
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // This key also enforces the business rule for writers outside this service.
            if (! str_contains($exception->getMessage(), 'uq_cycle_employee')) {
                throw $exception;
            }

            throw $this->duplicateEvaluation();
        }
    }

    private function duplicateEvaluation(): ValidationException
    {
        return ValidationException::withMessages(['evaluation' => 'Este funcionário já foi avaliado neste ciclo.']);
    }
}
