<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;

class TemplateQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('template'));
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        if ($this->routeIs('templates.questions.reorder')) {
            return [
                'question_ids' => ['required', 'array', 'list', 'max:65535'],
                'question_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
            ];
        }

        return [
            'question_text' => [...($this->route('question') === null ? [] : ['sometimes']), 'required', 'string', new MaxBytes(65_535)],
            'helper_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'sort_order' => ['sometimes', 'integer', 'between:1,65535'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
