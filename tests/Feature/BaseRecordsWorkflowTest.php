<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobTitle;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class BaseRecordsWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    public function test_administrator_can_create_inspect_disable_enable_and_archive_departments_and_job_titles(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['departments' => 'Unidade durante o teste', 'job-titles' => 'Cargo durante o teste'] as $resource => $name) {
            $table = str_replace('-', '_', $resource);
            $id = $this->postJson(route($resource.'.store'), ['name' => $name])->assertCreated()->json('id');
            $this->postJson(route($resource.'.store'), ['name' => $name])->assertUnprocessable()->assertJsonValidationErrors('name');
            $this->getJson(route($resource.'.show', $id))->assertOk()->assertJsonPath('name', $name);
            $this->patchJson(route($resource.'.update', $id), ['is_active' => false, 'name' => $name.' revisado'])
                ->assertOk()->assertJsonPath('is_active', false)->assertJsonPath('name', $name.' revisado');
            $this->patchJson(route($resource.'.update', $id), ['is_active' => true])->assertOk()->assertJsonPath('is_active', true);
            $this->deleteJson(route($resource.'.destroy', $id))->assertNoContent();
            $this->assertSoftDeleted($table, ['id' => $id]);
            $this->getJson(route($resource.'.show', $id))->assertNotFound();
        }
    }

    public function test_employee_uses_global_cpf_uniqueness_and_rejects_reuse_after_soft_deletion(): void
    {
        $staff = User::factory()->create();
        $department = Department::factory()->create();
        $other = Department::factory()->create();
        $job = JobTitle::factory()->create();
        $this->actingAs($staff);
        $fields = ['name' => 'Pessoa de teste', 'cpf' => '529.982.247-25', 'department_id' => $department->id, 'job_title_id' => $job->id];
        $res = $this->postJson(route('employees.store'), $fields)->assertCreated()
            ->assertJsonPath('created_by', $staff->id)
            ->assertJsonPath('cpf', '52998224725')->assertJsonPath('formatted_cpf', '529.982.247-25');
        $id = $res->json('id');

        $this->patchJson(route('employees.update', $id), ['cpf' => '529.982.247-25', 'department_id' => $other->id])
            ->assertOk()->assertJsonPath('department_id', $other->id);
        $duplicate = [...$fields, 'cpf' => '52998224725'];
        $this->postJson(route('employees.store'), $duplicate)->assertUnprocessable()
            ->assertJsonValidationErrors('cpf')->assertJsonPath('errors.cpf.0', 'CPF já cadastrado. Procure o RH para verificar o cadastro ou solicitar a transferência.');
        $this->postJson(route('employees.store'), [...$fields, 'cpf' => '11111111111'])
            ->assertUnprocessable()->assertJsonValidationErrors('cpf');

        $this->deleteJson(route('employees.destroy', $id))->assertNoContent();
        $this->postJson(route('employees.store'), $duplicate)->assertUnprocessable()->assertJsonValidationErrors('cpf');
        $this->assertSoftDeleted('employees', ['id' => $id, 'cpf' => '52998224725']);
    }

    public function test_coordinator_is_scoped_on_every_employee_operation_and_cannot_move_an_employee(): void
    {
        $department = Department::factory()->create();
        $employee = Employee::factory()->for($department)->create();
        $other = Employee::factory()->create();

        $this->actingAs(User::factory()->for($department)->create(['role' => UserRole::Coordenador]));
        $this->getJson(route('departments.index'))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $department->id);
        $this->getJson(route('departments.show', $other->department_id))->assertForbidden();
        $this->getJson(route('job-titles.index'))->assertOk();
        $this->getJson(route('employees.index'))->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $employee->id);
        $this->getJson(route('employees.show', $other))->assertForbidden();
        $this->getJson(route('employees.edit', $other))->assertForbidden();
        $this->getJson(route('employees.edit', $employee))->assertOk();
        $this->patchJson(route('employees.update', $other), ['name' => 'Fora do setor'])->assertForbidden();
        $this->patchJson(route('employees.update', $employee), ['department_id' => $other->department_id])->assertForbidden();
        $this->postJson(route('employees.store'), [
            'name' => 'Tentativa fora do setor',
            'cpf' => '529.982.247-25',
            'department_id' => $other->department_id,
            'job_title_id' => $other->job_title_id,
        ])->assertForbidden();
        $this->postJson(route('employees.store'), [
            'name' => 'Pessoa do setor',
            'cpf' => '529.982.247-25',
            'department_id' => $department->id,
            'job_title_id' => $employee->job_title_id,
        ])->assertCreated();

        $this->postJson(route('employees.store'), [
            'name' => 'Pessoa inativa',
            'cpf' => '01234567890',
            'department_id' => $department->id,
            'job_title_id' => $employee->job_title_id,
            'is_active' => false,
        ])->assertForbidden();
        $this->patchJson(route('employees.update', $employee), ['is_active' => false])->assertOk()->assertJsonPath('is_active', false);
        $this->patchJson(route('employees.update', $employee), ['is_active' => true])->assertForbidden();
        $this->deleteJson(route('employees.destroy', $employee))->assertForbidden();
    }

    public function test_management_roles_can_view_base_records_without_mutating_them(): void
    {
        $employee = Employee::factory()->create();
        foreach ([UserRole::Secretario, UserRole::Subsecretario] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->getJson(route('employees.show', $employee))->assertOk();
            $this->getJson(route('job-titles.show', $employee->job_title_id))->assertOk();
            $this->getJson(route('departments.show', $employee->department_id))->assertOk();
            $this->patchJson(route('employees.update', $employee), ['name' => 'Tentativa'])->assertForbidden();
            $this->postJson(route('departments.store'), ['name' => 'Tentativa'])->assertForbidden();
            $this->deleteJson(route('job-titles.destroy', $employee->job_title_id))->assertForbidden();
        }
    }
}
