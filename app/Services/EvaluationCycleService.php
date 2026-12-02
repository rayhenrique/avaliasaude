<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CycleStatus;
use App\Models\EvaluationCycle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EvaluationCycleService
{
    public function __construct(
        private readonly TemplateManagementService $templates,
        private readonly TemplateResolverService $resolver,
    ) {}

    public function transition(EvaluationCycle $cycle, CycleStatus $from, CycleStatus $to): EvaluationCycle
    {
        return DB::transaction(function () use ($cycle, $from, $to): EvaluationCycle {
            $this->templates->lockConfiguration();
            $current = EvaluationCycle::query()->lockForUpdate()->findOrFail($cycle->getKey());

            if ($current->status !== $from) {
                throw ValidationException::withMessages(['status' => 'O estado atual do ciclo não permite esta operação.']);
            }
            if ($to === CycleStatus::Open) {
                $this->resolver->assertStandardReady();
            }
            $current->status = $to;
            $current->save();

            return $current;
        }, 3);
    }
}
