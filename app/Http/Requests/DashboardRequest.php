<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', [Evaluation::class, $this->departmentScope()]);
    }

    public function departmentScope(): ?int
    {
        return $this->user()->role === UserRole::Coordenador ? $this->user()->department_id : null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['evaluation_cycle_id' => ['sometimes', 'integer', 'min:1']];
    }
}
