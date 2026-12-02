<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Rules\ValidCpf;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeRequest extends FormRequest
{
    public const string DUPLICATE_CPF = 'CPF já cadastrado. Procure o RH para verificar o cadastro ou solicitar a transferência.';

    public function authorize(): bool
    {
        $employee = $this->route('employee');
        $department = $this->departmentId($employee);

        return $employee === null
            ? $this->user()->can('create', [Employee::class, $department ?? $this->user()->department_id])
            : $this->user()->can('update', [$employee, $department]);
    }

    protected function prepareForValidation(): void
    {
        $digits = ValidCpf::validatedDigits($this->input('cpf'));

        if ($digits !== null) {
            $this->merge(['cpf' => $digits]);
        }
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        $employee = $this->route('employee');
        $presence = $employee === null ? [] : ['sometimes'];

        return [
            'cpf' => [...$presence, 'bail', 'required', new ValidCpf, Rule::unique(Employee::class)->ignore($employee)],
            'name' => [...$presence, 'required', 'string', 'max:150'],
            'department_id' => [...$presence, 'required', 'integer', Rule::exists(Department::class, 'id')->whereNull('deleted_at')],
            'job_title_id' => [...$presence, 'required', 'integer', Rule::exists(JobTitle::class, 'id')->whereNull('deleted_at')],
            'registration_number' => ['sometimes', 'nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['cpf.unique' => self::DUPLICATE_CPF];
    }

    private function departmentId(?Employee $employee): ?int
    {
        if (! $this->has('department_id')) {
            return $employee?->department_id;
        }

        $value = $this->input('department_id');
        if (! is_int($value) && ! is_string($value)) {
            return null;
        }

        $department = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $department === false ? null : $department;
    }
}
