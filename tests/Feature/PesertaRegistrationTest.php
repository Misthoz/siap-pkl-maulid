<?php

namespace Tests\Feature;

use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesertaRegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_can_submit_group_application_with_dates_and_files(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'PSU',
            'nama' => 'Bidang PSU',
            'kuota' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($peserta);

        $this->get(route('peserta.bidang.index'))
            ->assertOk()
            ->assertSee('Bidang PSU');

        $response = $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Budi Santoso',
            'email_ketua' => $peserta->email,
            'jenjang' => 'SMK',
            'asal_instansi' => 'SMK Negeri 7 Samarinda',
            'jurusan' => 'Rekayasa Perangkat Lunak',
            'nomor_induk' => '0011223344',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
            'catatan_pendaftar' => 'Pengajuan tim 2 siswa.',
            'anggota' => [
                [
                    'nama' => 'Andi Wijaya',
                    'nomor_induk' => '0011223399',
                    'jurusan' => 'Rekayasa Perangkat Lunak',
                    'no_hp' => '081234567891',
                ],
            ],
            'surat_pengantar' => UploadedFile::fake()->create('surat.pdf', 200, 'application/pdf'),
            'proposal_cv' => UploadedFile::fake()->image('cv.jpg'),
        ]);

        $pengajuan = Pengajuan::first();
        $this->assertNotNull($pengajuan);
        $response->assertRedirect(route('peserta.riwayat.show', $pengajuan));

        $this->assertSame(2, $pengajuan->jumlahPeserta());
        $this->assertSame(Pengajuan::STATUS_MENUNGGU, $pengajuan->status);
        $this->assertDatabaseCount('anggota_kelompoks', 1);
        $this->assertDatabaseCount('berkas_pengajuans', 2);

        $berkas = BerkasPengajuan::first();
        Storage::disk('local')->assertExists($berkas->path);

        $this->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee($pengajuan->kode_pengajuan)
            ->assertSee('Menunggu Verifikasi');

        $this->get(route('berkas.show', $berkas))->assertOk();
    }

    public function test_application_validates_dates_and_quota_capacity(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'PERUMAHAN',
            'nama' => 'Bidang Perumahan',
            'kuota' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($peserta);

        // Invalid end date before start date
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Budi',
            'email_ketua' => $peserta->email,
            'jenjang' => 'Mahasiswa',
            'asal_instansi' => 'Unmul',
            'jurusan' => 'Informatika',
            'nomor_induk' => '2109106001',
            'no_hp' => '0812000000',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(5)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('tanggal_selesai');

        // Exceeds remaining quota (group of 2 when quota is 1)
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Budi',
            'email_ketua' => $peserta->email,
            'jenjang' => 'Mahasiswa',
            'asal_instansi' => 'Unmul',
            'jurusan' => 'Informatika',
            'nomor_induk' => '2109106001',
            'no_hp' => '0812000000',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'tanggal_selesai' => now()->addDays(40)->toDateString(),
            'anggota' => [
                ['nama' => 'Teman 1', 'nomor_induk' => '2109106002'],
            ],
            'surat_pengantar' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('bidang_id');
    }

    public function test_peserta_cannot_view_another_pesertas_application_or_files(): void
    {
        Storage::fake('local');

        $owner = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $other = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'SEKRETARIAT',
            'nama' => 'Sekretariat',
            'kuota' => 5,
            'is_active' => true,
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-OWN01',
            'user_id' => $owner->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => $owner->name,
            'email_ketua' => $owner->email,
            'jenjang' => 'SMK',
            'asal_instansi' => 'SMKN 1 Samarinda',
            'jurusan' => 'OTKP',
            'nomor_induk' => '12345',
            'no_hp' => '081111111',
            'tanggal_mulai' => now()->addDays(2),
            'tanggal_selesai' => now()->addDays(30),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        $path = UploadedFile::fake()->create('rahasia.pdf', 50, 'application/pdf')->store("berkas/{$pengajuan->id}", 'local');
        $berkas = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'rahasia.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 51200,
        ]);

        $this->actingAs($other);
        $this->get(route('peserta.riwayat.show', $pengajuan))->assertNotFound();
        $this->get(route('berkas.show', $berkas))->assertNotFound();
    }
}
