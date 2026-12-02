<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\EvaluationClassification;
use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Evaluation::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'evaluation_cycle_id' => ['sometimes', 'integer', 'min:1'],
            'employee_id' => ['sometimes', 'integer', 'min:1'],
            'department_id' => ['sometimes', 'integer', 'min:1'],
            'job_title_id' => ['sometimes', 'integer', 'min:1'],
            'classification' => ['sometimes', Rule::enum(EvaluationClassification::class)],
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ];
    }
}
