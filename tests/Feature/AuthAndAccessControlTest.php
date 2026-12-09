<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class AuthAndAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_pages_are_separate_for_peserta_and_admin(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk dengan Akun Google');

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Username Internal')
            ->assertSee('Password');
    }

    public function test_peserta_can_login_with_google_oauth(): void
    {
        $googleUser = (new SocialiteUser())->map([
            'id' => 'google-uid-12345',
            'nickname' => 'Siti',
            'name' => 'Siti Rahma',
            'email' => 'siti.rahma@example.com',
            'avatar' => 'https://example.com/avatar.jpg',
        ]);

        Socialite::fake('google', $googleUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('peserta.bidang.index'));
        $this->assertAuthenticated();

        $user = User::where('email', 'siti.rahma@example.com')->first();
        $this->assertNotNull($user);
        $this->assertSame(User::ROLE_PESERTA, $user->role);
        $this->assertSame('google-uid-12345', $user->google_id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login_google',
        ]);
    }

    public function test_internal_admin_cannot_login_via_google_oauth(): void
    {
        $admin = User::factory()->adminInstansi('admin_disperkim')->create([
            'email' => 'admin@disperkim.go.id',
        ]);

        $googleUser = (new SocialiteUser())->map([
            'id' => 'google-admin-attempt',
            'name' => 'Admin Disperkim',
            'email' => 'admin@disperkim.go.id',
        ]);

        Socialite::fake('google', $googleUser);

        $response = $this->get('/auth/google/callback');

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'auth.login_google_rejected',
        ]);
    }

    public function test_admin_instansi_and_super_admin_login_with_hashed_internal_credentials(): void
    {
        $admin = User::factory()->adminInstansi('petugas01')->create([
            'password' => Hash::make('Rahasia123!'),
        ]);

        $this->assertTrue(Hash::check('Rahasia123!', $admin->password));

        $this->post('/admin/login', [
            'username' => 'petugas01',
            'password' => 'SalahPass',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();

        $this->post('/admin/login', [
            'username' => 'petugas01',
            'password' => 'Rahasia123!',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_server_side_role_access_control_enforces_boundaries(): void
    {
        $this->get('/peserta/bidang')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/admin/login');

        $peserta = User::factory()->create(['role' => User::ROLE_PESERTA]);
        $this->actingAs($peserta);
        $this->get('/peserta/bidang')->assertOk();
        $this->get('/admin/dashboard')->assertForbidden();
        $this->get('/admin/kelola-akun')->assertForbidden();

        $adminInstansi = User::factory()->adminInstansi('instansi01')->create();
        $this->actingAs($adminInstansi);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/pengajuan')->assertOk();
        $this->get('/admin/kuota')->assertOk();
        $this->get('/peserta/bidang')->assertForbidden();
        $this->get('/admin/aktivitas')->assertForbidden();
        $this->get('/admin/kelola-bidang')->assertForbidden();
        $this->get('/admin/kelola-akun')->assertForbidden();
        $this->get('/admin/riwayat-akun')->assertForbidden();
        $this->get('/admin/audit-log')->assertForbidden();
        $this->get('/admin/hak-akses')->assertForbidden();
        $this->get('/admin/laporan')->assertForbidden();

        $superAdmin = User::factory()->superAdmin('super01')->create();
        $this->actingAs($superAdmin);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/aktivitas')->assertOk();
        $this->get('/admin/kelola-bidang')->assertOk();
        $this->get('/admin/kelola-akun')->assertOk();
        $this->get('/admin/riwayat-akun')->assertOk();
        $this->get('/admin/audit-log')->assertOk();
        $this->get('/admin/hak-akses')->assertOk();
        $this->get('/admin/laporan')->assertOk();
    }

    public function test_inactive_admin_account_cannot_login_or_access_panel(): void
    {
        $inactiveAdmin = User::factory()->adminInstansi('nonaktif')->create([
            'password' => Hash::make('Password123!'),
            'is_active' => false,
        ]);

        $this->post('/admin/login', [
            'username' => 'nonaktif',
            'password' => 'Password123!',
        ])->assertSessionHasErrors('username');

        $this->actingAs($inactiveAdmin)
            ->get('/admin/dashboard')
            ->assertRedirect(route('admin.login'));
    }
}
