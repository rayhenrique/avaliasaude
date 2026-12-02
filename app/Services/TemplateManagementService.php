<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CycleStatus;
use App\Models\Department;
use App\Models\EvaluationCycle;
use App\Models\EvaluationTemplate;
use App\Models\JobTitle;
use App\Models\TemplateQuestion;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TemplateManagementService
{
    /** @param array{title?: string, job_title_id?: int|string|null, department_id?: int|string|null, is_active?: bool|int|string} $data */
    public function save(User $author, array $data, ?EvaluationTemplate $template = null): EvaluationTemplate
    {
        return DB::transaction(function () use ($author, $data, $template): EvaluationTemplate {
            $this->lockConfiguration();
            $target = $template === null
                ? new EvaluationTemplate
                : EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());

            $target->fill($data);
            $active = $target->is_active ?? true;
            $this->assertEditable($active || $target->getRawOriginal('is_active'));
            $this->validateDestination($target);

            if ($active) {
                $this->ensureAvailable($target);
            }

            if (! $target->exists) {
                $target->created_by = $author->getKey();
            }

            $target->save();

            return $target->refresh();
        }, 3);
    }

    public function lockConfiguration(): void
    {
        DB::table('evaluation_configuration')->where('id', 1)->lockForUpdate()->firstOrFail();
    }

    private function assertEditable(bool $active): void
    {
        if ($active && EvaluationCycle::query()->where('status', CycleStatus::Open)->sharedLock()->exists()) {
            throw ValidationException::withMessages([
                'template' => 'Há um ciclo aberto. Encerre os ciclos abertos para alterar questionários ativos ou prepare um modelo inativo.',
            ]);
        }
    }

    private function validateDestination(EvaluationTemplate $template): void
    {
        $newDestination = ! $template->exists || $template->isDirty(['job_title_id', 'department_id'])
            || ($template->isDirty('is_active') && $template->is_active);

        if (! $newDestination) {
            return;
        }

        if ($template->job_title_id !== null && JobTitle::query()->sharedLock()->find($template->job_title_id) === null) {
            throw ValidationException::withMessages(['job_title_id' => 'Selecione um cargo válido.']);
        }

        if ($template->department_id !== null && Department::query()
            ->whereKey($template->department_id)->sharedLock()->first() === null) {
            throw ValidationException::withMessages(['department_id' => 'Selecione um setor válido.']);
        }
    }

    private function ensureAvailable(EvaluationTemplate $template): void
    {
        $conflicting = EvaluationTemplate::query()
            ->where('active_job_scope', $template->job_title_id ?? 0)
            ->where('active_department_scope', $template->department_id ?? 0)
            ->when($template->exists, fn ($query) => $query->whereKeyNot($template->getKey()))
            ->lockForUpdate()
            ->first(['id']);

        if ($conflicting !== null) {
            $field = $template->job_title_id !== null ? 'job_title_id' : ($template->department_id !== null ? 'department_id' : 'template');
            throw ValidationException::withMessages([
                $field => 'Já existe um questionário ativo para este escopo.',
            ]);
        }
    }

    /** @param array<string, mixed> $data */
    public function saveQuestion(EvaluationTemplate $template, array $data, ?TemplateQuestion $question = null): TemplateQuestion
    {
        return $this->editQuestions($template, function (EvaluationTemplate $current) use ($data, $question): TemplateQuestion {
            $target = $question === null
                ? $current->questions()->make()
                : $current->questions()->findOrFail($question->getKey());
            $target->fill($data)->save();

            return $target->refresh();
        });
    }

    /** @param list<int> $ids
     * @return Collection<int, TemplateQuestion>
     */
    public function reorderQuestions(EvaluationTemplate $template, array $ids): Collection
    {
        return $this->editQuestions($template, function (EvaluationTemplate $current) use ($ids): Collection {
            $questions = $current->questions()->lockForUpdate()->get()->keyBy('id');

            if (count($ids) !== $questions->count() || array_diff($ids, $questions->keys()->all()) !== []) {
                throw ValidationException::withMessages([
                    'question_ids' => 'A lista de perguntas mudou. Atualize-a e tente ordenar novamente.',
                ]);
            }

            foreach ($ids as $position => $id) {
                $questions[$id]->update(['sort_order' => $position + 1]);
            }

            return $questions->values()->sortBy('sort_order')->values();
        });
    }

    /**
     * @template T
     *
     * @param  Closure(EvaluationTemplate): T  $callback
     * @return T
     */
    private function editQuestions(EvaluationTemplate $template, Closure $callback): mixed
    {
        return DB::transaction(function () use ($template, $callback): mixed {
            $this->lockConfiguration();
            $current = EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());
            $this->assertEditable($current->is_active);

            return $callback($current);
        }, 3);
    }
}
