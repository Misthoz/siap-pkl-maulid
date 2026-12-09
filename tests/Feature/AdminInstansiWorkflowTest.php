<?php

namespace Tests\Feature;

use App\Models\AnggotaKelompok;
use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminInstansiWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_instansi_can_inspect_files_accept_and_move_peserta_respecting_capacity(): void
    {
        Storage::fake('local');

        $admin = User::factory()->adminInstansi('admin01')->create();
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);

        $bidangA = Bidang::create(['kode' => 'BID-A', 'nama' => 'Bidang Perumahan', 'kuota' => 2, 'is_active' => true]);
        $bidangB = Bidang::create(['kode' => 'BID-B', 'nama' => 'Bidang Kawasan', 'kuota' => 1, 'is_active' => true]);
        $bidangC = Bidang::create(['kode' => 'BID-C', 'nama' => 'Bidang PSU', 'kuota' => 4, 'is_active' => true]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-ADM01',
            'user_id' => $peserta->id,
            'bidang_id' => $bidangA->id,
            'nama_ketua' => 'Rina Sari',
            'email_ketua' => $peserta->email,
            'jenjang' => 'Mahasiswa',
            'asal_instansi' => 'Polnes',
            'jurusan' => 'Teknik Sipil',
            'nomor_induk' => '23001',
            'no_hp' => '08123456',
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(45),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        // Group of 2 participants total
        AnggotaKelompok::create([
            'pengajuan_id' => $pengajuan->id,
            'nama' => 'Dina',
            'nomor_induk' => '23002',
        ]);

        $path = UploadedFile::fake()->create('pengantar.pdf', 100, 'application/pdf')->store("berkas/{$pengajuan->id}", 'local');
        $berkas = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'pengantar.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 102400,
        ]);

        $this->actingAs($admin);

        // KF-07 & KF-08 Dashboard
        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Peserta Sudah Diterima')
            ->assertSee('Bidang Perumahan');

        // KF-09 & KF-10 Inspect & verify file
        $this->get(route('admin.pengajuan.show', $pengajuan))->assertOk();
        $this->get(route('berkas.show', $berkas))->assertOk();
        $this->patch(route('admin.berkas.verify', $berkas), [
            'status_verifikasi' => BerkasPengajuan::STATUS_VALID,
            'catatan_admin' => 'Surat resmi lengkap.',
        ])->assertSessionHas('success');
        $this->assertSame(BerkasPengajuan::STATUS_VALID, $berkas->fresh()->status_verifikasi);

        // Accept pengajuan in Bidang A (capacity 2 == 2 participants)
        $this->patch(route('admin.pengajuan.status', $pengajuan), [
            'status' => Pengajuan::STATUS_DITERIMA,
            'catatan_admin' => 'Diterima mulai Senin.',
        ])->assertSessionHas('success');
        $this->assertSame(Pengajuan::STATUS_DITERIMA, $pengajuan->fresh()->status);

        // Cannot move 2 participants to Bidang B (kuota 1)
        $this->patch(route('admin.pengajuan.move-bidang', $pengajuan), [
            'bidang_id' => $bidangB->id,
        ])->assertSessionHasErrors('bidang_id');
        $this->assertSame($bidangA->id, $pengajuan->fresh()->bidang_id);

        // Can move 2 participants to Bidang C (kuota 4)
        $this->patch(route('admin.pengajuan.move-bidang', $pengajuan), [
            'bidang_id' => $bidangC->id,
            'catatan_admin' => 'Dipindahkan ke PSU sesuai kebutuhan.',
        ])->assertSessionHas('success');
        $this->assertSame($bidangC->id, $pengajuan->fresh()->bidang_id);
        $this->assertSame(2, $bidangC->freshPesertaDiterimaCount());
        $this->assertSame(0, $bidangA->freshPesertaDiterimaCount());

        // KF-11 Quota cannot be reduced below accepted count (2) on Bidang C
        $this->patch(route('admin.kuota.update', $bidangC), [
            'kuota' => 1,
        ])->assertSessionHasErrors('kuota');

        // Updating quota to 6 succeeds
        $this->patch(route('admin.kuota.update', $bidangC), [
            'kuota' => 6,
        ])->assertSessionHas('success');
        $this->assertSame(6, $bidangC->fresh()->kuota);
    }
}
