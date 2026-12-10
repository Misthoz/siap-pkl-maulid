<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKelompok;
use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Services\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * KF-02, KF-03, KF-04, KF-05, KF-06: Pendaftaran PKL peserta & riwayat pengajuan.
 */
class PengajuanController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $pengajuans = Pengajuan::query()
            ->where('user_id', $user->id)
            ->with(['bidang', 'anggotaKelompoks', 'berkasPengajuans'])
            ->latest()
            ->get();

        $stats = [
            'total' => $pengajuans->count(),
            'diterima' => $pengajuans->where('status', Pengajuan::STATUS_DITERIMA)->count(),
            'menunggu' => $pengajuans->where('status', Pengajuan::STATUS_MENUNGGU)->count(),
            'perlu_revisi' => $pengajuans->filter(fn (Pengajuan $p) => $p->needsRevision())->count(),
            'ditolak' => $pengajuans->where('status', Pengajuan::STATUS_DITOLAK)->count(),
            'dibatalkan' => $pengajuans->where('status', Pengajuan::STATUS_DIBATALKAN)->count(),
        ];

        return view('peserta.riwayat.index', compact('pengajuans', 'stats'));
    }

    public function create(Request $request): View
    {
        $bidangs = Bidang::query()
            ->where('is_active', true)
            ->withPesertaCounts()
            ->orderBy('nama')
            ->get();

        $selectedBidangId = $request->integer('bidang_id') ?: null;
        $pendingPengajuan = Pengajuan::query()
            ->where('user_id', Auth::id())
            ->where('status', Pengajuan::STATUS_MENUNGGU)
            ->latest()
            ->first();

        return view('peserta.pengajuan.create', [
            'bidangs' => $bidangs,
            'selectedBidangId' => $selectedBidangId,
            'pendingPengajuan' => $pendingPengajuan,
            'user' => Auth::user(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $normalizePhone = static fn (?string $phone): ?string => $phone !== null && trim($phone) !== ''
            ? preg_replace('/[\s\-\(\)]+/', '', trim($phone))
            : null;

        $filteredAnggota = collect($request->input('anggota', []))
            ->filter(fn ($row) => is_array($row) && (
                filled($row['nama'] ?? null)
                || filled($row['nomor_induk'] ?? null)
                || filled($row['jurusan'] ?? null)
                || filled($row['no_hp'] ?? null)
            ))
            ->map(function (array $row) use ($normalizePhone) {
                $row['nomor_induk'] = trim((string) ($row['nomor_induk'] ?? ''));
                $row['no_hp'] = $normalizePhone($row['no_hp'] ?? null);

                return $row;
            })
            ->values()
            ->all();

        $request->merge([
            'nomor_induk' => trim((string) $request->input('nomor_induk', '')),
            'no_hp' => $normalizePhone($request->input('no_hp')),
            'anggota' => $filteredAnggota,
        ]);

        $maxStartDate = now()->addMonthsNoOverflow(6)->toDateString();

        $validated = $request->validate([
            'bidang_id' => ['required', 'integer', Rule::exists('bidangs', 'id')],
            'nama_ketua' => ['required', 'string', 'max:150'],
            'email_ketua' => ['required', 'email', 'max:150'],
            'jenjang' => ['required', Rule::in([Pengajuan::JENJANG_SMK, Pengajuan::JENJANG_MAHASISWA])],
            'asal_instansi' => ['required', 'string', 'max:200'],
            'jurusan' => ['required', 'string', 'max:150'],
            'nomor_induk' => ['required', 'string', 'max:60'],
            'no_hp' => ['required', 'string', 'max:30', 'regex:/^(\+62|62|0)[0-9]{8,14}$/'],
            'tanggal_mulai' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.$maxStartDate],
            'tanggal_selesai' => ['required', 'date', 'after:tanggal_mulai'],
            'catatan_pendaftar' => ['nullable', 'string', 'max:1000'],
            'anggota' => ['nullable', 'array', 'max:10'],
            'anggota.*.nama' => ['required', 'string', 'max:150'],
            'anggota.*.nomor_induk' => ['required', 'string', 'max:60'],
            'anggota.*.jurusan' => ['nullable', 'string', 'max:150'],
            'anggota.*.no_hp' => ['nullable', 'string', 'max:30', 'regex:/^(\+62|62|0)[0-9]{8,14}$/'],
            'surat_pengantar' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'proposal_cv' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'kartu_identitas' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'bidang_id.required' => 'Silakan pilih bidang penempatan PKL.',
            'no_hp.regex' => 'Format nomor HP tidak valid (gunakan awalan 0, 62, atau +62 diikuti 8-14 digit angka).',
            'tanggal_mulai.after_or_equal' => 'Tanggal mulai PKL minimal hari ini atau setelahnya.',
            'tanggal_mulai.before_or_equal' => 'Tanggal mulai PKL maksimal 6 bulan dari hari ini.',
            'tanggal_selesai.after' => 'Tanggal selesai PKL harus setelah tanggal mulai.',
            'anggota.*.nama.required' => 'Nama lengkap anggota kelompok wajib diisi.',
            'anggota.*.nomor_induk.required' => 'NIS / NIM anggota kelompok wajib diisi.',
            'anggota.*.no_hp.regex' => 'Format nomor HP anggota kelompok tidak valid.',
            'surat_pengantar.required' => 'Surat Pengantar resmi dari sekolah/kampus wajib diunggah.',
            'surat_pengantar.mimes' => 'Berkas harus berformat PDF, JPG, JPEG, atau PNG.',
            'surat_pengantar.max' => 'Ukuran setiap berkas maksimal 5 MB.',
            'proposal_cv.mimes' => 'Proposal / CV harus berformat PDF, JPG, JPEG, atau PNG.',
            'proposal_cv.max' => 'Ukuran Proposal / CV maksimal 5 MB.',
            'kartu_identitas.mimes' => 'Kartu Identitas harus berformat PDF, JPG, JPEG, atau PNG.',
            'kartu_identitas.max' => 'Ukuran Kartu Identitas maksimal 5 MB.',
        ]);

        $mulai = Carbon::parse($validated['tanggal_mulai'])->startOfDay();
        $selesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();

        if ($mulai->diffInDays($selesai) + 1 < 7) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Durasi PKL minimal 7 hari kalender.',
            ]);
        }

        if ($selesai->gt($mulai->copy()->addMonthsNoOverflow(6))) {
            throw ValidationException::withMessages([
                'tanggal_selesai' => 'Durasi PKL maksimal 6 bulan dari tanggal mulai.',
            ]);
        }

        $user = Auth::user();
        $anggotaList = $validated['anggota'] ?? [];
        $jumlahPeserta = 1 + count($anggotaList);

        $allNims = collect([$validated['nomor_induk']])
            ->merge(collect($anggotaList)->pluck('nomor_induk'))
            ->map(fn (string $nim) => mb_strtolower(trim($nim)));

        if ($allNims->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages([
                'nomor_induk' => 'NIS / NIM ketua dan seluruh anggota kelompok tidak boleh duplikat.',
            ]);
        }

        $fileFields = [
            'surat_pengantar' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'proposal_cv' => BerkasPengajuan::JENIS_PROPOSAL_CV,
            'kartu_identitas' => BerkasPengajuan::JENIS_KARTU_IDENTITAS,
        ];

        $validatedFiles = [];
        foreach ($fileFields as $field => $jenis) {
            /** @var UploadedFile|null $file */
            $file = $request->file($field);
            if (! $file) {
                continue;
            }

            $detectedMime = BerkasPengajuan::detectUploadedMimeType($file);
            if (! BerkasPengajuan::isSafeInlineMime($detectedMime)) {
                throw ValidationException::withMessages([
                    $field => 'Isi berkas tidak sesuai dengan format PDF, JPG, atau PNG yang diizinkan.',
                ]);
            }

            $validatedFiles[] = [
                'jenis' => $jenis,
                'file' => $file,
                'mime' => $detectedMime,
            ];
        }

        $storedPaths = [];

        try {
            $pengajuan = DB::transaction(function () use ($validated, $user, $anggotaList, $jumlahPeserta, $allNims, $mulai, $selesai, $validatedFiles, &$storedPaths) {
                if (Pengajuan::query()->where('user_id', $user->id)->where('status', Pengajuan::STATUS_MENUNGGU)->exists()) {
                    throw ValidationException::withMessages([
                        'pengajuan' => 'Anda masih memiliki pengajuan yang menunggu verifikasi. Tunggu keputusan admin atau batalkan pengajuan tersebut sebelum mengirim pengajuan baru.',
                    ]);
                }

                $duplicateNim = $this->findActiveDuplicateNomorInduk($allNims->all(), $mulai, $selesai);
                if ($duplicateNim !== null) {
                    throw ValidationException::withMessages([
                        'nomor_induk' => "NIS / NIM {$duplicateNim} sudah terdaftar pada pengajuan yang sedang menunggu verifikasi atau periode PKL aktif.",
                    ]);
                }

                $bidang = Bidang::query()->whereKey($validated['bidang_id'])->lockForUpdate()->firstOrFail();

                if (! $bidang->is_active) {
                    throw ValidationException::withMessages([
                        'bidang_id' => 'Bidang yang dipilih sedang tidak aktif menerima pengajuan PKL.',
                    ]);
                }

                $sisaKuota = $bidang->freshSisaKuota();
                if ($sisaKuota < $jumlahPeserta) {
                    throw ValidationException::withMessages([
                        'bidang_id' => "Sisa kuota pada {$bidang->nama} saat ini ({$sisaKuota} peserta) tidak mencukupi untuk {$jumlahPeserta} peserta. Silakan pilih bidang lain atau sesuaikan jumlah anggota.",
                    ]);
                }

                $pengajuan = Pengajuan::create([
                    'kode_pengajuan' => Pengajuan::generateKode(),
                    'user_id' => $user->id,
                    'bidang_id' => $bidang->id,
                    'nama_ketua' => $validated['nama_ketua'],
                    'email_ketua' => $validated['email_ketua'],
                    'jenjang' => $validated['jenjang'],
                    'asal_instansi' => $validated['asal_instansi'],
                    'jurusan' => $validated['jurusan'],
                    'nomor_induk' => $validated['nomor_induk'],
                    'no_hp' => $validated['no_hp'],
                    'tanggal_mulai' => $validated['tanggal_mulai'],
                    'tanggal_selesai' => $validated['tanggal_selesai'],
                    'status' => Pengajuan::STATUS_MENUNGGU,
                    'catatan_pendaftar' => $validated['catatan_pendaftar'] ?? null,
                ]);

                foreach ($anggotaList as $anggota) {
                    AnggotaKelompok::create([
                        'pengajuan_id' => $pengajuan->id,
                        'nama' => $anggota['nama'],
                        'nomor_induk' => $anggota['nomor_induk'],
                        'jurusan' => $anggota['jurusan'] ?? $validated['jurusan'],
                        'no_hp' => $anggota['no_hp'] ?? null,
                    ]);
                }

                foreach ($validatedFiles as $item) {
                    /** @var UploadedFile $file */
                    $file = $item['file'];
                    $storedPath = $file->store("berkas/{$pengajuan->id}", 'local');
                    $storedPaths[] = $storedPath;

                    BerkasPengajuan::create([
                        'pengajuan_id' => $pengajuan->id,
                        'jenis_berkas' => $item['jenis'],
                        'nama_asli' => $file->getClientOriginalName(),
                        'path' => $storedPath,
                        'mime_type' => $item['mime'],
                        'ukuran_byte' => (int) $file->getSize(),
                        'status_verifikasi' => BerkasPengajuan::STATUS_MENUNGGU,
                    ]);
                }

                AuditLogger::log(
                    'pengajuan.created',
                    "Pengajuan {$pengajuan->kode_pengajuan} dikirim oleh {$pengajuan->nama_ketua} ({$pengajuan->asal_instansi}) untuk {$bidang->nama} ({$jumlahPeserta} peserta).",
                    $pengajuan,
                    [
                        'kode_pengajuan' => $pengajuan->kode_pengajuan,
                        'bidang_id' => $bidang->id,
                        'bidang_nama' => $bidang->nama,
                        'jumlah_peserta' => $jumlahPeserta,
                    ],
                    $user
                );

                return $pengajuan;
            });
        } catch (\Throwable $exception) {
            if ($storedPaths !== []) {
                Storage::disk('local')->delete($storedPaths);
            }

            throw $exception;
        }

        return redirect()
            ->route('peserta.riwayat.show', $pengajuan)
            ->with('success', "Pengajuan PKL {$pengajuan->kode_pengajuan} berhasil dikirim dan sedang menunggu pemeriksaan admin.");
    }

    public function show(Pengajuan $pengajuan): View
    {
        abort_if($pengajuan->user_id !== Auth::id(), 404, 'Pengajuan tidak ditemukan.');

        $pengajuan->load(['bidang', 'processor', 'anggotaKelompoks', 'berkasPengajuans']);

        return view('peserta.riwayat.show', compact('pengajuan'));
    }

    public function replaceBerkas(Request $request, Pengajuan $pengajuan, BerkasPengajuan $berkas): RedirectResponse
    {
        abort_unless(
            $pengajuan->user_id === Auth::id() && $berkas->pengajuan_id === $pengajuan->id,
            404,
            'Berkas pengajuan tidak ditemukan.'
        );

        if (! $pengajuan->canReplaceBerkas($berkas)) {
            return back()->with('error', 'Berkas ini tidak dapat diunggah ulang karena pengajuan sudah diproses atau berkas sudah valid.');
        }

        $request->validate([
            'berkas_baru' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'berkas_baru.required' => 'Pilih file pengganti terlebih dahulu.',
            'berkas_baru.mimes' => 'Berkas pengganti harus berformat PDF, JPG, JPEG, atau PNG.',
            'berkas_baru.max' => 'Ukuran berkas pengganti maksimal 5 MB.',
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('berkas_baru');
        $detectedMime = BerkasPengajuan::detectUploadedMimeType($file);

        if (! BerkasPengajuan::isSafeInlineMime($detectedMime)) {
            throw ValidationException::withMessages([
                'berkas_baru' => 'Isi berkas pengganti tidak sesuai dengan format PDF, JPG, atau PNG yang diizinkan.',
            ]);
        }

        $oldPath = $berkas->path;
        $newPath = $file->store("berkas/{$pengajuan->id}", 'local');

        try {
            DB::transaction(function () use ($pengajuan, $berkas, $file, $detectedMime, $newPath) {
                $lockedPengajuan = Pengajuan::query()->whereKey($pengajuan->id)->lockForUpdate()->firstOrFail();
                $lockedBerkas = BerkasPengajuan::query()->whereKey($berkas->id)->lockForUpdate()->firstOrFail();

                if (! $lockedPengajuan->canReplaceBerkas($lockedBerkas)) {
                    throw ValidationException::withMessages([
                        'berkas_baru' => 'Status berkas atau pengajuan telah berubah sehingga unggah ulang tidak dapat dilanjutkan.',
                    ]);
                }

                $previousStatus = $lockedBerkas->status_verifikasi;

                $lockedBerkas->update([
                    'nama_asli' => $file->getClientOriginalName(),
                    'path' => $newPath,
                    'mime_type' => $detectedMime,
                    'ukuran_byte' => (int) $file->getSize(),
                    'status_verifikasi' => BerkasPengajuan::STATUS_MENUNGGU,
                ]);

                AuditLogger::log(
                    'berkas.replaced',
                    "Peserta mengunggah ulang berkas {$lockedBerkas->jenisLabel()} ({$lockedBerkas->nama_asli}) pada pengajuan {$lockedPengajuan->kode_pengajuan}.",
                    $lockedBerkas,
                    [
                        'pengajuan_kode' => $lockedPengajuan->kode_pengajuan,
                        'jenis_berkas' => $lockedBerkas->jenis_berkas,
                        'previous_status' => $previousStatus,
                    ],
                    Auth::user()
                );
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($newPath);

            throw $exception;
        }

        if ($oldPath !== '' && $oldPath !== $newPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return back()->with('success', "Berkas {$berkas->jenisLabel()} berhasil diperbarui dan menunggu pemeriksaan admin.");
    }

    public function cancel(Pengajuan $pengajuan): RedirectResponse
    {
        abort_if($pengajuan->user_id !== Auth::id(), 404, 'Pengajuan tidak ditemukan.');

        DB::transaction(function () use ($pengajuan) {
            $lockedPengajuan = Pengajuan::query()
                ->whereKey($pengajuan->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedPengajuan->canBeCancelledByPeserta()) {
                throw ValidationException::withMessages([
                    'pengajuan' => 'Hanya pengajuan berstatus Menunggu Verifikasi yang dapat dibatalkan.',
                ]);
            }

            $lockedPengajuan->update([
                'status' => Pengajuan::STATUS_DIBATALKAN,
                'diproses_oleh' => Auth::id(),
                'diproses_pada' => now(),
            ]);

            AuditLogger::log(
                'pengajuan.cancelled',
                "Peserta membatalkan pengajuan {$lockedPengajuan->kode_pengajuan}.",
                $lockedPengajuan,
                [
                    'kode_pengajuan' => $lockedPengajuan->kode_pengajuan,
                ],
                Auth::user()
            );
        });

        return redirect()
            ->route('peserta.riwayat.show', $pengajuan)
            ->with('success', "Pengajuan {$pengajuan->kode_pengajuan} berhasil dibatalkan.");
    }

    /**
     * @param  array<int, string>  $normalizedNims
     */
    private function findActiveDuplicateNomorInduk(array $normalizedNims, Carbon $mulai, Carbon $selesai): ?string
    {
        if ($normalizedNims === []) {
            return null;
        }

        $activeScope = function ($query) use ($mulai, $selesai) {
            $query->where('status', Pengajuan::STATUS_MENUNGGU)
                ->orWhere(function ($q) use ($mulai, $selesai) {
                    $q->where('status', Pengajuan::STATUS_DITERIMA)
                        ->whereDate('tanggal_selesai', '>=', today()->toDateString())
                        ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
                        ->whereDate('tanggal_selesai', '>=', $mulai->toDateString());
                });
        };

        $ketuaMatch = Pengajuan::query()
            ->whereIn(DB::raw('LOWER(TRIM(nomor_induk))'), $normalizedNims)
            ->where($activeScope)
            ->value('nomor_induk');

        if ($ketuaMatch !== null) {
            return (string) $ketuaMatch;
        }

        $anggotaMatch = AnggotaKelompok::query()
            ->whereIn(DB::raw('LOWER(TRIM(nomor_induk))'), $normalizedNims)
            ->whereHas('pengajuan', $activeScope)
            ->value('nomor_induk');

        return $anggotaMatch !== null ? (string) $anggotaMatch : null;
    }
}
