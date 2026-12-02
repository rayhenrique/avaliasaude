<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Department;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluationTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $template = $this->route('template');
        if ($this->routeIs('templates.duplicate')) {
            return $this->user()->can('duplicate', $template);
        }

        return $template === null
            ? $this->user()->can('create', EvaluationTemplate::class)
            : $this->user()->can('update', $template);
    }

    protected function prepareForValidation(): void
    {
        foreach (['job_title_id', 'department_id'] as $field) {
            $value = $this->input($field);
            if (is_string($value) && ($id = filter_var($value, FILTER_VALIDATE_INT)) !== false) {
                $this->merge([$field => $id]);
            }
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $duplicate = $this->routeIs('templates.duplicate');
        $presence = $this->routeIs('templates.update') ? ['sometimes'] : [];
        $destination = [
            'job_title_id' => ['sometimes', 'nullable', 'integer:strict', 'min:1', Rule::exists(JobTitle::class, 'id')->whereNull('deleted_at')],
            'department_id' => ['sometimes', 'nullable', 'integer:strict', 'min:1', Rule::exists(Department::class, 'id')->whereNull('deleted_at')],
        ];

        $fields = [...$destination, 'is_active' => ['sometimes', 'boolean']];

        return $duplicate ? $fields : [
            ...$fields,
            'title' => [...$presence, 'required', 'string', 'max:160'],
        ];
    }
}
