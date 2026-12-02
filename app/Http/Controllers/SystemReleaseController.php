<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SystemRelease;
use App\Models\UserReleaseRead;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class SystemReleaseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', SystemRelease::class);

        return response()->json(SystemRelease::query()->where('is_published', true)
            ->select(['id', 'version', 'title', 'summary', 'is_published', 'published_at'])
            ->withExists(['reads as read' => fn ($query) => $query->where('user_id', $request->user()->getKey())])
            ->orderByDesc('published_at')->orderByDesc('id')->paginate());
    }

    public function show(Request $request, SystemRelease $release): JsonResponse
    {
        Gate::authorize('view', $release);

        return response()->json($release->loadExists([
            'reads as read' => fn ($query) => $query->where('user_id', $request->user()->getKey()),
        ]));
    }

    public function markRead(Request $request, SystemRelease $release): Response|JsonResponse
    {
        abort_unless($release->is_published, 404);
        Gate::authorize('view', $release);

        UserReleaseRead::query()->upsert([
            'user_id' => $request->user()->getKey(),
            'system_release_id' => $release->getKey(),
            'read_at' => now(),
        ], ['user_id', 'system_release_id'], ['user_id']);

        if ($request->boolean('next')) {
            return response()->json(['has_unread' => SystemRelease::query()->unreadBy($request->user())->exists()]);
        }

        return response()->noContent();
    }
}
