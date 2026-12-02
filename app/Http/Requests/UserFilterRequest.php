<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', User::class);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'role' => ['sometimes', 'nullable', Rule::enum(UserRole::class)],
            'department_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'status' => ['sometimes', 'nullable', Rule::in(['active', 'inactive'])],
            'approval' => ['sometimes', 'nullable', Rule::enum(ApprovalStatus::class)],
            'sort' => ['sometimes', 'nullable', Rule::in(['name', 'email', 'role', 'created_at', 'is_active', 'approval_status'])],
            'direction' => ['sometimes', 'nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}
