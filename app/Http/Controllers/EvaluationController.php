<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\EvaluationSubmissionRequest;
use App\Models\Employee;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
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
        $department = $user->role === UserRole::Coordenador ? $user->department_id : null;

        return response()->json(Employee::query()->select(['id', 'name', 'department_id', 'job_title_id'])->where('is_active', true)
            ->when($department !== null, fn ($query) => $query->where('department_id', $department))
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

        $template = $resolver->resolve($employee);
        if ($template === null) {
            throw ValidationException::withMessages(['template' => TemplateResolverService::UNAVAILABLE]);
        }

        return response()->json($template->load(['questions' => fn ($query) => $query
            ->where('is_active', true)->orderBy('sort_order')->orderBy('id')]));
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
        $department = $user->role === UserRole::Coordenador ? $user->department_id : null;
        Gate::authorize('viewAny', [Evaluation::class, $department]);

        return response()->json(Evaluation::query()
            ->when($department !== null, fn ($query) => $query->where('department_id', $department))
            ->with(['employee:id,name', 'department:id,name', 'jobTitle:id,name', 'evaluationCycle:id,name'])
            ->orderByDesc('submitted_at')->orderByDesc('id')->paginate());
    }

    public function show(Evaluation $evaluation): JsonResponse
    {
        Gate::authorize('view', $evaluation);

        return response()->json($evaluation->load([
            'employee:id,name', 'department:id,name', 'jobTitle:id,name', 'evaluationCycle:id,name', 'answers',
        ]));
    }
}
