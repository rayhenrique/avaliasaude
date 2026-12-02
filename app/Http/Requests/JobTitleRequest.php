<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\JobTitle;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobTitleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $jobTitle = $this->route('job_title');

        return $jobTitle === null
            ? $this->user()->can('create', JobTitle::class)
            : $this->user()->can('update', $jobTitle);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $jobTitle = $this->route('job_title');
        $presence = $jobTitle === null ? [] : ['sometimes'];

        return [
            'name' => [...$presence, 'required', 'string', 'max:120', Rule::unique(JobTitle::class)->ignore($jobTitle)],
            'description' => ['sometimes', 'nullable', 'string', new MaxBytes(65_535)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
