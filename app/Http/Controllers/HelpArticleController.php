<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\HelpArticleTargetRole;
use App\Enums\UserRole;
use App\Http\Requests\HelpArticleFilterRequest;
use App\Http\Requests\HelpArticleRequest;
use App\Models\HelpArticle;
use App\Policies\HelpArticlePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class HelpArticleController extends Controller
{
    public function index(HelpArticleFilterRequest $request, HelpArticlePolicy $policy): JsonResponse
    {
        return $this->list($request, HelpArticle::query()->where('is_published', true)
            ->whereIn('target_role', $policy->readableTargets($request->user())));
    }

    public function show(HelpArticle $article): JsonResponse
    {
        abort_unless($article->is_published && Gate::allows('view', $article), 404);

        return response()->json($article);
    }

    public function manage(HelpArticleFilterRequest $request): JsonResponse
    {
        return $this->list($request, HelpArticle::query()
            ->when($request->user()->role !== UserRole::Superadmin, fn ($query) => $query
                ->where('target_role', '!=', HelpArticleTargetRole::Gestao)));
    }

    public function manageShow(HelpArticle $article): JsonResponse
    {
        Gate::authorize('update', $article);

        return response()->json($article);
    }

    public function store(HelpArticleRequest $request): JsonResponse
    {
        $article = new HelpArticle($request->validated());
        $article->created_by = $request->user()->getKey();
        $article->save();

        return response()->json($article->refresh(), 201);
    }

    public function update(HelpArticleRequest $request, HelpArticle $article): JsonResponse
    {
        $article = DB::transaction(function () use ($request, $article): HelpArticle {
            $current = HelpArticle::query()->lockForUpdate()->findOrFail($article->getKey());
            Gate::authorize('update', $current);
            $current->update($request->validated());

            return $current;
        }, 3);

        return response()->json($article);
    }

    /** @param Builder<HelpArticle> $query */
    private function list(HelpArticleFilterRequest $request, Builder $query): JsonResponse
    {
        foreach ($request->safe()->only(['category', 'target_role']) as $field => $value) {
            $query->where($field, $value);
        }

        if (filled($term = $request->validated('search'))) {
            $query->where(fn ($query) => $query->whereLike('title', '%'.$term.'%')
                ->orWhereLike('content', '%'.$term.'%'));
        }

        return response()->json($query->orderBy('sort_order')->orderBy('title')->orderBy('id')->paginate()->withQueryString());
    }
}
