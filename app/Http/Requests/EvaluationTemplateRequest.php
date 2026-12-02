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

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $duplicate = $this->routeIs('templates.duplicate');
        $presence = $this->routeIs('templates.update') ? ['sometimes'] : [];
        $destination = [
            'job_title_id' => [...$presence, 'required', 'integer', Rule::exists(JobTitle::class, 'id')->whereNull('deleted_at')],
            'department_id' => ['sometimes', 'nullable', 'integer', Rule::exists(Department::class, 'id')->whereNull('deleted_at')],
        ];

        return $duplicate ? $destination : [
            ...$destination,
            'title' => [...$presence, 'required', 'string', 'max:160'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
