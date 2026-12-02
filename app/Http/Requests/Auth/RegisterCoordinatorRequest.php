<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\Models\Department;
use App\Models\User;
use App\Rules\MaxBytes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class RegisterCoordinatorRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
        }

        $departmentId = $this->input('department_id');
        if (is_string($departmentId) && ($id = filter_var($departmentId, FILTER_VALIDATE_INT)) !== false) {
            $this->merge(['department_id' => $id]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['bail', 'required', 'string', 'email', 'max:150', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', 'min:8', 'not_regex:/\x00/', new MaxBytes(72), 'confirmed'],
            'department_id' => [
                'bail',
                'required',
                'integer:strict',
                Rule::exists(Department::class, 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'role' => ['missing'],
            'department_ids' => ['missing'],
            'assigned_by' => ['missing'],
            'approval_status' => ['missing'],
            'approved_by' => ['missing'],
            'approved_at' => ['missing'],
            'rejection_reason' => ['missing'],
            'is_active' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Informe seu nome completo.',
            'name.max' => 'O nome deve ter até 150 caracteres.',
            'email.required' => 'Informe seu e-mail.',
            'email.email' => 'Informe um e-mail válido.',
            'email.max' => 'O e-mail deve ter até 150 caracteres.',
            'email.unique' => 'Este e-mail já está em uso.',
            'password.required' => 'Informe uma senha.',
            'password.min' => 'Use uma senha com pelo menos oito caracteres.',
            'password.confirmed' => 'As senhas precisam ser iguais.',
            'department_id.required' => 'Selecione seu setor.',
            'department_id.integer' => 'Selecione um setor válido.',
            'department_id.exists' => 'O setor selecionado não está disponível para cadastro.',
        ];
    }
}
