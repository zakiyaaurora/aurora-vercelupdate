<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Contoh pemakaian: middleware('role:OWNER,ADMIN')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        $role = $user?->profile?->role;

        if (! $role || ! in_array($role, $roles, true)) {
            abort(403, 'not_authorized');
        }

        return $next($request);
    }
}
