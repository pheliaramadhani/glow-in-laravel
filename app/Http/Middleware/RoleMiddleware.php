<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        if (!in_array($user->role, $roles, true)) {
            return redirect($user->isPostinger() ? route('home')
                : ($user->isSpesialis() ? route('spesialis.dashboard')
                : route('admin.dashboard')));
        }

        return $next($request);
    }
}
