<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Pengajuan extends Model
{
    use HasFactory;

    public const STATUS_MENUNGGU = 'menunggu';
    public const STATUS_DITERIMA = 'diterima';
    public const STATUS_DITOLAK = 'ditolak';
    public const STATUS_DIBATALKAN = 'dibatalkan';

    public const STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DITERIMA,
        self::STATUS_DITOLAK,
        self::STATUS_DIBATALKAN,
    ];

    public const ADMIN_DECISION_STATUSES = [
        self::STATUS_MENUNGGU,
        self::STATUS_DITERIMA,
        self::STATUS_DITOLAK,
    ];

    public const JENJANG_SMK = 'SMK';
    public const JENJANG_MAHASISWA = 'Mahasiswa';

    protected $fillable = [
        'kode_pengajuan',
        'user_id',
        'bidang_id',
        'nama_ketua',
        'email_ketua',
        'jenjang',
        'asal_instansi',
        'jurusan',
        'nomor_induk',
        'no_hp',
        'tanggal_mulai',
        'tanggal_selesai',
        'status',
        'catatan_pendaftar',
        'catatan_admin',
        'diproses_oleh',
        'diproses_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai' => 'date',
            'tanggal_selesai' => 'date',
            'diproses_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diproses_oleh');
    }

    public function anggotaKelompoks(): HasMany
    {
        return $this->hasMany(AnggotaKelompok::class);
    }

    public function berkasPengajuans(): HasMany
    {
        return $this->hasMany(BerkasPengajuan::class);
    }

    public function jumlahPeserta(): int
    {
        if (array_key_exists('anggota_kelompoks_count', $this->attributes)) {
            return 1 + (int) $this->attributes['anggota_kelompoks_count'];
        }

        if ($this->relationLoaded('anggotaKelompoks')) {
            return 1 + $this->anggotaKelompoks->count();
        }

        return 1 + $this->anggotaKelompoks()->count();
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_DITERIMA => 'Diterima',
            self::STATUS_DITOLAK => 'Ditolak',
            self::STATUS_DIBATALKAN => 'Dibatalkan',
            default => 'Menunggu Verifikasi',
        };
    }

    public function isMenunggu(): bool
    {
        return $this->status === self::STATUS_MENUNGGU;
    }

    public function isDiterima(): bool
    {
        return $this->status === self::STATUS_DITERIMA;
    }

    public function isDitolak(): bool
    {
        return $this->status === self::STATUS_DITOLAK;
    }

    public function isDibatalkan(): bool
    {
        return $this->status === self::STATUS_DIBATALKAN;
    }

    public function isPeriodeSelesai(): bool
    {
        return $this->isDiterima()
            && $this->tanggal_selesai !== null
            && $this->tanggal_selesai->lt(today());
    }

    public function canBeCancelledByPeserta(): bool
    {
        return $this->isMenunggu();
    }

    public function canReplaceBerkas(BerkasPengajuan $berkas): bool
    {
        return $berkas->pengajuan_id === $this->id
            && $this->isMenunggu()
            && $berkas->status_verifikasi !== BerkasPengajuan::STATUS_VALID;
    }

    public function berkasPerluRevisiCount(): int
    {
        if ($this->relationLoaded('berkasPengajuans')) {
            return $this->berkasPengajuans
                ->where('status_verifikasi', BerkasPengajuan::STATUS_PERLU_REVISI)
                ->count();
        }

        return $this->berkasPengajuans()
            ->where('status_verifikasi', BerkasPengajuan::STATUS_PERLU_REVISI)
            ->count();
    }

    public function needsRevision(): bool
    {
        return $this->isMenunggu() && $this->berkasPerluRevisiCount() > 0;
    }

    public function displayStatusKey(): string
    {
        if ($this->needsRevision()) {
            return BerkasPengajuan::STATUS_PERLU_REVISI;
        }

        return (string) $this->status;
    }

    public function durasiHari(): int
    {
        if (!$this->tanggal_mulai || !$this->tanggal_selesai) {
            return 0;
        }

        return (int) $this->tanggal_mulai->diffInDays($this->tanggal_selesai) + 1;
    }

    public static function generateKode(): string
    {
        $year = now()->format('Y');
        do {
            $kode = sprintf('PKL-%s-%s', $year, Str::upper(Str::random(5)));
        } while (self::where('kode_pengajuan', $kode)->exists());

        return $kode;
    }
}
