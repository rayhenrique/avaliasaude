<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterCoordinatorRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class RegisteredCoordinatorController extends Controller
{
    public function create(): View
    {
        return view('auth.register', [
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(RegisterCoordinatorRequest $request): RedirectResponse
    {
        $attributes = $request->safe()->only(['name', 'email', 'password']);
        $attributes['password'] = Hash::make($attributes['password']);

        try {
            $user = DB::transaction(function () use ($request, $attributes): User {
                $department = Department::query()
                    ->whereKey($request->validated('department_id'))
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                if ($department === null) {
                    throw ValidationException::withMessages([
                        'department_id' => 'O setor selecionado não está disponível para cadastro.',
                    ]);
                }

                $user = new User($attributes);
                $user->department()->associate($department);
                $user->role = UserRole::Coordenador;
                $user->approval_status = ApprovalStatus::Pending;
                $user->approved_by = null;
                $user->approved_at = null;
                $user->is_active = true;
                $user->save();
                $user->coordinatorDepartments()->attach($department->getKey());

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'Este e-mail já está em uso.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('approval.status');
    }
}
