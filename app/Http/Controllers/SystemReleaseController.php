<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\SystemReleaseRequest;
use App\Models\SystemRelease;
use App\Models\UserReleaseRead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SystemReleaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SystemRelease::class);

        return response()->json(SystemRelease::query()->where('is_published', true)
            ->withExists(['reads as read' => fn ($query) => $query->where('user_id', $request->user()->getKey())])
            ->orderByDesc('published_at')->orderByDesc('id')->paginate());
    }

    public function show(SystemRelease $release): JsonResponse
    {
        Gate::authorize('view', $release);

        return response()->json($release);
    }

    public function manage(): JsonResponse
    {
        Gate::authorize('create', SystemRelease::class);

        return response()->json(SystemRelease::query()->orderByDesc('id')->paginate());
    }

    public function store(SystemReleaseRequest $request): JsonResponse
    {
        $release = new SystemRelease($request->validated());
        $release->created_by = $request->user()->getKey();
        $release->save();

        return response()->json($release->refresh(), 201);
    }

    public function update(SystemReleaseRequest $request, SystemRelease $release): JsonResponse
    {
        $release->update($request->validated());

        return response()->json($release);
    }

    public function publish(SystemRelease $release): JsonResponse
    {
        Gate::authorize('publish', $release);

        $release = DB::transaction(function () use ($release): SystemRelease {
            $current = SystemRelease::query()->lockForUpdate()->findOrFail($release->getKey());
            if (! $current->is_published) {
                $current->update(['is_published' => true, 'published_at' => now()]);
            }

            return $current;
        }, 3);

        return response()->json($release);
    }

    public function markRead(Request $request, SystemRelease $release): Response
    {
        abort_unless($release->is_published, 404);
        Gate::authorize('view', $release);

        UserReleaseRead::query()->upsert([
            'user_id' => $request->user()->getKey(),
            'system_release_id' => $release->getKey(),
            'read_at' => now(),
        ], ['user_id', 'system_release_id'], ['user_id']);

        return response()->noContent();
    }
}
