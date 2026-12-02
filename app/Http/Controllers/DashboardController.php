<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CycleStatus;
use App\Enums\EvaluationClassification;
use App\Enums\UserRole;
use App\Http\Requests\DashboardRequest;
use App\Models\Department;
use App\Models\Evaluation;
use App\Models\EvaluationCycle;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    public function __invoke(DashboardRequest $request): View|JsonResponse
    {
        $department = $request->departmentScope();
        $cycleId = $request->validated('evaluation_cycle_id');
        if ($cycleId !== null) {
            $cycle = EvaluationCycle::query()->findOrFail($cycleId);
            Gate::authorize('view', $cycle);
        } else {
            $cycle = EvaluationCycle::query()->where('status', CycleStatus::Open)
                ->orderByDesc('starts_at')->orderByDesc('id')->first();
        }

        $evaluations = Evaluation::query()->when($department !== null, fn ($query) => $query->where('department_id', $department));
        $byClassification = array_fill_keys(array_column(EvaluationClassification::cases(), 'value'), 0);

        foreach ((clone $evaluations)->toBase()->selectRaw('classification, count(*) as total')->groupBy('classification')->get() as $row) {
            $byClassification[$row->classification] = (int) $row->total;
        }

        $sectors = Department::query()
            ->select(['id', 'name'])
            ->when($department !== null, fn ($query) => $query->whereKey($department))
            ->orderBy('name')->orderBy('id')
            ->withCount([
                'employees as eligible_count' => fn ($query) => $query->where('is_active', true),
                'evaluations as completed_count' => fn ($query) => $query
                    ->where('evaluation_cycle_id', $cycle?->id)
                    ->whereHas('employee', fn ($employee) => $employee
                        ->whereNull('employees.deleted_at')->where('employees.is_active', true)
                        ->whereColumn('employees.department_id', 'evaluations.department_id')),
            ])->get()->map(fn (Department $sector): array => [
                'id' => $sector->id,
                'name' => $sector->name,
                'eligible_count' => $sector->eligible_count,
                'completed_count' => $sector->completed_count,
                'completion_rate' => $sector->eligible_count === 0 ? 0 : round(100 * $sector->completed_count / $sector->eligible_count, 2),
            ]);

        $metrics = [
            'total_evaluations' => array_sum($byClassification),
            'by_classification' => $byClassification,
            'completion_cycle_id' => $cycle?->id,
            'completion_by_department' => $sectors,
            'recent_critical_alerts' => $evaluations->where('classification', EvaluationClassification::Critical)
                ->with(['employee:id,name', 'department:id,name', 'evaluationCycle:id,name'])
                ->orderByDesc('submitted_at')->orderByDesc('id')->limit(10)->get([
                    'id', 'employee_id', 'department_id', 'evaluation_cycle_id', 'average_score', 'classification', 'submitted_at',
                ]),
        ];

        if ($request->expectsJson()) {
            return response()->json($metrics);
        }

        $cycleOptions = EvaluationCycle::query()
            ->when($request->user()->role === UserRole::Coordenador, fn ($query) => $query->where('status', CycleStatus::Open))
            ->orderByDesc('starts_at')->orderByDesc('id')->get(['id', 'name']);

        return view('dashboard', compact('metrics', 'cycleOptions'));
    }
}
