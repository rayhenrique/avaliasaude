<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\EvaluationTemplateRequest;
use App\Models\EvaluationTemplate;
use App\Services\TemplateDuplicatorService;
use App\Services\TemplateManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class EvaluationTemplateController extends Controller
{
    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', EvaluationTemplate::class);

        return response()->json(EvaluationTemplate::query()
            ->with(['jobTitle:id,name', 'department:id,name'])->withCount('questions')
            ->orderBy('title')->orderBy('id')->paginate());
    }

    public function show(EvaluationTemplate $template): JsonResponse
    {
        Gate::authorize('view', $template);

        return response()->json($template->load([
            'jobTitle:id,name', 'department:id,name', 'questions' => fn ($query) => $query->orderBy('sort_order')->orderBy('id'),
        ]));
    }

    public function store(EvaluationTemplateRequest $request, TemplateManagementService $service): JsonResponse
    {
        return response()->json($service->save($request->user(), $request->validated()), 201);
    }

    public function update(EvaluationTemplateRequest $request, EvaluationTemplate $template, TemplateManagementService $service): JsonResponse
    {
        return response()->json($service->save($request->user(), $request->validated(), $template));
    }

    public function duplicate(EvaluationTemplateRequest $request, EvaluationTemplate $template, TemplateDuplicatorService $service): JsonResponse
    {
        $department = $request->validated('department_id');
        $job = $request->validated('job_title_id');

        return response()->json($service->duplicate(
            $request->user(),
            $template,
            $job === null ? null : (int) $job,
            $department === null ? null : (int) $department,
            $request->boolean('is_active', true),
        ), 201);
    }
}
