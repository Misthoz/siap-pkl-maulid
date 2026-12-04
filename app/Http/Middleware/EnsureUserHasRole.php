<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * KF-01: Memastikan peran pengguna terautentikasi di sisi server sesuai hak akses rute.
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            $loginRoute = ($request->is('admin') || $request->is('admin/*'))
                ? 'admin.login'
                : 'login';

            return redirect()->route($loginRoute);
        }

        if (!$user->is_active) {
            return EnsureAccountIsActive::terminateInactiveSession($request, $user);
        }

        if (!in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk membuka halaman ini.');
        }

        return $next($request);
    }
}
