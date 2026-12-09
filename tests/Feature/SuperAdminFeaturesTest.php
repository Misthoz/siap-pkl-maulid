<?php

namespace Tests\Feature;

use App\Models\AdminAccountHistory;
use App\Models\Bidang;
use App\Models\Pengajuan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperAdminFeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_manage_bidang_accounts_histories_roles_audit_and_reports(): void
    {
        $superAdmin = User::factory()->superAdmin('super_utama')->create();
        $this->actingAs($superAdmin);

        // KF-13: Create & Edit Bidang
        $this->post(route('superadmin.bidang.store'), [
            'kode' => 'tata-bangunan',
            'nama' => 'Bidang Tata Bangunan',
            'deskripsi' => 'Pengawasan tata bangunan.',
            'lokasi_ruangan' => 'Lantai 2',
            'kuota' => 5,
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.bidang.index'));

        $bidang = Bidang::where('kode', 'TATA-BANGUNAN')->first();
        $this->assertNotNull($bidang);

        $this->put(route('superadmin.bidang.update', $bidang), [
            'kode' => 'TATA-BANGUNAN',
            'nama' => 'Bidang Tata Bangunan & Gedung',
            'kuota' => 7,
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.bidang.index'));
        $this->assertSame(7, $bidang->fresh()->kuota);

        // KF-14 & KF-15: Create internal admin account & verify hashed password + history
        $this->post(route('superadmin.akun.store'), [
            'name' => 'Staf Verifikator',
            'username' => 'staf_pkl',
            'email' => 'staf@disperkim.local',
            'role' => User::ROLE_ADMIN_INSTANSI,
            'password' => 'Rahasia789!',
            'password_confirmation' => 'Rahasia789!',
            'is_active' => 1,
        ])->assertRedirect(route('superadmin.akun.index'));

        $staff = User::where('username', 'staf_pkl')->first();
        $this->assertNotNull($staff);
        $this->assertTrue(Hash::check('Rahasia789!', $staff->password));
        $this->assertDatabaseHas('admin_account_histories', [
            'target_user_id' => $staff->id,
            'aksi' => 'dibuat',
        ]);

        // KF-17: Change role to super_admin and record history
        $this->patch(route('superadmin.hak-akses.update', $staff), [
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => 1,
        ])->assertSessionHas('success');

        $this->assertSame(User::ROLE_SUPER_ADMIN, $staff->fresh()->role);
        $this->assertSame(
            2,
            AdminAccountHistory::where('target_user_id', $staff->id)->count()
        );

        // KF-12 & KF-16: Aktivitas & Audit Log views work and record actions
        $this->get(route('superadmin.aktivitas.index'))
            ->assertOk()
            ->assertSee('staf_pkl');

        $this->get(route('superadmin.audit-log.index'))
            ->assertOk()
            ->assertSee('admin_account.role_changed');

        // Laporan + CSV export
        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        Pengajuan::create([
            'kode_pengajuan' => 'PKL-2026-RPT01',
            'user_id' => $peserta->id,
            'bidang_id' => $bidang->id,
            'nama_ketua' => 'Fajar Maulana',
            'email_ketua' => $peserta->email,
            'jenjang' => 'SMK',
            'asal_instansi' => 'SMKN 2 Samarinda',
            'jurusan' => 'DPIB',
            'nomor_induk' => '009988',
            'no_hp' => '0812340099',
            'tanggal_mulai' => now()->addDays(7),
            'tanggal_selesai' => now()->addDays(60),
            'status' => Pengajuan::STATUS_DITERIMA,
        ]);

        $this->get(route('superadmin.laporan.index'))
            ->assertOk()
            ->assertSee('PKL-2026-RPT01')
            ->assertSee('Bidang Tata Bangunan & Gedung');

        $csvResponse = $this->get(route('superadmin.laporan.export'));
        $csvResponse->assertOk();
        $this->assertStringContainsString('PKL-2026-RPT01', $csvResponse->streamedContent());

        // KF-13: Deleting a bidang with existing pengajuan is prevented
        $this->delete(route('superadmin.bidang.destroy', $bidang))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('bidangs', ['id' => $bidang->id]);
    }

    public function test_last_active_super_admin_cannot_be_demoted(): void
    {
        $onlySuper = User::factory()->superAdmin('only_super')->create();
        $this->actingAs($onlySuper);

        $this->patch(route('superadmin.hak-akses.update', $onlySuper), [
            'role' => User::ROLE_ADMIN_INSTANSI,
            'is_active' => 1,
        ])->assertSessionHas('error');

        $this->assertSame(User::ROLE_SUPER_ADMIN, $onlySuper->fresh()->role);
    }
}
