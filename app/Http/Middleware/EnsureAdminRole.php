<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
{
    /**
     * Allow the request only when the authenticated admin has one of the given roles.
     *
     * Usage: ->middleware('admin.role:admin')
     *        ->middleware('admin.role:admin,project-manager')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $admin = $request->user('admin');

        if (! $admin) {
            abort(403);
        }

        // Admins always have full access unless a stricter check is requested.
        if (! $admin->hasRole(...$roles)) {
            abort(403, 'You do not have permission to access this section.');
        }

        return $next($request);
    }
}
