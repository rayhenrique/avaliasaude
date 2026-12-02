<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Models\SystemRelease;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReleaseNoticeComposer
{
    public function compose(View $view): void
    {
        $latest = null;
        $unread = null;
        $panel = $view->name() === 'layouts.app';

        // The public portal is available before the database has been migrated.
        if ($panel || Schema::hasTable('system_releases')) {
            $published = SystemRelease::query()->where('is_published', true)
                ->orderByDesc('published_at')->orderByDesc('id');
            $latest = (clone $published)->first(['id', 'version', 'title', 'summary', 'changes', 'published_at']);

            if ($panel && $latest !== null && ($user = request()->user()) !== null) {
                $unread = SystemRelease::query()->where('is_published', true)
                    ->whereDoesntHave('reads', fn ($query) => $query->where('user_id', $user->getKey()))
                    ->orderBy('published_at')->orderBy('id')
                    ->first(['id', 'version', 'title', 'summary', 'changes', 'published_at']);
            }
        }

        $view->with(['latestRelease' => $latest, 'unreadRelease' => $unread]);
    }
}
