<?php

namespace Database\Seeders;

use App\Models\Bidang;
use Illuminate\Database\Seeder;

class BidangSeeder extends Seeder
{
    public function run(): void
    {
        $bidangs = [
            [
                'kode' => 'SEKRETARIAT',
                'nama' => 'Sekretariat Disperkim',
                'deskripsi' => 'Mendukung administrasi umum, kepegawaian, keuangan, perencanaan program, serta pengelolaan arsip dan persuratan dinas.',
                'lokasi_ruangan' => 'Lantai 1 - Gedung Utama Disperkim Kota Samarinda',
                'kuota' => 4,
                'is_active' => true,
            ],
            [
                'kode' => 'PERUMAHAN',
                'nama' => 'Bidang Perumahan',
                'deskripsi' => 'Pelaksanaan pendataan, fasilitasi pembangunan perumahan rakyat, dan penyediaan rumah layak huni bagi masyarakat Kota Samarinda.',
                'lokasi_ruangan' => 'Lantai 2 - Sayap Timur',
                'kuota' => 5,
                'is_active' => true,
            ],
            [
                'kode' => 'KAWASAN-PERMUKIMAN',
                'nama' => 'Bidang Kawasan Permukiman',
                'deskripsi' => 'Penataan kawasan permukiman, pencegahan dan peningkatan kualitas permukiman kumuh, serta pemetaan spasial lingkungan.',
                'lokasi_ruangan' => 'Lantai 2 - Sayap Barat',
                'kuota' => 5,
                'is_active' => true,
            ],
            [
                'kode' => 'PSU',
                'nama' => 'Bidang Prasarana, Sarana & Utilitas Umum (PSU)',
                'deskripsi' => 'Perencanaan teknis dan pengawasan jalan lingkungan, drainase permukiman, sanitasi, dan penerangan jalan lingkungan.',
                'lokasi_ruangan' => 'Lantai 3 - Ruang Teknis PSU',
                'kuota' => 6,
                'is_active' => true,
            ],
            [
                'kode' => 'PERTANAHAN',
                'nama' => 'Bidang Pertanahan & Penataan Bangunan',
                'deskripsi' => 'Administrasi pengadaan tanah untuk kepentingan umum, inventarisasi aset lahan permukiman, dan penataan bangunan gedung.',
                'lokasi_ruangan' => 'Lantai 3 - Sayap Selatan',
                'kuota' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($bidangs as $bidang) {
            Bidang::updateOrCreate(
                ['kode' => $bidang['kode']],
                $bidang
            );
        }
    }
}
