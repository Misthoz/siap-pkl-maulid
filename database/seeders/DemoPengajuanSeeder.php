<?php

namespace Database\Seeders;

use App\Models\AnggotaKelompok;
use App\Models\AuditLog;
use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoPengajuanSeeder extends Seeder
{
    public function run(): void
    {
        if (Pengajuan::exists()) {
            return;
        }

        $admin = User::where('username', 'admininstansi')->first();
        $bidangPsu = Bidang::where('kode', 'PSU')->first();
        $bidangPerumahan = Bidang::where('kode', 'PERUMAHAN')->first();
        $bidangSekretariat = Bidang::where('kode', 'SEKRETARIAT')->first();

        if (!$bidangPsu || !$bidangPerumahan || !$bidangSekretariat) {
            return;
        }

        $samplePdfContent = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>\nendobj\n4 0 obj\n<< /Length 73 >>\nstream\nBT /F1 14 Tf 50 750 Td (Contoh Surat Pengantar PKL Disperkim Samarinda) Tj ET\nendstream\nendobj\n5 0 obj\n<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>\nendobj\nxref\n0 6\n0000000000 65535 f \n0000000009 00000 n \n0000000058 00000 n \n0000000115 00000 n \n0000000241 00000 n \n0000000364 00000 n \ntrailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n434\n%%EOF\n";

        $demoPdfPath1 = 'berkas/demo/surat-pengantar-contoh-1.pdf';
        $demoPdfPath2 = 'berkas/demo/surat-pengantar-contoh-2.pdf';
        Storage::disk('local')->put($demoPdfPath1, $samplePdfContent);
        Storage::disk('local')->put($demoPdfPath2, $samplePdfContent);

        $peserta1 = User::where('email', 'ahmad.fauzi.demo@example.com')->first();
        if (!$peserta1) {
            $peserta1 = new User([
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi.demo@example.com',
                'google_id' => 'demo-google-ahmad-001',
            ]);
            $peserta1->assignAccess(User::ROLE_PESERTA, true);
            $peserta1->save();
        }

        $pengajuan1 = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-DEMO1',
            'user_id' => $peserta1->id,
            'bidang_id' => $bidangPsu->id,
            'nama_ketua' => 'Ahmad Fauzi',
            'email_ketua' => $peserta1->email,
            'jenjang' => Pengajuan::JENJANG_MAHASISWA,
            'asal_instansi' => 'Politeknik Negeri Samarinda',
            'jurusan' => 'Teknik Sipil',
            'nomor_induk' => '2361001045',
            'no_hp' => '081255001122',
            'tanggal_mulai' => now()->addWeeks(2)->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
            'status' => Pengajuan::STATUS_DITERIMA,
            'catatan_pendaftar' => 'Mengajukan PKL kelompok untuk survei dan administrasi proyek PSU.',
            'catatan_admin' => 'Berkas lengkap dan sesuai kebutuhan bidang PSU.',
            'diproses_oleh' => $admin?->id,
            'diproses_pada' => now()->subDay(),
        ]);

        AnggotaKelompok::create([
            'pengajuan_id' => $pengajuan1->id,
            'nama' => 'Rizky Pratama',
            'nomor_induk' => '2361001048',
            'jurusan' => 'Teknik Sipil',
            'no_hp' => '081255001133',
        ]);

        BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan1->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'Surat_Pengantar_Polnes.pdf',
            'path' => $demoPdfPath1,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen($samplePdfContent),
            'status_verifikasi' => BerkasPengajuan::STATUS_VALID,
            'catatan_admin' => 'Dokumen resmi kampus terverifikasi.',
        ]);

        $peserta2 = User::where('email', 'nadia.putri.demo@example.com')->first();
        if (!$peserta2) {
            $peserta2 = new User([
                'name' => 'Nadia Putri',
                'email' => 'nadia.putri.demo@example.com',
                'google_id' => 'demo-google-nadia-002',
            ]);
            $peserta2->assignAccess(User::ROLE_PESERTA, true);
            $peserta2->save();
        }

        $pengajuan2 = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-DEMO2',
            'user_id' => $peserta2->id,
            'bidang_id' => $bidangSekretariat->id,
            'nama_ketua' => 'Nadia Putri',
            'email_ketua' => $peserta2->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMK Negeri 1 Samarinda',
            'jurusan' => 'Otomatisasi dan Tata Kelola Perkantoran',
            'nomor_induk' => '0078912340',
            'no_hp' => '085244009988',
            'tanggal_mulai' => now()->addWeeks(3)->toDateString(),
            'tanggal_selesai' => now()->addMonths(3)->toDateString(),
            'status' => Pengajuan::STATUS_MENUNGGU,
            'catatan_pendaftar' => 'Siap ditempatkan di bagian administrasi persuratan Sekretariat.',
        ]);

        BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan2->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'Surat_Pengantar_SMKN1_Samarinda.pdf',
            'path' => $demoPdfPath2,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => strlen($samplePdfContent),
            'status_verifikasi' => BerkasPengajuan::STATUS_MENUNGGU,
        ]);

        AuditLog::create([
            'user_id' => $peserta1->id,
            'actor_name' => $peserta1->name,
            'actor_role' => User::ROLE_PESERTA,
            'action' => 'pengajuan.created',
            'target_type' => 'Pengajuan',
            'target_id' => $pengajuan1->id,
            'description' => "Pengajuan PKL {$pengajuan1->kode_pengajuan} dikirim untuk Bidang {$bidangPsu->nama} (2 peserta).",
            'created_at' => now()->subDays(2),
        ]);

        AuditLog::create([
            'user_id' => $admin?->id,
            'actor_name' => $admin?->name ?? 'Admin Instansi Disperkim',
            'actor_role' => User::ROLE_ADMIN_INSTANSI,
            'action' => 'pengajuan.status_updated',
            'target_type' => 'Pengajuan',
            'target_id' => $pengajuan1->id,
            'description' => "Pengajuan {$pengajuan1->kode_pengajuan} dinyatakan Diterima pada {$bidangPsu->nama}.",
            'created_at' => now()->subDay(),
        ]);

        AuditLog::create([
            'user_id' => $peserta2->id,
            'actor_name' => $peserta2->name,
            'actor_role' => User::ROLE_PESERTA,
            'action' => 'pengajuan.created',
            'target_type' => 'Pengajuan',
            'target_id' => $pengajuan2->id,
            'description' => "Pengajuan PKL {$pengajuan2->kode_pengajuan} dikirim untuk {$bidangSekretariat->nama} (1 peserta).",
            'created_at' => now()->subHours(4),
        ]);
    }
}
