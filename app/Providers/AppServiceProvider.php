<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Policies\UserApprovalPolicy;
use App\View\Composers\ReleaseNoticeComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::policy(User::class, UserApprovalPolicy::class);
        View::composer(['landing', 'layouts.app'], ReleaseNoticeComposer::class);

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.hash('sha256', $account.'|'.$request->ip())),
            ];
        });

        RateLimiter::for('coordinator-registration', fn (Request $request): Limit => Limit::perMinute(10)->by($request->ip()));
    }
}
