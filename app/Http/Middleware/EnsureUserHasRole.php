<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Only let the request through if the user has the required role.
     *
     * Example in routes: ->middleware('role:librarian')
     */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();

        // Not logged in, or wrong role → block with "403 Forbidden"
        if (! $user || $user->role !== $role) {
            abort(403, 'You do not have permission to view this page.');
        }

        // Correct role → open the page
        return $next($request);
    }
}