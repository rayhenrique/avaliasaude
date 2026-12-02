<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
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
                $evaluator = User::query()->sharedLock()->findOrFail($evaluator->getKey());
                $cycle = EvaluationCycle::query()->sharedLock()->findOrFail($cycle->getKey());
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->getKey());

                Gate::forUser($evaluator)->authorize('create', [Evaluation::class, $employee, $cycle]);

                if (Evaluation::query()->whereBelongsTo($cycle)->whereBelongsTo($employee)->exists()) {
                    throw $this->duplicateEvaluation();
                }

                $templates = $this->templates->resolve($employee, lock: true);
                if (count($scores) !== $templates->sum(fn (EvaluationTemplate $template): int => $template->activeQuestions->count())) {
                    throw ValidationException::withMessages(['answers' => 'Responda a todas as perguntas do padrão e dos complementares atribuídos.']);
                }

                $parts = $templates->map(function (EvaluationTemplate $template, int $position) use ($scores): array {
                    $answers = $template->activeQuestions->map(fn (TemplateQuestion $question): array => $this->answer($question, $scores))->all();

                    return [
                        'snapshot' => [
                            'evaluation_template_id' => $template->getKey(),
                            'title_snapshot' => $template->title,
                            'type' => $template->questionnaireType(),
                            'position' => $position + 1,
                            'average_score' => $answers === [] ? null : $this->scoring->average(array_column($answers, 'score')),
                        ],
                        'answers' => $answers,
                    ];
                });

                $standard = $parts->first()['snapshot'];
                $average = $standard['average_score'];
                $evaluation = Evaluation::query()->create([
                    'evaluation_cycle_id' => $cycle->getKey(),
                    'employee_id' => $employee->getKey(),
                    'evaluator_id' => $evaluator->getKey(),
                    'department_id' => $employee->department_id,
                    'job_title_id' => $employee->job_title_id,
                    'evaluation_template_id' => $standard['evaluation_template_id'],
                    'average_score' => $average,
                    'classification' => $this->scoring->classify((float) $average),
                    'notes' => $notes,
                    'submitted_at' => now(),
                ]);
                foreach ($parts as $part) {
                    $snapshot = $evaluation->questionnaires()->create($part['snapshot']);
                    $snapshot->answers()->createMany(array_map(
                        fn (array $answer): array => [...$answer, 'evaluation_id' => $evaluation->getKey()],
                        $part['answers'],
                    ));
                }

                return $evaluation->load(['answers', 'questionnaires.answers']);
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            // This key also enforces the business rule for writers outside this service.
            if (! str_contains($exception->getMessage(), 'uq_cycle_employee')) {
                throw $exception;
            }

            throw $this->duplicateEvaluation();
        }
    }

    /** @param array<int|string, mixed> $scores
     * @return array{template_question_id: int, question_text_snapshot: string, question_order_snapshot: int, score: int}
     */
    private function answer(TemplateQuestion $question, array $scores): array
    {
        $score = $scores[$question->getKey()] ?? null;
        if ((! is_int($score) && (! is_string($score) || preg_match('/\A(?:[0-9]|10)\z/', $score) !== 1))
            || (int) $score < 0 || (int) $score > 10) {
            throw ValidationException::withMessages(['answers' => 'Use uma nota inteira de 0 a 10 para cada pergunta ativa.']);
        }

        return [
            'template_question_id' => $question->getKey(),
            'question_text_snapshot' => $question->question_text,
            'question_order_snapshot' => $question->sort_order,
            'score' => (int) $score,
        ];
    }

    private function duplicateEvaluation(): ValidationException
    {
        return ValidationException::withMessages(['evaluation' => 'Este funcionário já foi avaliado neste ciclo.']);
    }
}
