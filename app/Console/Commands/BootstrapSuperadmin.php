<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ApprovalStatus;
use App\Enums\UserRole;
use App\Models\User;
use App\Rules\MaxBytes;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SensitiveParameter;

class BootstrapSuperadmin extends Command
{
    protected $signature = 'app:bootstrap-superadmin';

    protected $description = 'Cria o primeiro Superadmin em um terminal interativo';

    public function handle(): int
    {
        try {
            $refusal = $this->preflight(
                PHP_SAPI === 'cli' && $this->input->isInteractive() && defined('STDIN') && stream_isatty(STDIN),
            );

            if ($refusal !== null) {
                $this->error($refusal);

                return self::FAILURE;
            }

            $name = trim((string) $this->ask('Nome completo'));
            $email = Str::lower(trim((string) $this->ask('E-mail')));
            $password = $this->secret('Senha (pelo menos 12 caracteres)', false);
            $confirmation = $this->secret('Confirme a senha', false);

            $validator = Validator::make(
                ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
                [
                    'name' => ['required', 'string', 'max:150'],
                    'email' => ['required', 'email', 'max:150', Rule::unique(User::class, 'email')],
                    'password' => ['required', 'string', 'min:12', 'not_regex:/\x00/', new MaxBytes(72), 'confirmed'],
                ],
                [
                    'name.required' => 'Informe o nome completo.',
                    'name.max' => 'O nome deve ter até 150 caracteres.',
                    'email.required' => 'Informe o e-mail.',
                    'email.email' => 'Informe um e-mail válido.',
                    'email.max' => 'O e-mail deve ter até 150 caracteres.',
                    'email.unique' => 'Este e-mail já está em uso.',
                    'password.required' => 'Informe a senha.',
                    'password.min' => 'Use uma senha com pelo menos 12 caracteres.',
                    'password.confirmed' => 'As senhas precisam ser iguais.',
                ],
            );

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $error) {
                    $this->error($error);
                }

                return self::FAILURE;
            }

            $failure = $this->createSuperadmin($name, $email, $password);
        } catch (QueryException) {
            $failure = 'Não foi possível criar o Superadmin. Verifique a conexão e os dados informados.';
        }

        if ($failure !== null) {
            $this->error($failure);

            return self::FAILURE;
        }

        $this->info('Primeiro Superadmin criado.');

        return self::SUCCESS;
    }

    public function preflight(bool $interactive): ?string
    {
        if (! $interactive) {
            return 'Execute este comando em um terminal interativo.';
        }

        return $this->superadminExists() ? 'Já existe um Superadmin.' : null;
    }

    private function createSuperadmin(string $name, string $email, #[SensitiveParameter] string $password): ?string
    {
        $connection = DB::connection();
        $lock = hash('sha256', 'avaliasaude:bootstrap-superadmin:'.$connection->getDatabaseName());

        if ((int) $connection->selectOne('select get_lock(?, 5) as acquired', [$lock], false)->acquired !== 1) {
            return 'Outra tentativa de criação está em andamento. Tente novamente.';
        }

        try {
            return $connection->transaction(function () use ($name, $email, $password): ?string {
                if ($this->superadminExists()) {
                    return 'Já existe um Superadmin.';
                }

                $user = new User(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
                $user->role = UserRole::Superadmin;
                $user->approval_status = ApprovalStatus::Approved;
                $user->is_active = true;
                $user->department_id = null;
                $user->approved_by = null;
                $user->save();

                return null;
            });
        } finally {
            $connection->selectOne('select release_lock(?) as released', [$lock], false);
        }
    }

    private function superadminExists(): bool
    {
        return User::query()->useWritePdo()->where('role', UserRole::Superadmin)->exists();
    }
}
