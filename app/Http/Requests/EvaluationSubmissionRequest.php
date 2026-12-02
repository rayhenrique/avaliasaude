<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Evaluation;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;

class EvaluationSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', [Evaluation::class, $this->route('employee'), $this->route('cycle')]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1'],
            'answers.*' => ['required', 'integer', 'between:0,10'],
            'notes' => ['nullable', 'string', new MaxBytes(65_535)],
            'average_score' => ['missing'],
            'classification' => ['missing'],
        ];
    }
}
