<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminAccountHistory;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Halaman ganti password mandiri bagi akun Admin Instansi dan Super Admin.
 */
class AdminPasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        /** @var \App\Models\User $user */
        $user = $request->user();
        $user->password = Hash::make($validated['password']);
        $user->revokeSessions($request->session()->getId());

        $request->session()->put('password_hash_web', $user->getAuthPassword());
        $request->session()->regenerate();

        AdminAccountHistory::create([
            'target_user_id' => $user->id,
            'actor_id' => $user->id,
            'aksi' => 'password_diubah_mandiri',
            'perubahan' => ['password' => 'diperbarui oleh pemilik akun'],
            'keterangan' => "Akun '{$user->username}' mengganti password secara mandiri.",
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'admin_account.password_changed',
            "Akun {$user->roleLabel()} '{$user->username}' mengubah password secara mandiri.",
            $user,
            ['username' => $user->username]
        );

        return redirect()
            ->route('admin.password.edit')
            ->with('success', 'Password Anda berhasil diperbarui dan sesi pada perangkat lain telah diakhiri.');
    }
}
