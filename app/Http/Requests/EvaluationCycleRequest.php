<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\EvaluationCycle;
use Illuminate\Foundation\Http\FormRequest;

class EvaluationCycleRequest extends FormRequest
{
    public function authorize(): bool
    {
        $cycle = $this->route('cycle');

        return $cycle === null ? $this->user()->can('create', EvaluationCycle::class) : $this->user()->can('update', $cycle);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        $presence = $this->route('cycle') === null ? [] : ['sometimes'];

        return [
            'name' => [...$presence, 'required', 'string', 'max:120'],
            'starts_at' => [...$presence, 'required', 'date_format:Y-m-d'],
            'ends_at' => [...$presence, 'required', 'date_format:Y-m-d'],
            'status' => ['missing'],
        ];
    }
}
