<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Bidang;
use App\Models\Pengajuan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * KF-07, KF-08, dan ringkasan KF-12: Dashboard Admin Instansi dan Super Admin.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        $bidangs = Bidang::query()
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        $statusSummary = DB::table('pengajuans')
            ->leftJoin('anggota_kelompoks', 'anggota_kelompoks.pengajuan_id', '=', 'pengajuans.id')
            ->groupBy('pengajuans.status')
            ->selectRaw('pengajuans.status, COUNT(DISTINCT pengajuans.id) as total_pengajuan, COUNT(anggota_kelompoks.id) as total_anggota')
            ->get()
            ->keyBy('status');

        $pengajuanCount = fn (string $status): int => (int) ($statusSummary->get($status)?->total_pengajuan ?? 0);
        $pesertaCount = fn (string $status): int => (int) ($statusSummary->get($status)?->total_pengajuan ?? 0)
            + (int) ($statusSummary->get($status)?->total_anggota ?? 0);

        $stats = [
            'peserta_diterima' => $pesertaCount(Pengajuan::STATUS_DITERIMA),
            'peserta_menunggu' => $pesertaCount(Pengajuan::STATUS_MENUNGGU),
            'peserta_ditolak' => $pesertaCount(Pengajuan::STATUS_DITOLAK),
            'pengajuan_diterima' => $pengajuanCount(Pengajuan::STATUS_DITERIMA),
            'pengajuan_menunggu' => $pengajuanCount(Pengajuan::STATUS_MENUNGGU),
            'pengajuan_ditolak' => $pengajuanCount(Pengajuan::STATUS_DITOLAK),
            'total_pengajuan' => (int) $statusSummary->sum('total_pengajuan'),
            'total_kuota' => (int) $bidangs->where('is_active', true)->sum('kuota'),
            'sisa_kuota' => (int) $bidangs->where('is_active', true)->sum(fn (Bidang $b) => $b->sisaKuota()),
        ];

        $pendingPengajuans = Pengajuan::query()
            ->where('status', Pengajuan::STATUS_MENUNGGU)
            ->with(['bidang', 'anggotaKelompoks', 'berkasPengajuans'])
            ->latest()
            ->limit(6)
            ->get();

        $recentActivities = Auth::user()->isSuperAdmin()
            ? AuditLog::query()->latest('created_at')->limit(8)->get()
            : collect();

        return view('admin.dashboard', compact('bidangs', 'stats', 'pendingPengajuans', 'recentActivities'));
    }
}
