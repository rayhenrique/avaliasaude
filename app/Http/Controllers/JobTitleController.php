<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\DirectorySearchRequest;
use App\Http\Requests\JobTitleRequest;
use App\Models\JobTitle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class JobTitleController extends Controller
{
    public function index(DirectorySearchRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', JobTitle::class);

        return response()->json(JobTitle::query()
            ->when(filled($term = $request->validated('search')), fn ($query) => $query->whereLike('name', '%'.$term.'%'))
            ->orderBy('name')->orderBy('id')->paginate()->withQueryString());
    }

    public function show(JobTitle $jobTitle): JsonResponse
    {
        Gate::authorize('view', $jobTitle);

        return response()->json($jobTitle);
    }

    public function store(JobTitleRequest $request): JsonResponse
    {
        return response()->json(JobTitle::query()->create($request->validated())->refresh(), 201);
    }

    public function update(JobTitleRequest $request, JobTitle $jobTitle): JsonResponse
    {
        $jobTitle->update($request->validated());

        return response()->json($jobTitle->refresh());
    }

    public function destroy(JobTitle $jobTitle): Response
    {
        Gate::authorize('delete', $jobTitle);
        $jobTitle->delete();

        return response()->noContent();
    }
}
