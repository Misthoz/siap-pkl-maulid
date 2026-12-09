<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BerkasPengajuan;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAndWorkflowHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_inactive_account_is_blocked_across_protected_routes_and_mass_assignment_is_blocked(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $peserta->fill([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => false,
        ]);

        $this->assertSame(User::ROLE_PESERTA, $peserta->role);
        $this->assertTrue((bool) $peserta->is_active);

        $bidang = Bidang::create([
            'kode' => 'PSU',
            'nama' => 'Bidang PSU',
            'kuota' => 4,
            'is_active' => true,
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-SEC01',
            'user_id' => $peserta->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => $peserta->name,
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 1 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '10001',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(3),
            'tanggal_selesai' => now()->addDays(30),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        $path = UploadedFile::fake()->create('surat.pdf', 50, 'application/pdf')->store("berkas/{$pengajuan->id}", 'local');
        $berkas = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'surat.pdf',
            'path' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 51200,
        ]);

        $admin = User::factory()->adminInstansi('admin_sec')->create();
        $this->actingAs($admin);

        // Nonaktifkan akun admin setelah login
        $admin->assignAccess(User::ROLE_ADMIN_INSTANSI, false);
        $admin->save();

        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $superAdmin = User::factory()->superAdmin('super_sec')->create();
        $this->actingAs($superAdmin);
        $superAdmin->assignAccess(User::ROLE_SUPER_ADMIN, false);
        $superAdmin->save();

        $this->get(route('berkas.show', $berkas))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_can_change_own_password_and_login_sets_no_remember_cookie(): void
    {
        $admin = User::factory()->adminInstansi('admin_pw')->create([
            'password' => Hash::make('Rahasia123!'),
            'remember_token' => null,
        ]);

        $loginResponse = $this->post(route('admin.login.store'), [
            'username' => 'admin_pw',
            'password' => 'Rahasia123!',
            'remember' => '1',
        ]);

        $loginResponse->assertRedirect(route('admin.dashboard'))
            ->assertCookieMissing(\Illuminate\Support\Facades\Auth::getRecallerName());
        $this->assertEmpty($admin->fresh()->getRememberToken());

        $this->get(route('admin.password.edit'))->assertOk();

        $this->put(route('admin.password.update'), [
            'current_password' => 'Rahasia123!',
            'password' => 'BaruAman99!',
            'password_confirmation' => 'BaruAman99!',
        ])->assertRedirect(route('admin.password.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('BaruAman99!', $admin->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'admin_account.password_changed',
        ]);
    }

    public function test_security_headers_csp_nonce_spoofed_file_rejection_and_berkas_headers(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'PERKIM',
            'nama' => 'Bidang Perkim',
            'kuota' => 5,
            'is_active' => true,
        ]);

        $this->actingAs($peserta);

        $formResponse = $this->get(route('peserta.pengajuan.create'));
        $formResponse->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        $csp = (string) $formResponse->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $csp);
        $this->assertMatchesRegularExpression("/'nonce-([A-Za-z0-9]+)'/", $csp);
        preg_match("/'nonce-([A-Za-z0-9]+)'/", $csp, $matches);
        $formResponse->assertSee('nonce="'.$matches[1].'"', false);

        // Unggah HTML berbahaya disamarkan sebagai PDF -> ditolak, tidak meninggalkan berkas yatim
        $evilFile = UploadedFile::fake()->createWithContent('evil.pdf', '<html><script>alert(1)</script></html>');
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Ani Lestari',
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 3 Samarinda',
            'jurusan' => 'TKJ',
            'nomor_induk' => '554433',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(4)->toDateString(),
            'tanggal_selesai' => now()->addDays(34)->toDateString(),
            'surat_pengantar' => $evilFile,
        ])->assertSessionHasErrors('surat_pengantar');

        $this->assertDatabaseCount('pengajuans', 0);
        $this->assertSame([], Storage::disk('local')->allFiles());

        // File berbahaya yang kebetulan ada di disk tetap dipaksa unduh + CSP sandbox + audit log
        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-SEC02',
            'user_id' => $peserta->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Ani Lestari',
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 3 Samarinda',
            'jurusan' => 'TKJ',
            'nomor_induk' => '554433',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(4),
            'tanggal_selesai' => now()->addDays(34),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        $storedHtmlPath = "berkas/{$pengajuan->id}/polyglot.pdf";
        Storage::disk('local')->put($storedHtmlPath, '<html><script>alert(1)</script></html>');

        $berkas = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'polyglot.pdf',
            'path' => $storedHtmlPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 42,
        ]);

        $downloadResponse = $this->get(route('berkas.show', $berkas));
        $downloadResponse->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', "sandbox; default-src 'none'");
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));

        $this->assertDatabaseHas('audit_logs', [
            'target_type' => 'BerkasPengajuan',
            'target_id' => $berkas->id,
            'action' => 'berkas.downloaded',
        ]);
    }

    public function test_peserta_workflow_bounds_duplicates_reupload_cancel_and_expired_quota_release(): void
    {
        Storage::fake('local');

        $peserta1 = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $peserta2 = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $admin = User::factory()->adminInstansi('admin_wf')->create();

        $bidang = Bidang::create([
            'kode' => 'KAWASAN',
            'nama' => 'Bidang Kawasan Permukiman',
            'kuota' => 2,
            'is_active' => true,
        ]);

        // PKL lama yang sudah selesai (tanggal_selesai < today) tidak memakan kuota aktif
        Pengajuan::create([
            'kode_pengajuan' => 'PKL-2025-DONE1',
            'user_id' => $peserta2->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Alumni PKL',
            'email_ketua' => $peserta2->email,
            'jenjang' => Pengajuan::JENJANG_MAHASISWA,
            'asal_instansi' => 'Unmul',
            'jurusan' => 'Sipil',
            'nomor_induk' => '190001',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->subDays(60),
            'tanggal_selesai' => now()->subDay(),
            'status' => Pengajuan::STATUS_DITERIMA,
        ]);

        $this->assertSame(0, $bidang->freshPesertaDiterimaCount());
        $this->assertSame(2, $bidang->freshSisaKuota());

        $this->actingAs($peserta1);

        // Tolak tanggal mulai > 6 bulan dan durasi > 6 bulan serta nomor HP tidak valid
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Rizky Pratama',
            'email_ketua' => $peserta1->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 7 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '240101',
            'no_hp' => 'abc-123',
            'tanggal_mulai' => now()->addMonths(7)->toDateString(),
            'tanggal_selesai' => now()->addMonths(15)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['no_hp', 'tanggal_mulai']);

        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Rizky Pratama',
            'email_ketua' => $peserta1->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 7 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '240101',
            'no_hp' => '0812-3456-7890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addMonths(7)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('tanggal_selesai');

        // Pengajuan sah pertama berhasil
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Rizky Pratama',
            'email_ketua' => $peserta1->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 7 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '240101',
            'no_hp' => '0812-3456-7890',
            'tanggal_mulai' => now()->addDays(3)->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat-v1.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $pengajuan = Pengajuan::where('user_id', $peserta1->id)->firstOrFail();
        $berkas = $pengajuan->berkasPengajuans()->firstOrFail();
        $oldPath = $berkas->path;

        // Peserta yang sama tidak boleh kirim pengajuan baru selama masih menunggu
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Rizky Pratama',
            'email_ketua' => $peserta1->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 7 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '240199',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(4)->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat-dup.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('pengajuan');

        // Peserta lain tidak boleh memakai NIS/NIM yang sedang menunggu
        $this->actingAs($peserta2);
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Orang Lain',
            'email_ketua' => $peserta2->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 7 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '240101',
            'no_hp' => '081234567891',
            'tanggal_mulai' => now()->addDays(4)->toDateString(),
            'tanggal_selesai' => now()->addMonths(2)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat-nim.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('nomor_induk');

        // Admin tidak boleh menerima sebelum Surat Pengantar valid, tidak boleh menolak tanpa alasan,
        // dan catatan berkas lama tidak hilang jika input catatan dikosongkan
        $this->actingAs($admin);

        $this->patch(route('admin.pengajuan.status', $pengajuan), [
            'status' => Pengajuan::STATUS_DITERIMA,
        ])->assertSessionHasErrors('status');

        $this->patch(route('admin.pengajuan.status', $pengajuan), [
            'status' => Pengajuan::STATUS_DITOLAK,
            'catatan_admin' => '',
        ])->assertSessionHasErrors('catatan_admin');

        $this->patch(route('admin.berkas.verify', $berkas), [
            'status_verifikasi' => BerkasPengajuan::STATUS_PERLU_REVISI,
            'catatan_admin' => 'Stempel sekolah terpotong.',
        ])->assertSessionHas('success');

        $this->patch(route('admin.berkas.verify', $berkas), [
            'status_verifikasi' => BerkasPengajuan::STATUS_PERLU_REVISI,
            'catatan_admin' => '',
        ])->assertSessionHas('success');

        $this->assertSame('Stempel sekolah terpotong.', $berkas->fresh()->catatan_admin);

        // Peserta mengunggah ulang berkas revisi -> file lama dihapus, status menjadi menunggu pemeriksaan
        $this->actingAs($peserta1);
        $this->patch(route('peserta.riwayat.berkas.replace', [$pengajuan, $berkas]), [
            'berkas_baru' => UploadedFile::fake()->create('surat-v2.pdf', 120, 'application/pdf'),
        ])->assertSessionHas('success');

        $berkas->refresh();
        $this->assertSame(BerkasPengajuan::STATUS_MENUNGGU, $berkas->status_verifikasi);
        $this->assertSame('surat-v2.pdf', $berkas->nama_asli);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($berkas->path);

        // Batalkan pengajuan -> boleh mengajukan lagi
        $this->patch(route('peserta.riwayat.cancel', $pengajuan))
            ->assertRedirect(route('peserta.riwayat.show', $pengajuan));

        $this->assertSame(Pengajuan::STATUS_DIBATALKAN, $pengajuan->fresh()->status);

        // Admin tidak dapat mengubah status atau memindahkan pengajuan yang dibatalkan
        $this->actingAs($admin);
        $this->patch(route('admin.pengajuan.status', $pengajuan), [
            'status' => Pengajuan::STATUS_MENUNGGU,
        ])->assertSessionHasErrors('status');

        $bidangLain = Bidang::create([
            'kode' => 'UMUM',
            'nama' => 'Sekretariat',
            'kuota' => 3,
            'is_active' => true,
        ]);

        $this->patch(route('admin.pengajuan.move-bidang', $pengajuan), [
            'bidang_id' => $bidangLain->id,
        ])->assertSessionHasErrors('bidang_id');
    }

    public function test_csv_formula_sanitization_and_report_audit_date_validation(): void
    {
        $superAdmin = User::factory()->superAdmin('super_rpt')->create();
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'PERUMAHAN',
            'nama' => 'Bidang Perumahan',
            'kuota' => 5,
            'is_active' => true,
        ]);

        Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-CSV01',
            'user_id' => $peserta->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => '=CMD("calc")',
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => '+SUM(1;1)',
            'jurusan' => '@Malicious',
            'nomor_induk' => '210011',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(35),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        $this->actingAs($superAdmin);

        // Rentang tanggal terbalik ditolak validasinya pada laporan dan audit log
        $this->get(route('superadmin.laporan.index', [
            'tanggal_dari' => '2026-12-10',
            'tanggal_sampai' => '2026-12-01',
        ]))->assertSessionHasErrors('tanggal_sampai');

        $this->get(route('superadmin.audit-log.index', [
            'tanggal_dari' => '2026-12-10',
            'tanggal_sampai' => '2026-12-01',
        ]))->assertSessionHasErrors('tanggal_sampai');

        // Hanya tanggal_sampai tanpa tanggal_dari tetap valid
        $this->get(route('superadmin.laporan.index', [
            'tanggal_sampai' => now()->toDateString(),
        ]))->assertOk()
            ->assertSee('PKL-2026-CSV01');

        $csvResponse = $this->get(route('superadmin.laporan.export'));
        $csvResponse->assertOk();
        $csv = $csvResponse->streamedContent();

        $this->assertStringContainsString("'=CMD", $csv);
        $this->assertStringContainsString("'+SUM", $csv);
        $this->assertStringContainsString("'@Malicious", $csv);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $superAdmin->id,
            'action' => 'laporan.exported',
        ]);
    }

    public function test_peserta_can_resubmit_after_cancelling_and_routes_enforce_throttles(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $bidang = Bidang::create([
            'kode' => 'PSU-R',
            'nama' => 'Bidang PSU',
            'kuota' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($peserta);

        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Tania',
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_MAHASISWA,
            'asal_instansi' => 'Unmul',
            'jurusan' => 'Arsitektur',
            'nomor_induk' => '220011',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'tanggal_selesai' => now()->addDays(35)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat-awal.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $first = Pengajuan::firstOrFail();

        $this->patch(route('peserta.riwayat.cancel', $first))
            ->assertRedirect(route('peserta.riwayat.show', $first));

        // Setelah dibatalkan, peserta dan NIS/NIM yang sama dapat mendaftar ulang
        $this->post(route('peserta.pengajuan.store'), [
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Tania',
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_MAHASISWA,
            'asal_instansi' => 'Unmul',
            'jurusan' => 'Arsitektur',
            'nomor_induk' => '220011',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(7)->toDateString(),
            'tanggal_selesai' => now()->addDays(40)->toDateString(),
            'surat_pengantar' => UploadedFile::fake()->create('surat-baru.pdf', 80, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseCount('pengajuans', 2);

        // Throttle oauth-google menolak kelebihan batas 20/menit
        for ($i = 0; $i < 20; $i++) {
            $this->get(route('auth.google.redirect'));
        }
        $this->get(route('auth.google.redirect'))->assertTooManyRequests();
    }

    public function test_super_admin_self_password_change_redirects_from_kelola_akun_and_throttles_password_endpoint(): void
    {
        $superAdmin = User::factory()->superAdmin('super_self')->create([
            'password' => Hash::make('Rahasia123!'),
        ]);
        $otherAdmin = User::factory()->adminInstansi('staf_other')->create([
            'password' => Hash::make('LamaPass123!'),
        ]);

        $this->actingAs($superAdmin);

        // Edit akun sendiri menampilkan tombol ke /admin/password dan tidak menampilkan input password baru
        $this->get(route('superadmin.akun.edit', $superAdmin))
            ->assertOk()
            ->assertSee('Ubah password saya')
            ->assertSee(route('admin.password.edit'), false)
            ->assertDontSee('name="password"', false);

        // Edit akun admin lain tetap menampilkan input password baru
        $this->get(route('superadmin.akun.edit', $otherAdmin))
            ->assertOk()
            ->assertSee('name="password"', false);

        // Upaya bypass mengirim password lewat form kelola akun untuk akun sendiri ditolak
        $this->put(route('superadmin.akun.update', $superAdmin), [
            'name' => $superAdmin->name,
            'username' => $superAdmin->username,
            'email' => $superAdmin->email,
            'role' => User::ROLE_SUPER_ADMIN,
            'password' => 'HackBaru99!',
            'password_confirmation' => 'HackBaru99!',
            'is_active' => 1,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('Rahasia123!', $superAdmin->fresh()->password));

        // Reset password akun admin lain tetap berhasil
        $this->put(route('superadmin.akun.update', $otherAdmin), [
            'name' => $otherAdmin->name,
            'username' => $otherAdmin->username,
            'email' => $otherAdmin->email,
            'role' => User::ROLE_ADMIN_INSTANSI,
            'password' => 'ResetBaru99!',
            'password_confirmation' => 'ResetBaru99!',
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.akun.index'));

        $this->assertTrue(Hash::check('ResetBaru99!', $otherAdmin->fresh()->password));

        // Throttle admin-password menolak kelebihan batas 10/menit
        for ($i = 0; $i < 10; $i++) {
            $this->put(route('admin.password.update'), [
                'current_password' => 'salah-terus',
                'password' => 'BaruAman99!',
                'password_confirmation' => 'BaruAman99!',
            ]);
        }

        $this->put(route('admin.password.update'), [
            'current_password' => 'salah-terus',
            'password' => 'BaruAman99!',
            'password_confirmation' => 'BaruAman99!',
        ])->assertTooManyRequests();
    }

    public function test_pengajuan_displays_perlu_revisi_status_even_if_only_one_file_needs_revision(): void
    {
        Storage::fake('local');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $admin = User::factory()->adminInstansi('admin_rev')->create();
        $bidang = Bidang::create([
            'kode' => 'REV-01',
            'nama' => 'Bidang Perumahan',
            'kuota' => 4,
            'is_active' => true,
        ]);

        $pengajuan = Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-REV01',
            'user_id' => $peserta->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => $peserta->name,
            'email_ketua' => $peserta->email,
            'jenjang' => Pengajuan::JENJANG_SMK,
            'asal_instansi' => 'SMKN 1 Samarinda',
            'jurusan' => 'RPL',
            'nomor_induk' => '330011',
            'no_hp' => '081234567890',
            'tanggal_mulai' => now()->addDays(5),
            'tanggal_selesai' => now()->addDays(35),
            'status' => Pengajuan::STATUS_MENUNGGU,
        ]);

        $suratPath = UploadedFile::fake()->create('surat.pdf', 80, 'application/pdf')->store("berkas/{$pengajuan->id}", 'local');
        $kartuPath = UploadedFile::fake()->create('kartu.jpg', 50, 'image/jpeg')->store("berkas/{$pengajuan->id}", 'local');

        $surat = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_SURAT_PENGANTAR,
            'nama_asli' => 'surat.pdf',
            'path' => $suratPath,
            'mime_type' => 'application/pdf',
            'ukuran_byte' => 81920,
            'status_verifikasi' => BerkasPengajuan::STATUS_VALID,
        ]);

        $kartu = BerkasPengajuan::create([
            'pengajuan_id' => $pengajuan->id,
            'jenis_berkas' => BerkasPengajuan::JENIS_KARTU_IDENTITAS,
            'nama_asli' => 'kartu.jpg',
            'path' => $kartuPath,
            'mime_type' => 'image/jpeg',
            'ukuran_byte' => 51200,
            'status_verifikasi' => BerkasPengajuan::STATUS_MENUNGGU,
        ]);

        // Admin hanya menandai 1 berkas pendukung (kartu identitas) perlu revisi
        $this->actingAs($admin);
        $this->patch(route('admin.berkas.verify', $kartu), [
            'status_verifikasi' => BerkasPengajuan::STATUS_PERLU_REVISI,
            'catatan_admin' => 'Foto kartu pelajar buram.',
        ])->assertSessionHas('success');

        $this->assertTrue($pengajuan->fresh()->needsRevision());
        $this->assertSame('perlu_revisi', $pengajuan->fresh()->displayStatusKey());

        // Filter daftar pengajuan admin untuk status perlu_revisi menampilkan pengajuan ini
        $this->get(route('admin.pengajuan.index', ['status' => 'perlu_revisi']))
            ->assertOk()
            ->assertSee('PKL-2026-REV01')
            ->assertSee('Perlu Revisi')
            ->assertSee('1 berkas perlu revisi');

        // Peserta melihat status "Perlu Revisi" langsung di halaman Riwayat & Detail
        $this->actingAs($peserta);
        $this->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('1 berkas perlu revisi');

        $this->get(route('peserta.riwayat.show', $pengajuan))
            ->assertOk()
            ->assertSee('Perlu Revisi')
            ->assertSee('1 berkas', false)
            ->assertSee('Foto kartu pelajar buram.');

        // Setelah peserta mengunggah ulang berkas revisi, status tampilan otomatis kembali Menunggu Verifikasi
        $this->patch(route('peserta.riwayat.berkas.replace', [$pengajuan, $kartu]), [
            'berkas_baru' => UploadedFile::fake()->image('kartu-jelas.jpg'),
        ])->assertSessionHas('success');

        $this->assertFalse($pengajuan->fresh()->needsRevision());
        $this->assertSame(Pengajuan::STATUS_MENUNGGU, $pengajuan->fresh()->displayStatusKey());

        $this->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee('Menunggu Verifikasi')
            ->assertDontSee('1 berkas perlu revisi');
    }
}
