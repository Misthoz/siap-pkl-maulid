<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan Super Admin: jumlah pengajuan, status penerimaan, peserta per bidang, dan periode pengajuan.
 */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $pengajuans = $this->filteredQuery($filters)->get();
        $bidangs = Bidang::query()
            ->when($filters['bidang_id'] > 0, fn ($q) => $q->whereKey($filters['bidang_id']))
            ->orderBy('nama')
            ->get();

        $allBidangs = Bidang::query()->orderBy('nama')->get();

        $summary = $this->buildSummary($filters);
        $perBidang = $this->buildPerBidang($bidangs, $filters);

        return view('superadmin.laporan.index', compact('pengajuans', 'allBidangs', 'summary', 'perBidang', 'filters'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $pengajuans = $this->filteredQuery($filters)->get();
        $filename = 'laporan-siap-pkl-'.now()->format('Y-m-d').'.csv';

        AuditLogger::log(
            'laporan.exported',
            "Mengekspor laporan CSV ({$pengajuans->count()} baris) dengan berkas {$filename}.",
            null,
            [
                'filename' => $filename,
                'total_rows' => $pengajuans->count(),
                'filters' => $filters,
            ],
            $request->user()
        );

        return response()->streamDownload(function () use ($pengajuans) {
            $handle = fopen('php://output', 'w');
            // UTF-8 BOM so Microsoft Excel reads Indonesian characters properly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, [
                'Kode Pengajuan',
                'Tanggal Pengajuan',
                'Nama Ketua/Pendaftar',
                'Jenjang',
                'Asal Instansi',
                'Jurusan',
                'Bidang Penempatan',
                'Jumlah Peserta',
                'Tanggal Mulai PKL',
                'Tanggal Selesai PKL',
                'Status Penerimaan',
                'Diproses Oleh',
            ]);

            foreach ($pengajuans as $item) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($item->kode_pengajuan),
                    $this->sanitizeCsvCell($item->created_at?->format('Y-m-d H:i')),
                    $this->sanitizeCsvCell($item->nama_ketua),
                    $this->sanitizeCsvCell($item->jenjang),
                    $this->sanitizeCsvCell($item->asal_instansi),
                    $this->sanitizeCsvCell($item->jurusan),
                    $this->sanitizeCsvCell($item->bidang?->nama ?? '-'),
                    $item->jumlahPeserta(),
                    $this->sanitizeCsvCell($item->tanggal_mulai?->format('Y-m-d')),
                    $this->sanitizeCsvCell($item->tanggal_selesai?->format('Y-m-d')),
                    $this->sanitizeCsvCell($item->statusLabel()),
                    $this->sanitizeCsvCell($item->processor?->name ?? '-'),
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $string = (string) ($value ?? '');

        if ($string === '') {
            return '';
        }

        $trimmedLeading = ltrim($string, " \t\r\n\0\x0B");
        if (
            in_array($string[0], ['=', '+', '-', '@', "\t", "\r"], true)
            || ($trimmedLeading !== '' && in_array($trimmedLeading[0], ['=', '+', '-', '@', "\t", "\r"], true))
        ) {
            return "'".$string;
        }

        return $string;
    }

    /**
     * @return array{tanggal_dari: string, tanggal_sampai: string, bidang_id: int, status: string}
     */
    private function extractFilters(Request $request): array
    {
        $validated = $request->validate([
            'tanggal_dari' => ['nullable', 'date'],
            'tanggal_sampai' => [
                'nullable',
                'date',
                Rule::when($request->filled('tanggal_dari'), ['after_or_equal:tanggal_dari']),
            ],
            'bidang_id' => ['nullable', 'integer', 'min:0'],
            'status' => ['nullable', Rule::in(Pengajuan::STATUSES)],
        ], [
            'tanggal_dari.date' => 'Format tanggal awal laporan tidak valid.',
            'tanggal_sampai.date' => 'Format tanggal akhir laporan tidak valid.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir laporan tidak boleh lebih awal dari tanggal awal.',
            'status.in' => 'Status laporan tidak valid.',
        ]);

        return [
            'tanggal_dari' => (string) ($validated['tanggal_dari'] ?? ''),
            'tanggal_sampai' => (string) ($validated['tanggal_sampai'] ?? ''),
            'bidang_id' => (int) ($validated['bidang_id'] ?? 0),
            'status' => (string) ($validated['status'] ?? ''),
        ];
    }

    /**
     * @param  array{tanggal_dari: string, tanggal_sampai: string, bidang_id: int, status: string}  $filters
     */
    private function filteredQuery(array $filters): Builder
    {
        return Pengajuan::query()
            ->with(['bidang', 'processor'])
            ->withCount('anggotaKelompoks')
            ->when($filters['tanggal_dari'] !== '', fn ($q) => $q->whereDate('created_at', '>=', $filters['tanggal_dari']))
            ->when($filters['tanggal_sampai'] !== '', fn ($q) => $q->whereDate('created_at', '<=', $filters['tanggal_sampai']))
            ->when($filters['bidang_id'] > 0, fn ($q) => $q->where('bidang_id', $filters['bidang_id']))
            ->when(in_array($filters['status'], Pengajuan::STATUSES, true), fn ($q) => $q->where('status', $filters['status']))
            ->latest();
    }

    /**
     * @param  array{tanggal_dari: string, tanggal_sampai: string, bidang_id: int, status: string}  $filters
     */
    private function filteredAggregateQuery(array $filters): QueryBuilder
    {
        return DB::table('pengajuans')
            ->leftJoin('anggota_kelompoks', 'anggota_kelompoks.pengajuan_id', '=', 'pengajuans.id')
            ->when($filters['tanggal_dari'] !== '', fn ($q) => $q->whereDate('pengajuans.created_at', '>=', $filters['tanggal_dari']))
            ->when($filters['tanggal_sampai'] !== '', fn ($q) => $q->whereDate('pengajuans.created_at', '<=', $filters['tanggal_sampai']))
            ->when($filters['bidang_id'] > 0, fn ($q) => $q->where('pengajuans.bidang_id', $filters['bidang_id']))
            ->when(in_array($filters['status'], Pengajuan::STATUSES, true), fn ($q) => $q->where('pengajuans.status', $filters['status']));
    }

    /**
     * @param  array{tanggal_dari: string, tanggal_sampai: string, bidang_id: int, status: string}  $filters
     * @return array<string, int>
     */
    private function buildSummary(array $filters): array
    {
        $grouped = $this->filteredAggregateQuery($filters)
            ->groupBy('pengajuans.status')
            ->selectRaw('pengajuans.status, COUNT(DISTINCT pengajuans.id) as total_pengajuan, COUNT(anggota_kelompoks.id) as total_anggota')
            ->get()
            ->keyBy('status');

        $pengajuanCount = fn (string $status): int => (int) ($grouped->get($status)?->total_pengajuan ?? 0);
        $pesertaCount = fn (string $status): int => (int) ($grouped->get($status)?->total_pengajuan ?? 0)
            + (int) ($grouped->get($status)?->total_anggota ?? 0);

        $totalPengajuan = (int) $grouped->sum('total_pengajuan');
        $totalAnggota = (int) $grouped->sum('total_anggota');

        return [
            'total_pengajuan' => $totalPengajuan,
            'total_peserta' => $totalPengajuan + $totalAnggota,
            'diterima_pengajuan' => $pengajuanCount(Pengajuan::STATUS_DITERIMA),
            'diterima_peserta' => $pesertaCount(Pengajuan::STATUS_DITERIMA),
            'menunggu_pengajuan' => $pengajuanCount(Pengajuan::STATUS_MENUNGGU),
            'menunggu_peserta' => $pesertaCount(Pengajuan::STATUS_MENUNGGU),
            'ditolak_pengajuan' => $pengajuanCount(Pengajuan::STATUS_DITOLAK),
            'ditolak_peserta' => $pesertaCount(Pengajuan::STATUS_DITOLAK),
        ];
    }

    /**
     * @param  Collection<int, Bidang>  $bidangs
     * @param  array{tanggal_dari: string, tanggal_sampai: string, bidang_id: int, status: string}  $filters
     * @return Collection<int, array<string, mixed>>
     */
    private function buildPerBidang(Collection $bidangs, array $filters): Collection
    {
        $rows = $this->filteredAggregateQuery($filters)
            ->groupBy('pengajuans.bidang_id', 'pengajuans.status')
            ->selectRaw('pengajuans.bidang_id, pengajuans.status, COUNT(DISTINCT pengajuans.id) as total_pengajuan, COUNT(anggota_kelompoks.id) as total_anggota')
            ->get();

        $byBidang = $rows->groupBy('bidang_id');

        return $bidangs->map(function (Bidang $bidang) use ($byBidang) {
            $bidangRows = $byBidang->get($bidang->id, collect())->keyBy('status');

            $pesertaFor = fn (string $status): int => (int) ($bidangRows->get($status)?->total_pengajuan ?? 0)
                + (int) ($bidangRows->get($status)?->total_anggota ?? 0);

            $totalPengajuan = (int) $bidangRows->sum('total_pengajuan');
            $totalAnggota = (int) $bidangRows->sum('total_anggota');

            return [
                'bidang' => $bidang,
                'total_pengajuan' => $totalPengajuan,
                'total_peserta' => $totalPengajuan + $totalAnggota,
                'peserta_diterima' => $pesertaFor(Pengajuan::STATUS_DITERIMA),
                'peserta_menunggu' => $pesertaFor(Pengajuan::STATUS_MENUNGGU),
                'peserta_ditolak' => $pesertaFor(Pengajuan::STATUS_DITOLAK),
            ];
        });
    }
}
