<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictLeaderAccess {
    public function handle(Request $request, Closure $next): Response {
        if (
            $request->user()?->isLeader() &&
            !$request->is('/') &&
            !$request->routeIs(
                'dashboard',
                'leader.dashboard',
                'profile',
                'profile.update',
                'profile.password',
                'theme.update',
                'public.guide.show',
                'logout',
            )
        ) {
            abort(403, 'Pimpinan hanya memiliki akses dashboard dan profil.');
        }

        return $next($request);
    }
}
