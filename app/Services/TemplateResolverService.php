<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Employee;
use App\Models\EvaluationTemplate;
use Illuminate\Database\Eloquent\Builder;

class TemplateResolverService
{
    public const string UNAVAILABLE = 'Nenhum questionário ativo foi encontrado para este cargo e setor. Procure o RH.';

    public function resolve(Employee $employee, bool $lock = false): ?EvaluationTemplate
    {
        $query = EvaluationTemplate::query()
            ->where('job_title_id', $employee->job_title_id)
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query
                ->where('department_id', $employee->department_id)
                ->orWhereNull('department_id'))
            ->orderByDesc('department_id')
            ->orderBy('id');

        return ($lock ? $query->sharedLock() : $query)->first();
    }
}
