<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * KF-09, KF-10, penerimaan peserta, dan pemindahan peserta antarbidang sesuai kapasitas.
 */
class PengajuanController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');
        $bidangId = $request->integer('bidang_id');
        $jenjang = (string) $request->query('jenjang', '');

        $pengajuans = Pengajuan::query()
            ->with(['bidang', 'anggotaKelompoks', 'berkasPengajuans', 'processor'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('kode_pengajuan', 'like', "%{$search}%")
                        ->orWhere('nama_ketua', 'like', "%{$search}%")
                        ->orWhere('asal_instansi', 'like', "%{$search}%")
                        ->orWhere('jurusan', 'like', "%{$search}%")
                        ->orWhere('nomor_induk', 'like', "%{$search}%");
                });
            })
            ->when($status === BerkasPengajuan::STATUS_PERLU_REVISI, function ($q) {
                $q->where('status', Pengajuan::STATUS_MENUNGGU)
                    ->whereHas('berkasPengajuans', fn ($b) => $b->where('status_verifikasi', BerkasPengajuan::STATUS_PERLU_REVISI));
            })
            ->when($status !== BerkasPengajuan::STATUS_PERLU_REVISI && in_array($status, Pengajuan::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when($bidangId > 0, fn ($q) => $q->where('bidang_id', $bidangId))
            ->when(in_array($jenjang, [Pengajuan::JENJANG_SMK, Pengajuan::JENJANG_MAHASISWA], true), fn ($q) => $q->where('jenjang', $jenjang))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $bidangs = Bidang::query()->orderBy('nama')->get();

        return view('admin.pengajuan.index', compact('pengajuans', 'bidangs', 'search', 'status', 'bidangId', 'jenjang'));
    }

    public function show(Pengajuan $pengajuan): View
    {
        $pengajuan->load(['user', 'bidang', 'processor', 'anggotaKelompoks', 'berkasPengajuans']);

        $bidangs = Bidang::query()
            ->where('is_active', true)
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        return view('admin.pengajuan.show', compact('pengajuan', 'bidangs'));
    }

    public function updateStatus(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Pengajuan::ADMIN_DECISION_STATUSES)],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'status.required' => 'Status penerimaan wajib dipilih.',
            'status.in' => 'Status penerimaan tidak valid.',
        ]);

        DB::transaction(function () use ($pengajuan, $validated) {
            $lockedPengajuan = Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->with(['bidang', 'anggotaKelompoks', 'berkasPengajuans'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPengajuan->isDibatalkan()) {
                throw ValidationException::withMessages([
                    'status' => 'Pengajuan yang telah dibatalkan oleh peserta tidak dapat diproses lagi.',
                ]);
            }

            $bidang = Bidang::query()
                ->whereKey($lockedPengajuan->bidang_id)
                ->lockForUpdate()
                ->firstOrFail();

            $jumlahPeserta = $lockedPengajuan->jumlahPeserta();
            $oldStatus = $lockedPengajuan->status;
            $newStatus = $validated['status'];
            $catatanInput = trim((string) ($validated['catatan_admin'] ?? ''));

            if ($newStatus === Pengajuan::STATUS_DITERIMA) {
                $suratPengantar = $lockedPengajuan->berkasPengajuans
                    ->firstWhere('jenis_berkas', BerkasPengajuan::JENIS_SURAT_PENGANTAR);

                if (! $suratPengantar || $suratPengantar->status_verifikasi !== BerkasPengajuan::STATUS_VALID) {
                    throw ValidationException::withMessages([
                        'status' => 'Surat Pengantar wajib diperiksa dan berstatus Valid sebelum pengajuan dapat diterima.',
                    ]);
                }

                if ($lockedPengajuan->berkasPengajuans->contains('status_verifikasi', BerkasPengajuan::STATUS_PERLU_REVISI)) {
                    throw ValidationException::withMessages([
                        'status' => 'Masih ada berkas berstatus Perlu Revisi. Tunggu peserta mengunggah ulang berkas sebelum menerima pengajuan.',
                    ]);
                }

                if (! $bidang->hasCapacityFor($jumlahPeserta, $lockedPengajuan->id)) {
                    $sisa = $bidang->freshSisaKuota($lockedPengajuan->id);
                    throw ValidationException::withMessages([
                        'status' => "Kuota {$bidang->nama} tidak mencukupi (sisa {$sisa} peserta, dibutuhkan {$jumlahPeserta} peserta). Pindahkan peserta ke bidang lain atau tambah kuota bidang terlebih dahulu.",
                    ]);
                }
            }

            if ($newStatus === Pengajuan::STATUS_DITOLAK && $catatanInput === '') {
                throw ValidationException::withMessages([
                    'catatan_admin' => 'Alasan penolakan wajib diisi pada kolom catatan keputusan admin.',
                ]);
            }

            $lockedPengajuan->update([
                'status' => $newStatus,
                'catatan_admin' => $catatanInput !== '' ? $catatanInput : $lockedPengajuan->catatan_admin,
                'diproses_oleh' => Auth::id(),
                'diproses_pada' => now(),
            ]);

            AuditLogger::log(
                'pengajuan.status_updated',
                "Status pengajuan {$lockedPengajuan->kode_pengajuan} ({$lockedPengajuan->nama_ketua}) diubah dari '{$oldStatus}' menjadi '{$newStatus}' pada {$bidang->nama}.",
                $lockedPengajuan,
                [
                    'kode_pengajuan' => $lockedPengajuan->kode_pengajuan,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'bidang_nama' => $bidang->nama,
                    'jumlah_peserta' => $jumlahPeserta,
                ]
            );
        });

        return back()->with('success', 'Status penerimaan peserta berhasil diperbarui.');
    }

    public function moveBidang(Request $request, Pengajuan $pengajuan): RedirectResponse
    {
        $validated = $request->validate([
            'bidang_id' => ['required', 'integer', Rule::exists('bidangs', 'id')],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'bidang_id.required' => 'Bidang tujuan wajib dipilih.',
        ]);

        DB::transaction(function () use ($pengajuan, $validated) {
            $lockedPengajuan = Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->with(['bidang', 'anggotaKelompoks'])
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($lockedPengajuan->status, [Pengajuan::STATUS_DITOLAK, Pengajuan::STATUS_DIBATALKAN], true)) {
                throw ValidationException::withMessages([
                    'bidang_id' => 'Pengajuan yang sudah ditolak atau dibatalkan tidak dapat dipindahkan ke bidang lain.',
                ]);
            }

            $targetBidang = Bidang::query()
                ->whereKey($validated['bidang_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if ($targetBidang->id === $lockedPengajuan->bidang_id) {
                throw ValidationException::withMessages([
                    'bidang_id' => 'Peserta sudah terdaftar pada bidang tersebut.',
                ]);
            }

            if (! $targetBidang->is_active) {
                throw ValidationException::withMessages([
                    'bidang_id' => 'Bidang tujuan sedang tidak aktif.',
                ]);
            }

            $jumlahPeserta = $lockedPengajuan->jumlahPeserta();
            if (! $targetBidang->hasCapacityFor($jumlahPeserta, $lockedPengajuan->id)) {
                $sisa = $targetBidang->freshSisaKuota($lockedPengajuan->id);
                throw ValidationException::withMessages([
                    'bidang_id' => "Kapasitas {$targetBidang->nama} tidak mencukupi untuk pemindahan (sisa kuota {$sisa} peserta, dibutuhkan {$jumlahPeserta} peserta).",
                ]);
            }

            $oldBidangNama = $lockedPengajuan->bidang->nama;

            $lockedPengajuan->update([
                'bidang_id' => $targetBidang->id,
                'catatan_admin' => filled($validated['catatan_admin'] ?? null)
                    ? trim((string) $validated['catatan_admin'])
                    : $lockedPengajuan->catatan_admin,
                'diproses_oleh' => Auth::id(),
                'diproses_pada' => now(),
            ]);

            AuditLogger::log(
                'pengajuan.bidang_moved',
                "Pengajuan {$lockedPengajuan->kode_pengajuan} ({$jumlahPeserta} peserta) dipindahkan dari {$oldBidangNama} ke {$targetBidang->nama}.",
                $lockedPengajuan,
                [
                    'kode_pengajuan' => $lockedPengajuan->kode_pengajuan,
                    'from_bidang' => $oldBidangNama,
                    'to_bidang' => $targetBidang->nama,
                    'jumlah_peserta' => $jumlahPeserta,
                ]
            );
        });

        return back()->with('success', 'Peserta berhasil dipindahkan ke bidang tujuan.');
    }

    public function verifyBerkas(Request $request, BerkasPengajuan $berkas): RedirectResponse
    {
        $validated = $request->validate([
            'status_verifikasi' => [
                'required',
                Rule::in([
                    BerkasPengajuan::STATUS_MENUNGGU,
                    BerkasPengajuan::STATUS_VALID,
                    BerkasPengajuan::STATUS_PERLU_REVISI,
                ]),
            ],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $berkas->loadMissing('pengajuan');

        if ($berkas->pengajuan->isDibatalkan()) {
            throw ValidationException::withMessages([
                'status_verifikasi' => 'Berkas pada pengajuan yang telah dibatalkan tidak dapat diperiksa.',
            ]);
        }

        $oldStatus = $berkas->status_verifikasi;
        $incomingNote = trim((string) ($validated['catatan_admin'] ?? ''));
        $finalNote = $incomingNote !== '' ? $incomingNote : $berkas->catatan_admin;

        if ($validated['status_verifikasi'] === BerkasPengajuan::STATUS_PERLU_REVISI && trim((string) $finalNote) === '') {
            throw ValidationException::withMessages([
                'catatan_admin' => 'Catatan pemeriksaan wajib diisi jika berkas ditandai Perlu Revisi.',
            ]);
        }

        $berkas->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'catatan_admin' => $finalNote,
        ]);

        AuditLogger::log(
            'berkas.verified',
            "Berkas {$berkas->nama_asli} ({$berkas->pengajuan->kode_pengajuan}) diperiksa: {$oldStatus} -> {$berkas->status_verifikasi}.",
            $berkas,
            [
                'pengajuan_kode' => $berkas->pengajuan->kode_pengajuan,
                'jenis_berkas' => $berkas->jenis_berkas,
                'old_status' => $oldStatus,
                'new_status' => $berkas->status_verifikasi,
            ]
        );

        return back()->with('success', "Status pemeriksaan berkas '{$berkas->nama_asli}' diperbarui.");
    }
}
