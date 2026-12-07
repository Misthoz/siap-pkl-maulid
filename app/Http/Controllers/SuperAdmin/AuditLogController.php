<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * KF-16: Audit Log aktivitas pengguna dan admin di sistem SIAP PKL.
 */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'actor_role' => ['nullable', Rule::in([User::ROLE_PESERTA, User::ROLE_ADMIN_INSTANSI, User::ROLE_SUPER_ADMIN])],
            'action' => ['nullable', 'string', 'max:100'],
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => [
                'nullable',
                'date',
                Rule::when($request->filled('tanggal_dari'), ['after_or_equal:tanggal_dari']),
            ],
        ], [
            'tanggal_dari.date' => 'Format tanggal awal audit log tidak valid.',
            'tanggal_sampai.date' => 'Format tanggal akhir audit log tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh lebih awal dari tanggal awal.',
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $actorRole = (string) ($validated['actor_role'] ?? '');
        $action = (string) ($validated['action'] ?? '');
        $tanggalDari = (string) ($validated['tanggal_dari'] ?? '');
        $tanggalSampai = (string) ($validated['tanggal_sampai'] ?? '');

        $logs = AuditLog::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('actor_name', 'like', "%{$search}%")
                        ->orWhere('action', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when(
                in_array($actorRole, [User::ROLE_PESERTA, User::ROLE_ADMIN_INSTANSI, User::ROLE_SUPER_ADMIN], true),
                fn ($q) => $q->where('actor_role', $actorRole)
            )
            ->when($action !== '', fn ($q) => $q->where('action', $action))
            ->when($tanggalDari !== '', fn ($q) => $q->whereDate('created_at', '>=', $tanggalDari))
            ->when($tanggalSampai !== '', fn ($q) => $q->whereDate('created_at', '<=', $tanggalSampai))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $availableActions = AuditLog::query()
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('superadmin.audit-log.index', compact(
            'logs',
            'availableActions',
            'search',
            'actorRole',
            'action',
            'tanggalDari',
            'tanggalSampai'
        ));
    }
}
