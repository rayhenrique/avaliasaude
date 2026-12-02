<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\EvaluationTemplate;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class TemplateResolverService
{
    public const string UNAVAILABLE = 'Cadastre e ative um questionário padrão institucional com pelo menos uma pergunta ativa. Procure o Superadmin.';

    public function assertStandardReady(): void
    {
        if (! EvaluationTemplate::query()->where('is_active', true)
            ->whereNull('job_title_id')->whereNull('department_id')->whereHas('activeQuestions')->exists()) {
            throw $this->standardUnavailable();
        }
    }

    /** @return Collection<int, EvaluationTemplate> */
    public function resolve(Employee $employee, bool $lock = false): Collection
    {
        $query = EvaluationTemplate::query()->where('is_active', true)
            ->where(fn ($query) => $query->where('job_title_id', $employee->job_title_id)->orWhereNull('job_title_id'))
            ->where(fn ($query) => $query->where('department_id', $employee->department_id)->orWhereNull('department_id'))
            ->orderBy('id');
        $matches = ($lock ? $query->sharedLock() : $query)->get()
            ->keyBy(fn (EvaluationTemplate $template): string => ($template->department_id ?? 0).':'.($template->job_title_id ?? 0));

        $standard = $matches->get('0:0') ?? throw $this->standardUnavailable();
        $exact = $matches->get($employee->department_id.':'.$employee->job_title_id);
        $complementary = $exact === null
            ? array_filter([$matches->get($employee->department_id.':0'), $matches->get('0:'.$employee->job_title_id)])
            : [$exact];

        $templates = new Collection([$standard, ...$complementary]);
        $templates->load(['activeQuestions' => fn ($questions) => $lock ? $questions->sharedLock() : $questions]);
        if ($standard->activeQuestions->isEmpty()) {
            throw $this->standardUnavailable();
        }

        return $templates;
    }

    private function standardUnavailable(): ValidationException
    {
        return ValidationException::withMessages(['template' => self::UNAVAILABLE]);
    }
}
