<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

/**
 * KF-01: Autentikasi khusus Peserta PKL melalui Google OAuth.
 */
class PesertaAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isPeserta()) {
            return redirect()->route('peserta.bidang.index');
        }

        $googleConfigured = filled(config('services.google.client_id'))
            && filled(config('services.google.client_secret'));

        return view('auth.peserta-login', compact('googleConfigured'));
    }

    public function redirectToGoogle(): RedirectResponse
    {
        if (
            !app()->runningUnitTests()
            && (blank(config('services.google.client_id')) || blank(config('services.google.client_secret')))
        ) {
            return redirect()
                ->route('login')
                ->with('error', 'Konfigurasi Google OAuth (GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET) belum diisi di file .env.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            return redirect()
                ->route('login')
                ->with('error', 'Login Google dibatalkan atau gagal diproses. Silakan coba kembali.');
        }

        $email = $googleUser->getEmail();
        $googleId = (string) $googleUser->getId();
        $rawClaims = is_array($googleUser->user ?? null) ? $googleUser->user : [];
        $emailVerified = $rawClaims['email_verified'] ?? true;

        if (blank($email) || blank($googleId) || $emailVerified !== true) {
            return redirect()
                ->route('login')
                ->with('error', 'Akun Google Anda tidak menyediakan alamat email terverifikasi yang valid.');
        }

        $existingUser = User::query()->where('google_id', $googleId)->first()
            ?? User::query()->where('email', $email)->first();

        if ($existingUser && !$existingUser->isPeserta()) {
            AuditLogger::log(
                'auth.login_google_rejected',
                "Percobaan login Google ditolak untuk akun internal ({$existingUser->username}).",
                $existingUser,
                ['email' => $email],
                $existingUser
            );

            return redirect()
                ->route('admin.login')
                ->with('error', 'Akun Admin Instansi dan Super Admin wajib login melalui halaman login internal menggunakan username dan password.');
        }

        if ($existingUser && filled($existingUser->google_id) && $existingUser->google_id !== $googleId) {
            AuditLogger::log(
                'auth.login_google_conflict',
                "Konflik google_id pada percobaan login email {$email}.",
                $existingUser,
                ['email' => $email],
                $existingUser
            );

            return redirect()
                ->route('login')
                ->with('error', 'Email tersebut sudah terhubung dengan akun Google lain. Hubungi admin apabila ada perubahan akun.');
        }

        if ($existingUser && !$existingUser->is_active) {
            return redirect()
                ->route('login')
                ->with('error', 'Akun peserta Anda sedang dinonaktifkan.');
        }

        $user = $existingUser ?? new User();
        $user->fill([
            'name' => $googleUser->getName() ?: $googleUser->getNickname() ?: 'Peserta PKL',
            'email' => $email,
            'google_id' => $googleId,
            'avatar' => $googleUser->getAvatar(),
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);
        $user->assignAccess(User::ROLE_PESERTA, true);
        $user->save();

        Auth::login($user, true);
        $request->session()->regenerate();

        AuditLogger::log(
            'auth.login_google',
            "Peserta {$user->name} ({$user->email}) berhasil login dengan Google.",
            $user,
            ['email' => $user->email],
            $user
        );

        return redirect()
            ->intended(route('peserta.bidang.index'))
            ->with('success', "Selamat datang, {$user->name}!");
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;

        if ($user) {
            AuditLogger::log(
                'auth.logout',
                "{$user->roleLabel()} {$user->name} keluar dari aplikasi.",
                $user,
                [],
                $user
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route($isAdmin ? 'admin.login' : 'login')
            ->with('success', 'Anda telah keluar dari sesi aplikasi.');
    }
}
