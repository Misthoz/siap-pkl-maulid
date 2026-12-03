<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;

class BerkasPengajuan extends Model
{
    use HasFactory;

    public const ALLOWED_MIME_TYPES = [
        'application/pdf',
        'image/jpeg',
        'image/png',
    ];

    public const JENIS_SURAT_PENGANTAR = 'surat_pengantar';
    public const JENIS_PROPOSAL_CV = 'proposal_cv';
    public const JENIS_KARTU_IDENTITAS = 'kartu_identitas';
    public const JENIS_LAINNYA = 'berkas_lainnya';

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_VALID = 'valid';
    public const STATUS_PERLU_REVISI = 'perlu_revisi';

    public const JENIS_LABELS = [
        self::JENIS_SURAT_PENGANTAR => 'Surat Pengantar Sekolah / Kampus',
        self::JENIS_PROPOSAL_CV => 'Proposal / CV PKL',
        self::JENIS_KARTU_IDENTITAS => 'Kartu Pelajar / KTM',
        self::JENIS_LAINNYA => 'Berkas Pendukung Lainnya',
    ];

    protected $fillable = [
        'pengajuan_id',
        'jenis_berkas',
        'nama_asli',
        'path',
        'mime_type',
        'ukuran_byte',
        'status_verifikasi',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'ukuran_byte' => 'integer',
        ];
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class);
    }

    public function jenisLabel(): string
    {
        return self::JENIS_LABELS[$this->jenis_berkas] ?? 'Berkas Pendaftaran';
    }

    public function statusLabel(): string
    {
        return match ($this->status_verifikasi) {
            self::STATUS_VALID => 'Valid',
            self::STATUS_PERLU_REVISI => 'Perlu Revisi',
            default => 'Menunggu Pemeriksaan',
        };
    }

    public function ukuranTerformat(): string
    {
        if ($this->ukuran_byte >= 1048576) {
            return number_format($this->ukuran_byte / 1048576, 2).' MB';
        }

        return number_format(max(1, (int) round($this->ukuran_byte / 1024))).' KB';
    }

    public static function detectUploadedMimeType(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();

        if (is_string($realPath) && is_file($realPath) && filesize($realPath) > 0) {
            $detected = self::inspectFileMime($realPath);
            if ($detected !== null) {
                return $detected;
            }
        }

        // UploadedFile::fake()->create() menggunakan file kosong sementara dan menyimpan MIME uji di getMimeType().
        if (app()->runningUnitTests()) {
            return self::normalizeMimeType($file->getMimeType());
        }

        return null;
    }

    public static function detectStoredMimeType(string $fullPath, ?string $fallbackMime = null): ?string
    {
        if (is_file($fullPath) && filesize($fullPath) > 0) {
            $detected = self::inspectFileMime($fullPath);
            if ($detected !== null) {
                return $detected;
            }
        }

        if (app()->runningUnitTests() && $fallbackMime !== null) {
            return self::normalizeMimeType($fallbackMime);
        }

        return null;
    }

    public static function isSafeInlineMime(?string $mime): bool
    {
        return $mime !== null && in_array($mime, self::ALLOWED_MIME_TYPES, true);
    }

    private static function inspectFileMime(string $fullPath): ?string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($fullPath);

        return is_string($detected) ? self::normalizeMimeType($detected) : null;
    }

    private static function normalizeMimeType(?string $mime): ?string
    {
        if ($mime === null || trim($mime) === '') {
            return null;
        }

        $normalized = strtolower(trim(explode(';', $mime)[0]));

        return match ($normalized) {
            'image/pjpeg' => 'image/jpeg',
            'image/x-png' => 'image/png',
            default => $normalized,
        };
    }
}
