<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Department;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TemplateManagementService
{
    /** @param array{title?: string, job_title_id?: int|string, department_id?: int|string|null, is_active?: bool|int|string} $data */
    public function save(User $author, array $data, ?EvaluationTemplate $template = null): EvaluationTemplate
    {
        return DB::transaction(function () use ($author, $data, $template): EvaluationTemplate {
            $target = $template === null
                ? new EvaluationTemplate
                : EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());

            $target->fill($data);
            $this->lockDestination($target);

            if ($target->is_active ?? true) {
                $this->ensureAvailable($target);
            }

            if (! $target->exists) {
                $target->created_by = $author->getKey();
            }

            $target->save();

            return $target->refresh();
        }, 3);
    }

    private function lockDestination(EvaluationTemplate $template): void
    {
        // The job row serializes active-template writes for all departments, including the general template.
        $newDestination = ! $template->exists || $template->isDirty(['job_title_id', 'department_id'])
            || ($template->isDirty('is_active') && $template->is_active);
        $job = JobTitle::withTrashed()->lockForUpdate()->find($template->job_title_id);

        if ($job === null || ($newDestination && $job->trashed())) {
            throw ValidationException::withMessages(['job_title_id' => 'Selecione um cargo válido.']);
        }

        if ($template->department_id !== null && $newDestination && Department::query()
            ->whereKey($template->department_id)->sharedLock()->first() === null) {
            throw ValidationException::withMessages(['department_id' => 'Selecione um setor válido.']);
        }
    }

    private function ensureAvailable(EvaluationTemplate $template): void
    {
        $conflicting = EvaluationTemplate::query()
            ->where('job_title_id', $template->job_title_id)
            ->where('department_id', $template->department_id)
            ->where('is_active', true)
            ->when($template->exists, fn ($query) => $query->whereKeyNot($template->getKey()))
            ->lockForUpdate()
            ->first(['id']);

        if ($conflicting !== null) {
            throw ValidationException::withMessages([
                'job_title_id' => 'Já existe um questionário ativo para este cargo e setor.',
            ]);
        }
    }
}
