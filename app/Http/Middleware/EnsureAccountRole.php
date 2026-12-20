<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountRole
{
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        $authorized = $user && $user->role === $role;

        if ($authorized && $role === 'cleaner') {
            $authorized = $user->cleaner && $user->cleaner->is_active;
        }

        if (! $authorized) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Akses tidak diizinkan.'], 403);
            }

            abort(403);
        }

        return $next($request);
    }
}
