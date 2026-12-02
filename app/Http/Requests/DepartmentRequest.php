<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Department;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department === null
            ? $this->user()->can('create', Department::class)
            : $this->user()->can('update', $department);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $department = $this->route('department');
        $presence = $department === null ? [] : ['sometimes'];

        return [
            'name' => [...$presence, 'required', 'string', 'max:120', Rule::unique(Department::class)->ignore($department)],
            'code' => ['sometimes', 'nullable', 'string', 'max:30', Rule::unique(Department::class)->ignore($department)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
