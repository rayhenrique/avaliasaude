<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Evaluation::class);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['evaluation_cycle_id' => ['sometimes', 'integer', 'min:1']];
    }
}
