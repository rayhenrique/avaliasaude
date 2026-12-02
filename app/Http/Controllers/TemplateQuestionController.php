<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\TemplateQuestionRequest;
use App\Models\EvaluationTemplate;
use App\Models\TemplateQuestion;
use App\Services\TemplateManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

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

    public function store(TemplateQuestionRequest $request, EvaluationTemplate $template, TemplateManagementService $service): JsonResponse
    {
        return response()->json($service->saveQuestion($template, $request->validated()), 201);
    }

    public function reorder(TemplateQuestionRequest $request, EvaluationTemplate $template, TemplateManagementService $service): JsonResponse
    {
        return response()->json($service->reorderQuestions($template, array_map('intval', $request->validated('question_ids'))));
    }

    public function update(TemplateQuestionRequest $request, EvaluationTemplate $template, TemplateQuestion $question, TemplateManagementService $service): JsonResponse
    {
        return response()->json($service->saveQuestion($template, $request->validated(), $question));
    }
}
