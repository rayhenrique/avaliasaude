<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\EvaluationTemplate;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TemplateDuplicatorService
{
    public function __construct(private readonly TemplateManagementService $templates) {}

    public function duplicate(User $author, EvaluationTemplate $source, ?int $jobTitleId, ?int $departmentId, bool $active = true): EvaluationTemplate
    {
        return DB::transaction(function () use ($author, $source, $jobTitleId, $departmentId, $active): EvaluationTemplate {
            $this->templates->lockConfiguration();
            $source = EvaluationTemplate::query()->sharedLock()->findOrFail($source->getKey());
            $copy = $this->templates->save($author, [
                'title' => $source->title,
                'job_title_id' => $jobTitleId,
                'department_id' => $departmentId,
                'is_active' => $active,
            ]);
            $questions = $source->questions()->orderBy('sort_order')->orderBy('id')->sharedLock()->get();
            $copy->questions()->createMany($questions->map(fn ($question): array => $question->only([
                'question_text', 'helper_text', 'sort_order', 'is_active',
            ]))->all());

            return $copy->load(['questions' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')]);
        }, 3);
    }
}
