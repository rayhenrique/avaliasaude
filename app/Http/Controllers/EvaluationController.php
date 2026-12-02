<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\EvaluationSubmissionRequest;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Services\EvaluationSubmissionService;
use App\Services\TemplateResolverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EvaluationController extends Controller
{
    public function eligible(Request $request, EvaluationCycle $cycle): JsonResponse
    {
        Gate::authorize('evaluateCycle', [Evaluation::class, $cycle]);
        $user = $request->user();

        return response()->json(Employee::query()->select(['id', 'name', 'department_id', 'job_title_id'])->where('is_active', true)
            ->when($user->role === UserRole::Coordenador, fn ($query) => $query
                ->whereIn('department_id', $user->coordinatorDepartmentIds()))
            ->with(['department:id,name', 'jobTitle:id,name'])
            ->withExists(['evaluations as evaluated' => fn ($query) => $query->where('evaluation_cycle_id', $cycle->getKey())])
            ->orderBy('name')->orderBy('id')->paginate());
    }

    public function questionnaire(EvaluationCycle $cycle, Employee $employee, TemplateResolverService $resolver): JsonResponse
    {
        Gate::authorize('create', [Evaluation::class, $employee, $cycle]);

        if ($employee->evaluations()->where('evaluation_cycle_id', $cycle->getKey())->exists()) {
            throw ValidationException::withMessages(['evaluation' => 'Este funcionário já foi avaliado neste ciclo.']);
        }

        return response()->json([
            'questionnaires' => $resolver->resolve($employee)->map(fn (EvaluationTemplate $template): array => [
                'id' => $template->id,
                'title' => $template->title,
                'type' => $template->questionnaireType()->value,
                'questions' => $template->activeQuestions,
            ]),
        ]);
    }

    public function store(EvaluationSubmissionRequest $request, EvaluationCycle $cycle, Employee $employee, EvaluationSubmissionService $service): JsonResponse
    {
        return response()->json($service->submit(
            $request->user(), $cycle, $employee, $request->validated('answers'), $request->validated('notes'),
        ), 201);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        Gate::authorize('viewAny', Evaluation::class);

        return response()->json(Evaluation::query()->visibleTo($user)
            ->with(['employee:id,name', 'department:id,name', 'jobTitle:id,name', 'evaluationCycle:id,name'])
            ->orderByDesc('submitted_at')->orderByDesc('id')->paginate());
    }

    public function show(Evaluation $evaluation): JsonResponse
    {
        Gate::authorize('view', $evaluation);

        return response()->json($evaluation->load([
            'employee:id,name', 'department:id,name', 'jobTitle:id,name', 'evaluationCycle:id,name', 'answers', 'questionnaires.answers',
        ]));
    }
}
