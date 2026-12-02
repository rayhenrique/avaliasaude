<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->hasApprovedAccess()) {
            return $next($request);
        }

        return $request->expectsJson()
            ? response()->json(['message' => 'Seu acesso ao painel ainda não foi aprovado.'], 403)
            : redirect()->route('approval.status');
    }
}
