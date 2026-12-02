<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CoordinatorRegistrationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_public_registration_creates_only_pending_coordinators_and_rotates_the_session(): void
    {
        $department = Department::factory()->create();
        $this->withSession(['registration_marker' => 'retained']);
        $session = $this->app['session.store'];
        $previousId = $session->getId();

        $this->withCookie($session->getName(), $previousId)->post(route('register.store'), [
            ...$this->registrationData(),
            'email' => 'Coordenador@example.test',
            'department_id' => $department->id,
        ])->assertRedirectToRoute('approval.status')->assertSessionHas('registration_marker', 'retained');

        $user = User::query()->where('email', 'coordenador@example.test')->sole();
        $this->assertSame('coordenador@example.test', $user->email);
        $this->assertSame(UserRole::Coordenador, $user->role);
        $this->assertSame(ApprovalStatus::Pending, $user->approval_status);
        $this->assertTrue($user->is_active);
        $this->assertNull($user->approved_by);
        $this->assertNull($user->approved_at);
        $this->assertNull($user->rejection_reason);
        $this->assertTrue($department->is($user->department));
        $this->assertDatabaseHas('coordinator_department', [
            'user_id' => $user->id, 'department_id' => $department->id, 'assigned_by' => null,
        ]);
        $this->assertTrue(Hash::check('password-for-test', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->assertNotSame($previousId, $session->getId());
        $this->get(route('dashboard'))->assertRedirectToRoute('approval.status');
        $this->getJson(route('departments.index'))->assertForbidden();
    }

    public function test_registration_treats_a_hash_shaped_password_as_plain_text(): void
    {
        $department = Department::factory()->create();
        $password = Hash::make('a-different-password');

        $this->post(route('register.store'), [
            ...$this->registrationData(),
            'department_id' => $department->id,
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertRedirectToRoute('approval.status');

        $user = User::query()->where('email', 'coordenador@example.test')->sole();
        $this->assertTrue(Hash::check($password, $user->password));
        $this->assertFalse(Hash::check('a-different-password', $user->password));
    }

    public function test_registration_rejects_passwords_over_72_bytes_without_creating_an_account(): void
    {
        $department = Department::factory()->create();
        $credentials = [...$this->registrationData(), 'department_id' => $department->id];
        $password = str_repeat('ç', 36);

        $this->postJson(route('register.store'), [
            ...$credentials, 'password' => $password.'x', 'password_confirmation' => $password.'x',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->assertDatabaseMissing('users', ['email' => $credentials['email']]);
        $this->assertGuest();

        $this->post(route('register.store'), [
            ...$credentials, 'password' => $password, 'password_confirmation' => $password,
        ])->assertRedirectToRoute('approval.status');
        $this->assertAuthenticated();
    }

    public function test_public_registration_rejects_privileged_fields_even_if_null(): void
    {
        $department = Department::factory()->create();

        $this->postJson(route('register.store'), [
            ...$this->registrationData(),
            'department_id' => $department->id,
            'role' => UserRole::Superadmin->value,
            'approval_status' => ApprovalStatus::Approved->value,
            'approved_by' => null,
            'approved_at' => null,
            'rejection_reason' => 'Tentativa de alteração',
            'is_active' => false,
            'department_ids' => [$department->id],
            'assigned_by' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors([
            'role', 'approval_status', 'approved_by', 'approved_at', 'rejection_reason', 'is_active', 'department_ids', 'assigned_by',
        ]);

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'coordenador@example.test']);
    }

    #[DataProvider('unavailableDepartments')]
    public function test_public_registration_requires_an_available_department(string $state): void
    {
        $data = $this->registrationData();
        if ($state !== 'missing') {
            $department = Department::factory()->create(['is_active' => $state !== 'inactive']);
            if ($state === 'deleted') {
                $department->delete();
            }
            $data['department_id'] = $state === 'unknown' ? $department->id + 1 : $department->id;
        }

        $this->postJson(route('register.store'), $data)
            ->assertUnprocessable()->assertJsonValidationErrors(['department_id']);

        $this->assertDatabaseMissing('users', ['email' => $data['email']]);
    }

    public function test_registration_is_unavailable_without_active_departments(): void
    {
        $inactive = Department::factory()->create(['is_active' => false]);
        $deleted = Department::factory()->create();
        $deleted->delete();

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('O cadastro está indisponível porque ainda não há setores ativos.')
            ->assertDontSee('Enviar cadastro')
            ->assertDontSee($inactive->name)
            ->assertDontSee($deleted->name);
    }

    public function test_registration_lists_only_active_departments_and_requires_password_confirmation(): void
    {
        $available = Department::factory()->create();
        $inactive = Department::factory()->create(['is_active' => false]);
        $deleted = Department::factory()->create();
        $deleted->delete();

        $this->get(route('register'))->assertOk()
            ->assertSee($available->name)
            ->assertSee('name="_token"', false)
            ->assertDontSee($inactive->name)
            ->assertDontSee($deleted->name);

        $this->postJson(route('register.store'), [
            ...$this->registrationData(),
            'department_id' => $available->id,
            'password_confirmation' => 'confirmation-does-not-match',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'coordenador@example.test']);
    }

    public static function unavailableDepartments(): array
    {
        return [
            'missing' => ['missing'],
            'unknown' => ['unknown'],
            'inactive' => ['inactive'],
            'soft deleted' => ['deleted'],
        ];
    }

    /** @return array{name: string, email: string, password: string, password_confirmation: string} */
    private function registrationData(): array
    {
        return [
            'name' => 'Coordenador de teste',
            'email' => 'coordenador@example.test',
            'password' => 'password-for-test',
            'password_confirmation' => 'password-for-test',
        ];
    }
}
