<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatas berbasis role: ->middleware('role:admin') atau 'role:admin,kasir'.
 *
 * Ini lapis kedua. Lapis utamanya tetap Gate/Policy berbasis permission —
 * middleware ini hanya untuk route yang memang khusus satu role.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Anda harus masuk terlebih dahulu.');
        }

        if (! $user->is_active) {
            abort(403, 'Akun Anda sedang dinonaktifkan.');
        }

        if (! $user->hasRole(...$roles)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
