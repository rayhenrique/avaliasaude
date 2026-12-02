<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\CycleStatus;
use App\Enums\UserRole;
use App\Http\Requests\EvaluationCycleRequest;
use App\Models\EvaluationCycle;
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

    public function open(EvaluationCycle $cycle): JsonResponse
    {
        Gate::authorize('open', $cycle);

        return $this->transition($cycle, CycleStatus::Draft, CycleStatus::Open);
    }

    public function close(EvaluationCycle $cycle): JsonResponse
    {
        Gate::authorize('close', $cycle);

        return $this->transition($cycle, CycleStatus::Open, CycleStatus::Closed);
    }

    private function save(EvaluationCycle $cycle): void
    {
        if ($cycle->ends_at->lessThan($cycle->starts_at)) {
            throw ValidationException::withMessages(['ends_at' => 'A data final deve ser igual ou posterior à data inicial.']);
        }
        $cycle->save();
    }

    private function transition(EvaluationCycle $cycle, CycleStatus $from, CycleStatus $to): JsonResponse
    {
        $current = DB::transaction(function () use ($cycle, $from, $to): EvaluationCycle {
            $current = EvaluationCycle::query()->lockForUpdate()->findOrFail($cycle->getKey());

            if ($current->status !== $from) {
                throw ValidationException::withMessages(['status' => 'O estado atual do ciclo não permite esta operação.']);
            }
            $current->status = $to;
            $current->save();

            return $current;
        }, 3);

        return response()->json($current);
    }
}
