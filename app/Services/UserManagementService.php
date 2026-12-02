<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * @param  array{name: string, email: string, password: string, role: string, department_id?: int|null, department_ids?: list<int>, is_active?: bool}  $attributes
     */
    public function create(User $actor, array $attributes): User
    {
        try {
            return DB::transaction(function () use ($actor, $attributes): User {
                $this->authorizeActor($actor);
                $role = UserRole::from((string) $attributes['role']);
                $department = $this->resolveDepartment($role, $attributes['department_id'] ?? null);

                $user = new User([
                    'name' => trim((string) $attributes['name']),
                    'email' => Str::lower(trim((string) $attributes['email'])),
                    'password' => (string) $attributes['password'],
                ]);
                $user->role = $role;
                $user->department()->associate($department);
                $user->approval_status = $role === UserRole::Coordenador ? ApprovalStatus::Pending : ApprovalStatus::Approved;
                $user->approved_by = $role === UserRole::Coordenador ? null : $actor->getKey();
                $user->approved_at = $role === UserRole::Coordenador ? null : now();
                $user->rejection_reason = null;
                $user->is_active = (bool) ($attributes['is_active'] ?? true);
                $user->save();

                if ($role === UserRole::Coordenador) {
                    $this->syncCoordinatorDepartments($actor, $user, $attributes['department_ids'] ?? null);
                }

                $this->log('user.created', $actor, $user, [
                    'role' => $role->value,
                    'department_id' => $user->department_id,
                    'is_active' => $user->is_active,
                ]);

                return $user->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já está em uso.']);
        }
    }

    /**
     * @param  array{name?: string, email?: string, role?: string, department_id?: int|null, department_ids?: list<int>}  $attributes
     */
    public function update(User $actor, User $target, array $attributes): User
    {
        try {
            return DB::transaction(function () use ($actor, $target, $attributes): User {
                $activeSuperadmins = $this->lockActiveSuperadmins();
                $this->authorizeActor($actor);
                $current = User::query()->lockForUpdate()->findOrFail($target->getKey());
                $role = isset($attributes['role']) ? UserRole::from((string) $attributes['role']) : $current->role;

                if ($actor->is($current) && $role !== UserRole::Superadmin) {
                    throw ValidationException::withMessages([
                        'role' => 'Você não pode remover o próprio perfil Superadmin.',
                    ]);
                }

                if ($current->role === UserRole::Superadmin
                    && $current->is_active
                    && $role !== UserRole::Superadmin
                    && $activeSuperadmins->where('id', '!=', $current->getKey())->isEmpty()) {
                    throw ValidationException::withMessages([
                        'role' => 'É necessário manter pelo menos um Superadmin ativo.',
                    ]);
                }

                $previousRole = $current->role;
                $current->name = trim((string) ($attributes['name'] ?? $current->name));
                $current->email = Str::lower(trim((string) ($attributes['email'] ?? $current->email)));
                $current->role = $role;
                $departmentChanged = array_key_exists('department_id', $attributes);
                $becameCoordinator = $previousRole !== $role && $role === UserRole::Coordenador;
                if ($departmentChanged || $becameCoordinator) {
                    $departmentId = $departmentChanged ? $attributes['department_id'] : $current->department_id;
                    $current->department()->associate($this->resolveDepartment($role, $departmentId));
                }

                if ($previousRole !== $role) {
                    $isCoordinator = $role === UserRole::Coordenador;
                    $current->approval_status = $isCoordinator ? ApprovalStatus::Pending : ApprovalStatus::Approved;
                    $current->approved_by = $isCoordinator ? null : $actor->getKey();
                    $current->approved_at = $isCoordinator ? null : now();
                    $current->rejection_reason = null;
                }

                $current->save();

                if ($role === UserRole::Coordenador) {
                    if ($becameCoordinator || $departmentChanged || array_key_exists('department_ids', $attributes)) {
                        $this->syncCoordinatorDepartments($actor, $current, $attributes['department_ids'] ?? null);
                    } elseif ($current->department_id === null || ! $current->coordinatorDepartments()
                        ->withTrashed()->whereKey($current->department_id)->exists()) {
                        throw ValidationException::withMessages(['department_id' => 'Vincule um setor principal ao coordenador.']);
                    }
                } elseif ($previousRole === UserRole::Coordenador) {
                    $current->coordinatorDepartments()->detach();
                }

                $this->log('user.updated', $actor, $current, [
                    'role' => $role->value,
                    'department_id' => $current->department_id,
                    'role_changed' => $previousRole !== $role,
                ]);

                return $current->refresh();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já está em uso.']);
        }
    }

    public function activate(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $this->authorizeActor($actor);
            $current = User::query()->lockForUpdate()->findOrFail($target->getKey());
            if ($current->role === UserRole::Coordenador) {
                $this->requireActivePrimaryDepartment($current);
            }
            $current->is_active = true;
            $current->save();

            $this->log('user.activated', $actor, $current);

            return $current->refresh();
        }, 3);
    }

    public function deactivate(User $actor, User $target): User
    {
        return DB::transaction(function () use ($actor, $target): User {
            $activeSuperadmins = $this->lockActiveSuperadmins();
            $this->authorizeActor($actor);
            $current = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if ($actor->is($current)) {
                throw ValidationException::withMessages([
                    'is_active' => 'Você não pode inativar a própria conta.',
                ]);
            }

            if ($current->role === UserRole::Superadmin
                && $current->is_active
                && $activeSuperadmins->where('id', '!=', $current->getKey())->isEmpty()) {
                throw ValidationException::withMessages([
                    'is_active' => 'É necessário manter pelo menos um Superadmin ativo.',
                ]);
            }

            $current->is_active = false;
            $current->remember_token = null;
            $current->save();
            $this->forgetSessions($current);

            $this->log('user.deactivated', $actor, $current);

            return $current->refresh();
        }, 3);
    }

    public function approve(User $actor, User $target): User
    {
        return $this->decide($actor, $target, ApprovalStatus::Approved, null);
    }

    public function reject(User $actor, User $target, ?string $reason): User
    {
        return $this->decide($actor, $target, ApprovalStatus::Rejected, $reason);
    }

    public function resetPassword(User $actor, User $target, string $password): User
    {
        return DB::transaction(function () use ($actor, $target, $password): User {
            $this->authorizeActor($actor);
            $current = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $current->password = $password;
            $current->remember_token = null;
            $current->save();
            $this->forgetSessions($current);

            $this->log('user.password_reset', $actor, $current);

            return $current->refresh();
        }, 3);
    }

    private function decide(User $actor, User $target, ApprovalStatus $status, ?string $reason): User
    {
        return DB::transaction(function () use ($actor, $target, $status, $reason): User {
            $actor = $this->authorizeActor($actor);
            $current = User::query()->lockForUpdate()->findOrFail($target->getKey());
            Gate::forUser($actor)->authorize($status === ApprovalStatus::Approved ? 'approve' : 'reject', $current);

            if ($status === ApprovalStatus::Approved) {
                $this->requireActivePrimaryDepartment($current);
            }

            $current->approval_status = $status;
            $current->approved_by = $actor->getKey();
            $current->approved_at = now();
            $current->rejection_reason = $status === ApprovalStatus::Rejected ? $reason : null;
            $current->save();

            $this->log($status === ApprovalStatus::Approved ? 'user.approved' : 'user.rejected', $actor, $current, [
                'approval_status' => $status->value,
            ]);

            return $current->refresh();
        }, 3);
    }

    private function resolveDepartment(UserRole $role, int|string|null $departmentId): ?Department
    {
        if ($departmentId === null || $departmentId === '') {
            if ($role === UserRole::Coordenador) {
                throw ValidationException::withMessages([
                    'department_id' => 'Selecione um setor ativo para o coordenador.',
                ]);
            }

            return null;
        }

        $department = Department::query()
            ->whereKey($departmentId)
            ->where('is_active', true)
            ->lockForUpdate()
            ->first();

        if ($department === null) {
            throw ValidationException::withMessages([
                'department_id' => 'O setor selecionado não está disponível.',
            ]);
        }

        return $department;
    }

    private function requireActivePrimaryDepartment(User $user): void
    {
        if ($user->department_id === null || ! $user->coordinatorDepartmentIds()->whereKey($user->department_id)->sharedLock()->exists()) {
            throw ValidationException::withMessages(['department_id' => 'Vincule um setor principal ativo ao coordenador.']);
        }
    }

    /** @param list<int>|null $requested */
    private function syncCoordinatorDepartments(User $actor, User $user, ?array $requested): void
    {
        $primary = $user->department_id;
        $relationship = $user->coordinatorDepartments();
        $existing = $relationship->allRelatedIds()->map(fn ($id): int => (int) $id)->all();
        $selected = $requested ?? array_unique([...$existing, $primary]);

        if ($primary === null || ! in_array($primary, $selected, true)) {
            throw ValidationException::withMessages(['department_id' => 'O setor principal deve estar entre os setores vinculados.']);
        }

        $requiredActive = array_unique([$primary, ...array_diff($selected, $existing)]);
        $available = Department::query()->whereKey($requiredActive)->where('is_active', true)
            ->orderBy('id')->lockForUpdate()->get(['id']);
        if ($available->count() !== count($requiredActive)) {
            throw ValidationException::withMessages(['department_ids' => 'O setor principal e os novos vínculos devem usar setores ativos.']);
        }

        $assignments = [];
        foreach ($selected as $id) {
            $assignments[$id] = in_array($id, $existing, true) ? [] : ['assigned_by' => $actor->getKey()];
        }
        $relationship->sync($assignments);
    }

    /** @return Collection<int, User> */
    private function lockActiveSuperadmins(): Collection
    {
        return User::query()
            ->where('role', UserRole::Superadmin)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    private function authorizeActor(User $actor): User
    {
        $current = User::query()->lockForUpdate()->findOrFail($actor->getKey());

        Gate::forUser($current)->authorize('viewAny', User::class);

        return $current;
    }

    private function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table'))
                ->where('user_id', $user->getKey())
                ->delete();
        }
    }

    /** @param array<string, mixed> $context */
    private function log(string $action, User $actor, User $target, array $context = []): void
    {
        Log::info('Ação administrativa de usuários.', [
            'action' => $action,
            'actor_id' => $actor->getKey(),
            'target_id' => $target->getKey(),
            ...$context,
        ]);
    }
}
