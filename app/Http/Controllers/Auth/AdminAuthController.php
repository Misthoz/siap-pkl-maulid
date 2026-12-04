<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * KF-01: Autentikasi terpisah untuk Admin Instansi dan Super Admin (username & password internal).
 */
class AdminAuthController extends Controller
{
    /**
     * Hash bcrypt dummy 60 karakter agar waktu verifikasi username tak dikenal setara.
     */
    private const DUMMY_PASSWORD_HASH = '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.admin-login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:60'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $userKey = 'admin-login:'.Str::lower($credentials['username']).'|'.$request->ip();
        $ipKey = 'admin-login-ip:'.$request->ip();

        if (RateLimiter::tooManyAttempts($userKey, 5) || RateLimiter::tooManyAttempts($ipKey, 15)) {
            $seconds = max(RateLimiter::availableIn($userKey), RateLimiter::availableIn($ipKey));

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => "Terlalu banyak percobaan login. Silakan coba lagi dalam {$seconds} detik."]);
        }

        $user = User::query()
            ->where('username', $credentials['username'])
            ->whereIn('role', User::INTERNAL_ROLES)
            ->first();

        $hashToVerify = ($user && $user->password) ? $user->password : self::DUMMY_PASSWORD_HASH;
        $passwordValid = Hash::check($credentials['password'], $hashToVerify) && $user && $user->password;

        if (!$passwordValid) {
            RateLimiter::hit($userKey, 60);
            RateLimiter::hit($ipKey, 60);

            AuditLogger::log(
                'auth.login_admin_failed',
                "Percobaan login internal gagal untuk username '{$credentials['username']}'.",
                $user,
                ['username' => $credentials['username']],
                $user
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password admin tidak valid.']);
        }

        if (!$user->is_active) {
            RateLimiter::hit($userKey, 60);
            RateLimiter::hit($ipKey, 60);

            AuditLogger::log(
                'auth.login_admin_inactive',
                "Percobaan login ditolak karena akun internal '{$user->username}' sedang nonaktif.",
                $user,
                ['username' => $user->username],
                $user
            );

            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password admin tidak valid.']);
        }

        RateLimiter::clear($userKey);
        RateLimiter::clear($ipKey);

        Auth::login($user, false);
        $request->session()->regenerate();

        AuditLogger::log(
            'auth.login_admin',
            "{$user->roleLabel()} ({$user->username}) masuk ke panel administrasi.",
            $user,
            ['username' => $user->username, 'role' => $user->role],
            $user
        );

        return redirect()
            ->intended(route('admin.dashboard'))
            ->with('success', "Berhasil masuk sebagai {$user->roleLabel()}.");
    }
}
