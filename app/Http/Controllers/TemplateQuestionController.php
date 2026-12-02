<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TemplateQuestionRequest;
use App\Models\EvaluationTemplate;
use App\Models\TemplateQuestion;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TemplateQuestionController extends Controller
{
    public function index(EvaluationTemplate $template): JsonResponse
    {
        Gate::authorize('view', $template);

        return response()->json($template->questions()->orderBy('sort_order')->orderBy('id')->paginate());
    }

    public function show(EvaluationTemplate $template, TemplateQuestion $question): JsonResponse
    {
        Gate::authorize('view', $template);

        return response()->json($question);
    }

    public function store(TemplateQuestionRequest $request, EvaluationTemplate $template): JsonResponse
    {
        $question = DB::transaction(function () use ($request, $template): TemplateQuestion {
            $current = EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());

            return $current->questions()->create($request->validated());
        }, 3);

        return response()->json($question->refresh(), 201);
    }

    public function reorder(TemplateQuestionRequest $request, EvaluationTemplate $template): JsonResponse
    {
        $ordered = DB::transaction(function () use ($request, $template) {
            $current = EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());
            $questions = $current->questions()->lockForUpdate()->get()->keyBy('id');
            $ids = array_map('intval', $request->validated('question_ids'));

            if (count($ids) !== $questions->count() || array_diff($ids, $questions->keys()->all()) !== []) {
                throw ValidationException::withMessages([
                    'question_ids' => 'A lista de perguntas mudou. Atualize-a e tente ordenar novamente.',
                ]);
            }

            foreach ($ids as $position => $id) {
                $questions[$id]->update(['sort_order' => $position + 1]);
            }

            return $questions->values()->sortBy('sort_order')->values();
        }, 3);

        return response()->json($ordered);
    }

    public function update(TemplateQuestionRequest $request, EvaluationTemplate $template, TemplateQuestion $question): JsonResponse
    {
        $question = DB::transaction(function () use ($request, $template, $question): TemplateQuestion {
            $current = EvaluationTemplate::query()->lockForUpdate()->findOrFail($template->getKey());
            $question = $current->questions()->findOrFail($question->getKey());
            $question->update($request->validated());

            return $question;
        }, 3);

        return response()->json($question);
    }
}
