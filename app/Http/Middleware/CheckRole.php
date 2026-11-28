<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Usage: ->middleware('role:admin') or ->middleware('role:admin,moderator')
     * Unauthenticated users are sent to /admin/login; a logged-in user whose
     * role is not in the list gets a 403.
     *
     * Note: the `role` column on users is added by Agent A (BUILD_SPEC).
     * Until then $user->role is null and is treated as 'admin' so the seeded
     * demo admin can log in; once the column exists its value is respected.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! auth()->check()) {
            return redirect()->route('admin.login');
        }

        if ($roles === []) {
            return $next($request);
        }

        $user = auth()->user();
        $role = $user->role ?? 'admin';

        if (! in_array($role, $roles, true)) {
            abort(403, 'এই পাতাটি দেখার অনুমতি আপনার নেই।');
        }

        return $next($request);
    }
}
