<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            abort(401, 'Authentication required.');
        }

        $role = (string) Auth::user()->role;

        if (! in_array($role, ['admin', 'ops'], true)) {
            abort(403, 'Admin access denied.');
        }

        return $next($request);
    }
}
