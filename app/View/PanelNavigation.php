<?php

declare(strict_types=1);

namespace App\View;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\HelpArticle;
use App\Models\JobTitle;
use App\Models\SystemRelease;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PanelNavigation
{
    /** @return array<string, array{string, string, string}> */
    public static function modules(User $user): array
    {
        $gate = Gate::forUser($user);
        $department = $user->role === UserRole::Coordenador ? $user->department_id : null;
        $open = new EvaluationCycle(['status' => CycleStatus::Open]);

        return array_filter([
            'usuarios' => $gate->allows('viewAny', User::class) ? ['Usuários', 'users', 'Administração'] : null,
            'aprovacoes' => $gate->allows('viewAny', User::class) ? ['Aprovações', 'shield', 'Administração'] : null,
            'setores' => $gate->allows('viewAny', [Department::class, $department]) ? ['Setores', 'building', 'Cadastros'] : null,
            'cargos' => $gate->allows('viewAny', JobTitle::class) ? ['Cargos', 'briefcase', 'Cadastros'] : null,
            'funcionarios' => $gate->allows('viewAny', [Employee::class, $department]) ? ['Funcionários', 'users', 'Cadastros'] : null,
            'questionarios' => $gate->allows('viewAny', EvaluationTemplate::class) ? ['Questionários', 'list', 'Avaliação'] : null,
            'ciclos' => $gate->allows('viewAny', [EvaluationCycle::class, CycleStatus::Open]) ? ['Ciclos', 'calendar', 'Avaliação'] : null,
            'avaliacoes' => $gate->allows('evaluateCycle', [Evaluation::class, $open]) ? ['Avaliar equipe', 'checklist', 'Avaliação'] : null,
            'relatorios' => $gate->allows('viewAny', [Evaluation::class, $department]) ? ['Relatórios', 'chart', 'Acompanhamento'] : null,
            'ajuda' => $gate->allows('viewAny', HelpArticle::class) ? ['Central de ajuda', 'book', 'Suporte'] : null,
            'versoes' => $gate->allows('viewAny', SystemRelease::class) ? ['Versões', 'sparkles', 'Suporte'] : null,
        ]);
    }
}
