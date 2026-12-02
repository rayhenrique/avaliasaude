<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Models\Department;
use App\Models\Employee;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\HelpArticle;
use App\Models\JobTitle;
use App\Models\SystemRelease;
use App\Policies\HelpArticlePolicy;
use App\View\PanelNavigation;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class PanelPageController extends Controller
{
    private const array RECORDS = [
        'setores' => ['departments', Department::class, 'department'],
        'cargos' => ['job-titles', JobTitle::class, 'job_title'],
        'funcionarios' => ['employees', Employee::class, 'employee'],
        'questionarios' => ['templates', EvaluationTemplate::class, 'template'],
        'ciclos' => ['cycles', EvaluationCycle::class, 'cycle'],
    ];

    public function __invoke(Request $request, string $section): View
    {
        $modules = PanelNavigation::modules($request->user());
        abort_unless(isset($modules[$section]), 403);

        return view('panel.module', [
            'section' => $section,
            'title' => $modules[$section][0],
            'config' => $this->configuration($request, $section),
        ]);
    }

    /** @return array<string, mixed> */
    private function configuration(Request $request, string $section): array
    {
        $user = $request->user();
        $coordinator = $user->role === UserRole::Coordenador;
        $defaults = [
            'kind' => $section,
            'coordinator' => $coordinator,
            'ownDepartment' => $coordinator ? $user->department_id : null,
            'departments' => route('departments.index'),
            'jobs' => route('job-titles.index'),
        ];

        if (isset(self::RECORDS[$section])) {
            [$resource, $model, $parameter] = self::RECORDS[$section];
            $arguments = $section === 'funcionarios' ? [$model, $defaults['ownDepartment']] : $model;

            return [...$defaults,
                'list' => route($resource.'.index'),
                'store' => route($resource.'.store'),
                'item' => route($resource.'.show', [$parameter => '__id__']),
                'canWrite' => Gate::allows('create', $arguments),
                'canDelete' => in_array($section, ['setores', 'cargos', 'funcionarios'], true) && Gate::allows('delete', new $model),
                'history' => route('panel.module', ['section' => 'relatorios']),
                ...match ($section) {
                    'questionarios' => [
                        'duplicate' => route('templates.duplicate', ['template' => '__id__']),
                        'questions' => route('templates.questions.index', ['template' => '__id__']),
                        'reorder' => route('templates.questions.reorder', ['template' => '__id__']),
                        'question' => route('templates.questions.update', ['template' => '__id__', 'question' => '__child__']),
                    ],
                    'ciclos' => [
                        'open' => route('cycles.open', ['cycle' => '__id__']),
                        'close' => route('cycles.close', ['cycle' => '__id__']),
                    ],
                    default => [],
                },
            ];
        }

        return [...$defaults, ...match ($section) {
            'usuarios' => [
                'list' => route('users.index'),
                'item' => route('users.show', ['user' => '__id__']),
                'actorId' => $user->getKey(),
                'actions' => collect(['activate', 'deactivate', 'approve', 'reject', 'password'])
                    ->mapWithKeys(fn (string $action): array => [$action => route('users.'.$action, ['user' => '__id__'])])
                    ->all(),
            ],
            'aprovacoes' => [
                'list' => route('coordinator-approvals.index'),
                'approve' => route('coordinator-approvals.approve', ['coordinator' => '__id__']),
                'reject' => route('coordinator-approvals.reject', ['coordinator' => '__id__']),
            ],
            'avaliacoes' => [
                'cycles' => route('cycles.index'),
                'eligible' => route('evaluations.eligible', ['cycle' => '__id__']),
                'questionnaire' => route('evaluations.questionnaire', ['cycle' => '__id__', 'employee' => '__child__']),
                'submit' => route('evaluations.store', ['cycle' => '__id__', 'employee' => '__child__']),
            ],
            'relatorios' => [
                'list' => route('reports.index'),
                'options' => route('reports.options'),
                'export' => route('reports.export'),
                'employeeHistory' => route('reports.history', ['employee' => '__id__']),
                'details' => route('evaluations.show', ['evaluation' => '__id__']),
                'initialEmployee' => is_numeric($request->query('employee')) ? (int) $request->query('employee') : null,
            ],
            'ajuda' => [
                'list' => route('help-articles.index'),
                'item' => route('help-articles.show', ['article' => '__id__']),
                'manageList' => route('manage.help-articles.index'),
                'manageItem' => route('manage.help-articles.show', ['article' => '__id__']),
                'store' => route('manage.help-articles.store'),
                'canWrite' => Gate::allows('create', HelpArticle::class),
                'readableRoles' => array_column(app(HelpArticlePolicy::class)->readableTargets($user), 'value'),
                'roles' => collect(HelpArticleTargetRole::cases())->filter(
                    fn (HelpArticleTargetRole $role) => $role !== HelpArticleTargetRole::Gestao || $user->role === UserRole::Superadmin,
                )->values()->map(fn (HelpArticleTargetRole $role) => $role->value)->all(),
            ],
            'versoes' => [
                'list' => route('releases.index'),
                'item' => route('releases.show', ['release' => '__id__']),
                'manageList' => route('manage.releases.index'),
                'manageItem' => route('manage.releases.update', ['release' => '__id__']),
                'store' => route('manage.releases.store'),
                'publish' => route('manage.releases.publish', ['release' => '__id__']),
                'markRead' => route('releases.mark-read', ['release' => '__id__']),
                'canWrite' => Gate::allows('create', SystemRelease::class),
            ],
        }];
    }
}
