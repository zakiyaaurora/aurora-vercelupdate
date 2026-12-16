<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Contoh pemakaian: middleware('permission:users.manage')
     * Peta role ada di config/aurora.php -> permissions.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();
        $role = $user?->profile?->role;

        // Kunci permission mengandung titik ("users.manage"), jadi ambil peta
        // utuh dulu — config("a.b.c") akan salah baca karena memecah titiknya.
        $allowed = config('aurora.permissions', [])[$permission] ?? [];

        if (! $role || ! in_array($role, $allowed, true)) {
            abort(403, 'not_authorized');
        }

        return $next($request);
    }
}
