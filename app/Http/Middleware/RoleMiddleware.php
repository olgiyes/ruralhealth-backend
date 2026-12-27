<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = auth('api')->user();

        if (!$user || $user->account_status !== 'ACTIVE') {
            return response()->json(['error' => 'Unauthorized or account not active'], 401);
        }

        if (!in_array($user->role, $roles, true)) {
            return response()->json(['error' => 'Forbidden: insufficient role'], 403);
        }

        return $next($request);
    }
}