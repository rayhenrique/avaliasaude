<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Http\Requests\EvaluationCycleRequest;
use App\Models\EvaluationCycle;
use App\Services\EvaluationCycleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class EvaluationCycleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $status = $request->user()->role === UserRole::Coordenador ? CycleStatus::Open : null;
        Gate::authorize('viewAny', [EvaluationCycle::class, $status]);

        return response()->json(EvaluationCycle::query()
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->orderByDesc('starts_at')->orderByDesc('id')->paginate());
    }

    public function show(EvaluationCycle $cycle): JsonResponse
    {
        Gate::authorize('view', $cycle);

        return response()->json($cycle);
    }

    public function store(EvaluationCycleRequest $request): JsonResponse
    {
        $cycle = new EvaluationCycle($request->validated());
        $cycle->status = CycleStatus::Draft;
        $cycle->created_by = $request->user()->getKey();
        $this->save($cycle);

        return response()->json($cycle, 201);
    }

    public function update(EvaluationCycleRequest $request, EvaluationCycle $cycle): JsonResponse
    {
        $cycle = DB::transaction(function () use ($cycle, $request): EvaluationCycle {
            $current = EvaluationCycle::query()->lockForUpdate()->findOrFail($cycle->getKey());
            $current->fill($request->validated());
            $this->save($current);

            return $current;
        }, 3);

        return response()->json($cycle);
    }

    public function open(EvaluationCycle $cycle, EvaluationCycleService $service): JsonResponse
    {
        Gate::authorize('open', $cycle);

        return response()->json($service->transition($cycle, CycleStatus::Draft, CycleStatus::Open));
    }

    public function close(EvaluationCycle $cycle, EvaluationCycleService $service): JsonResponse
    {
        Gate::authorize('close', $cycle);

        return response()->json($service->transition($cycle, CycleStatus::Open, CycleStatus::Closed));
    }

    private function save(EvaluationCycle $cycle): void
    {
        if ($cycle->ends_at->lessThan($cycle->starts_at)) {
            throw ValidationException::withMessages(['ends_at' => 'A data final deve ser igual ou posterior à data inicial.']);
        }
        $cycle->save();
    }
}
