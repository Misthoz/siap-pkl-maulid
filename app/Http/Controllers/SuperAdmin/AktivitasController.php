<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * KF-12: Dashboard aktivitas terbaru pengguna (Peserta) dan Admin Instansi.
 */
class AktivitasController extends Controller
{
    public function index(Request $request): View
    {
        $role = (string) $request->query('role', '');

        $activities = AuditLog::query()
            ->when(
                in_array($role, [User::ROLE_PESERTA, User::ROLE_ADMIN_INSTANSI, User::ROLE_SUPER_ADMIN], true),
                fn ($q) => $q->where('actor_role', $role)
            )
            ->latest('created_at')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'hari_ini' => AuditLog::query()->whereDate('created_at', today())->count(),
            'aktivitas_peserta' => AuditLog::query()->where('actor_role', User::ROLE_PESERTA)->count(),
            'aktivitas_admin_instansi' => AuditLog::query()->where('actor_role', User::ROLE_ADMIN_INSTANSI)->count(),
            'aktivitas_super_admin' => AuditLog::query()->where('actor_role', User::ROLE_SUPER_ADMIN)->count(),
        ];

        return view('superadmin.aktivitas.index', compact('activities', 'summary', 'role'));
    }
}
