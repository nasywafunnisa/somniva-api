<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi rute hanya untuk akun admin yang masih aktif.
 * Dipasang bersama `auth:sanctum` (alias: `admin`).
 */
class PastikanAdmin
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->peran !== 'admin' || ! $user->aktif) {
            return response()->json(['message' => 'Akses khusus admin.'], 403);
        }

        return $next($request);
    }
}
