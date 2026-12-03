<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Bidang extends Model
{
    use HasFactory;

    protected $fillable = [
        'kode',
        'nama',
        'deskripsi',
        'lokasi_ruangan',
        'kuota',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'kuota' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class);
    }

    public function scopeWithPesertaCounts(Builder $query): Builder
    {
        $today = today()->toDateString();

        $countQuery = function (string $status, bool $activeOnly = false) use ($today) {
            $sub = DB::table('pengajuans')
                ->leftJoin('anggota_kelompoks', 'anggota_kelompoks.pengajuan_id', '=', 'pengajuans.id')
                ->selectRaw('COUNT(DISTINCT pengajuans.id) + COUNT(anggota_kelompoks.id)')
                ->whereColumn('pengajuans.bidang_id', 'bidangs.id')
                ->where('pengajuans.status', $status);

            if ($activeOnly) {
                $sub->whereDate('pengajuans.tanggal_selesai', '>=', $today);
            }

            return $sub;
        };

        if (empty($query->getQuery()->columns)) {
            $query->select('bidangs.*');
        }

        return $query->addSelect([
            'peserta_diterima_count' => $countQuery(Pengajuan::STATUS_DITERIMA, true),
            'peserta_menunggu_count' => $countQuery(Pengajuan::STATUS_MENUNGGU),
            'peserta_ditolak_count' => $countQuery(Pengajuan::STATUS_DITOLAK),
        ]);
    }

    public function pesertaByStatusCount(string $status): int
    {
        $attributeKey = match ($status) {
            Pengajuan::STATUS_DITERIMA => 'peserta_diterima_count',
            Pengajuan::STATUS_MENUNGGU => 'peserta_menunggu_count',
            Pengajuan::STATUS_DITOLAK => 'peserta_ditolak_count',
            default => null,
        };

        if ($attributeKey !== null && array_key_exists($attributeKey, $this->attributes)) {
            return (int) $this->attributes[$attributeKey];
        }

        $onlyActivePeriod = $status === Pengajuan::STATUS_DITERIMA;

        if ($this->relationLoaded('pengajuans')) {
            return (int) $this->pengajuans
                ->where('status', $status)
                ->when($onlyActivePeriod, fn ($items) => $items->filter(
                    fn (Pengajuan $p) => $p->tanggal_selesai !== null && $p->tanggal_selesai->gte(today())
                ))
                ->sum(fn (Pengajuan $p) => $p->jumlahPeserta());
        }

        $row = DB::table('pengajuans')
            ->leftJoin('anggota_kelompoks', 'anggota_kelompoks.pengajuan_id', '=', 'pengajuans.id')
            ->where('pengajuans.bidang_id', $this->id)
            ->where('pengajuans.status', $status)
            ->when($onlyActivePeriod, fn ($q) => $q->whereDate('pengajuans.tanggal_selesai', '>=', today()->toDateString()))
            ->selectRaw('COUNT(DISTINCT pengajuans.id) + COUNT(anggota_kelompoks.id) as total_peserta')
            ->first();

        return (int) ($row->total_peserta ?? 0);
    }

    public function pesertaDiterimaCount(): int
    {
        return $this->pesertaByStatusCount(Pengajuan::STATUS_DITERIMA);
    }

    public function pesertaMenungguCount(): int
    {
        return $this->pesertaByStatusCount(Pengajuan::STATUS_MENUNGGU);
    }

    public function pesertaDitolakCount(): int
    {
        return $this->pesertaByStatusCount(Pengajuan::STATUS_DITOLAK);
    }

    public function sisaKuota(): int
    {
        return max(0, $this->kuota - $this->pesertaDiterimaCount());
    }

    public function freshPesertaDiterimaCount(?int $excludePengajuanId = null): int
    {
        $row = DB::table('pengajuans')
            ->leftJoin('anggota_kelompoks', 'anggota_kelompoks.pengajuan_id', '=', 'pengajuans.id')
            ->where('pengajuans.bidang_id', $this->id)
            ->where('pengajuans.status', Pengajuan::STATUS_DITERIMA)
            ->whereDate('pengajuans.tanggal_selesai', '>=', today()->toDateString())
            ->when($excludePengajuanId, fn ($q) => $q->where('pengajuans.id', '!=', $excludePengajuanId))
            ->selectRaw('COUNT(DISTINCT pengajuans.id) + COUNT(anggota_kelompoks.id) as total_peserta')
            ->first();

        return (int) ($row->total_peserta ?? 0);
    }

    public function freshSisaKuota(?int $excludePengajuanId = null): int
    {
        return max(0, $this->kuota - $this->freshPesertaDiterimaCount($excludePengajuanId));
    }

    public function hasCapacityFor(int $jumlahPeserta, ?int $excludePengajuanId = null): bool
    {
        return $this->freshSisaKuota($excludePengajuanId) >= $jumlahPeserta;
    }
}
