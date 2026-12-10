<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AdminAccountHistory;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * KF-14, KF-15, KF-17: Kelola akun Admin Instansi & Super Admin, riwayat akun, serta hak akses peran.
 */
class AdminAccountController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', '');

        $admins = User::query()
            ->whereIn('role', User::INTERNAL_ROLES)
            ->with('creator')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('username', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, User::INTERNAL_ROLES, true), fn ($q) => $q->where('role', $roleFilter))
            ->orderByDesc('role')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('superadmin.akun.index', compact('admins', 'search', 'roleFilter'));
    }

    public function create(): View
    {
        return view('superadmin.akun.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:4', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(User::INTERNAL_ROLES)],
            'password' => ['required', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'username.unique' => 'Username sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $actor = Auth::user();
        $admin = new User([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make($validated['password']),
            'created_by' => $actor->id,
        ]);
        $admin->assignAccess($validated['role'], $request->boolean('is_active', true));
        $admin->save();

        AdminAccountHistory::create([
            'target_user_id' => $admin->id,
            'actor_id' => $actor->id,
            'aksi' => 'dibuat',
            'perubahan' => [
                'name' => $admin->name,
                'username' => $admin->username,
                'role' => $admin->role,
                'is_active' => $admin->is_active,
            ],
            'keterangan' => "Akun {$admin->roleLabel()} ({$admin->username}) dibuat oleh {$actor->name}.",
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'admin_account.created',
            "Akun internal {$admin->roleLabel()} dengan username '{$admin->username}' dibuat.",
            $admin,
            ['username' => $admin->username, 'role' => $admin->role]
        );

        return redirect()
            ->route('superadmin.akun.index')
            ->with('success', "Akun '{$admin->username}' ({$admin->roleLabel()}) berhasil dibuat.");
    }

    public function edit(User $user): View
    {
        abort_unless($user->isAdmin(), 404);

        return view('superadmin.akun.edit', compact('user'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        if ($user->id === Auth::id() && ($request->filled('password') || $request->filled('password_confirmation'))) {
            return back()
                ->withInput($request->except(['password', 'password_confirmation']))
                ->withErrors([
                    'password' => 'Untuk mengubah password akun Anda sendiri, gunakan halaman Ubah password.',
                ]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'username' => ['required', 'string', 'min:4', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::in(User::INTERNAL_ROLES)],
            'password' => ['nullable', 'string', Password::min(8)->mixedCase()->numbers(), 'confirmed'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newIsActive = $request->boolean('is_active');
        $newRole = $validated['role'];

        if ($user->id === Auth::id() && !$newIsActive) {
            return back()->withInput()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        if ($this->wouldRemoveLastActiveSuperAdmin($user, $newRole, $newIsActive)) {
            return back()->withInput()->withErrors(['role' => 'Minimal harus ada satu akun Super Admin aktif di sistem.']);
        }

        $changes = [];
        if ($user->name !== $validated['name']) {
            $changes['name'] = ['dari' => $user->name, 'menjadi' => $validated['name']];
        }
        if ($user->username !== $validated['username']) {
            $changes['username'] = ['dari' => $user->username, 'menjadi' => $validated['username']];
        }
        if ($user->email !== ($validated['email'] ?? null)) {
            $changes['email'] = ['dari' => $user->email, 'menjadi' => $validated['email'] ?? null];
        }
        if ($user->role !== $newRole) {
            $changes['role'] = ['dari' => $user->role, 'menjadi' => $newRole];
        }
        if ($user->is_active !== $newIsActive) {
            $changes['is_active'] = ['dari' => $user->is_active, 'menjadi' => $newIsActive];
        }

        $passwordChanged = filled($validated['password'] ?? null);
        if ($passwordChanged) {
            $changes['password'] = 'diperbarui';
        }

        $user->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?? null,
        ]);
        $user->assignAccess($newRole, $newIsActive);

        if ($passwordChanged) {
            $user->password = Hash::make($validated['password']);
        }

        if ($passwordChanged || isset($changes['role']) || !$newIsActive) {
            $exceptSession = $user->id === Auth::id() ? $request->session()->getId() : null;
            $user->revokeSessions($exceptSession);
            if ($passwordChanged && $user->id === Auth::id()) {
                $request->session()->put('password_hash_web', $user->getAuthPassword());
            }
        } else {
            $user->save();
        }

        $aksi = match (true) {
            isset($changes['role']) => 'peran_diubah',
            $passwordChanged && count($changes) === 1 => 'password_direset',
            isset($changes['is_active']) && count($changes) === 1 => 'status_diubah',
            default => 'diperbarui',
        };

        $actor = Auth::user();
        AdminAccountHistory::create([
            'target_user_id' => $user->id,
            'actor_id' => $actor->id,
            'aksi' => $aksi,
            'perubahan' => $changes !== [] ? $changes : null,
            'keterangan' => "Akun '{$user->username}' diperbarui oleh {$actor->name}.",
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'admin_account.updated',
            "Akun admin '{$user->username}' diperbarui ({$aksi}).",
            $user,
            ['username' => $user->username, 'aksi' => $aksi, 'changes' => $changes]
        );

        return redirect()
            ->route('superadmin.akun.index')
            ->with('success', "Data akun '{$user->username}' berhasil diperbarui.");
    }

    public function histories(): View
    {
        $histories = AdminAccountHistory::query()
            ->with(['targetUser', 'actor'])
            ->latest('created_at')
            ->paginate(20);

        return view('superadmin.akun.riwayat', compact('histories'));
    }

    public function hakAkses(): View
    {
        $admins = User::query()
            ->whereIn('role', User::INTERNAL_ROLES)
            ->orderByDesc('role')
            ->orderBy('name')
            ->get();

        return view('superadmin.hak-akses.index', compact('admins'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isAdmin(), 404);

        $validated = $request->validate([
            'role' => ['required', Rule::in(User::INTERNAL_ROLES)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $newRole = $validated['role'];
        $newIsActive = $request->has('is_active') ? $request->boolean('is_active') : $user->is_active;

        if ($user->id === Auth::id() && !$newIsActive) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        if ($this->wouldRemoveLastActiveSuperAdmin($user, $newRole, $newIsActive)) {
            return back()->with('error', 'Perubahan ditolak: minimal harus tersisa satu akun Super Admin yang aktif.');
        }

        $oldRole = $user->role;
        $oldActive = $user->is_active;

        if ($oldRole === $newRole && $oldActive === $newIsActive) {
            return back()->with('success', 'Tidak ada perubahan hak akses pada akun tersebut.');
        }

        $user->assignAccess($newRole, $newIsActive);
        $user->revokeSessions($user->id === Auth::id() ? $request->session()->getId() : null);

        $actor = Auth::user();
        $changes = [];
        if ($oldRole !== $newRole) {
            $changes['role'] = ['dari' => $oldRole, 'menjadi' => $newRole];
        }
        if ($oldActive !== $newIsActive) {
            $changes['is_active'] = ['dari' => $oldActive, 'menjadi' => $newIsActive];
        }

        AdminAccountHistory::create([
            'target_user_id' => $user->id,
            'actor_id' => $actor->id,
            'aksi' => $oldRole !== $newRole ? 'peran_diubah' : 'status_diubah',
            'perubahan' => $changes,
            'keterangan' => "Hak akses '{$user->username}' diubah dari {$oldRole} ke {$newRole} oleh {$actor->name}.",
            'created_at' => now(),
        ]);

        AuditLogger::log(
            'admin_account.role_changed',
            "Hak akses akun '{$user->username}' diubah menjadi {$user->roleLabel()}" . ($newIsActive ? ' (Aktif).' : ' (Nonaktif).'),
            $user,
            ['username' => $user->username, 'changes' => $changes]
        );

        return back()->with('success', "Hak akses '{$user->username}' berhasil diperbarui.");
    }

    private function wouldRemoveLastActiveSuperAdmin(User $targetUser, string $newRole, bool $newIsActive): bool
    {
        if (!$targetUser->isSuperAdmin() || !$targetUser->is_active) {
            return false;
        }

        if ($newRole === User::ROLE_SUPER_ADMIN && $newIsActive) {
            return false;
        }

        $otherActiveSuperAdmins = User::query()
            ->where('role', User::ROLE_SUPER_ADMIN)
            ->where('is_active', true)
            ->whereKeyNot($targetUser->id)
            ->count();

        return $otherActiveSuperAdmins === 0;
    }
}
