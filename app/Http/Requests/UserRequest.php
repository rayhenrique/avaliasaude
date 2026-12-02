<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user === null
            ? $this->user()->can('create', User::class)
            : $this->user()->can('update', $user);
    }

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }

        if ($this->has('department_id')) {
            $this->merge(['department_id' => $this->normalizeDepartmentId($this->input('department_id'))]);
        }

        if (is_array($departments = $this->input('department_ids'))) {
            $this->merge(['department_ids' => array_map($this->normalizeDepartmentId(...), $departments)]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $user = $this->route('user');
        $presence = $user === null ? [] : ['sometimes'];
        $role = $this->input('role', $user?->role->value);
        $password = $user === null
            ? ['required', 'string', 'min:8', 'not_regex:/\x00/', new MaxBytes(72), 'confirmed']
            : ['prohibited'];

        return [
            'name' => [...$presence, 'required', 'string', 'max:150'],
            'email' => [
                ...$presence,
                'bail',
                'required',
                'string',
                'email',
                'max:150',
                Rule::unique(User::class, 'email')->ignore($user),
            ],
            'role' => [...$presence, 'required', Rule::enum(UserRole::class)],
            'department_id' => [
                Rule::requiredIf(fn (): bool => $this->input('role') === UserRole::Coordenador->value
                    && ($user === null || $user->role !== UserRole::Coordenador || $this->has('department_id'))),
                'nullable',
                'integer:strict',
                'min:1',
                Rule::exists(Department::class, 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'department_ids' => ['sometimes', Rule::prohibitedIf($role !== UserRole::Coordenador->value), 'array', 'list', 'min:1'],
            'department_ids.*' => ['required', 'integer:strict', 'min:1', 'distinct:strict'],
            'password' => $password,
            'is_active' => $user === null ? ['sometimes', 'boolean'] : ['prohibited'],
            'approval_status' => ['prohibited'],
            'approved_by' => ['prohibited'],
            'approved_at' => ['prohibited'],
            'rejection_reason' => ['prohibited'],
            'assigned_by' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe o nome completo.',
            'name.max' => 'O nome deve ter até 150 caracteres.',
            'email.required' => 'Informe o e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter até 150 caracteres.',
            'email.unique' => 'Este e-mail já está em uso.',
            'role.required' => 'Selecione o perfil.',
            'role.enum' => 'Selecione um perfil válido.',
            'department_id.required' => 'Selecione um setor ativo para o coordenador.',
            'department_id.integer' => 'Selecione um setor válido.',
            'department_id.min' => 'Selecione um setor válido.',
            'department_id.exists' => 'O setor selecionado não está disponível.',
            'department_ids.min' => 'Vincule pelo menos um setor ao coordenador.',
            'department_ids.prohibited' => 'A seleção de vários setores é exclusiva de coordenadores.',
            'department_ids.*.integer' => 'Selecione setores válidos.',
            'department_ids.*.distinct' => 'Selecione cada setor apenas uma vez.',
            'password.required' => 'Informe uma senha.',
            'password.min' => 'Use uma senha com pelo menos oito caracteres.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
            'password.prohibited' => 'A senha deve ser alterada pela ação específica de redefinição.',
        ];
    }

    private function normalizeDepartmentId(mixed $value): mixed
    {
        if (is_string($value) && ($id = filter_var($value, FILTER_VALIDATE_INT)) !== false) {
            return $id;
        }

        return $value;
    }
}
