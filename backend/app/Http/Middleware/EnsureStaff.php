<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->newQuery()->whereKey($user->getKey())->value('role') !== 'staff') {
            abort(403);
        }

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken && ! $token->can('staff:access')) {
            abort(403);
        }

        return $next($request);
    }
}
