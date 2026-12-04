<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memastikan akun pengguna yang terautentikasi masih berstatus aktif di sisi server.
 */
class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->is_active) {
            return self::terminateInactiveSession($request, $user);
        }

        return $next($request);
    }

    public static function terminateInactiveSession(Request $request, User $user): RedirectResponse
    {
        $isAdmin = $user->isAdmin();

        Auth::logout();
        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()
            ->route($isAdmin ? 'admin.login' : 'login')
            ->with('error', 'Akun Anda sedang dinonaktifkan. Silakan hubungi Super Admin Disperkim.');
    }
}
