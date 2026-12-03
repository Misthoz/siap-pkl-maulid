<?php

namespace Database\Seeders;

use App\Models\AdminAccountHistory;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $superPassword = $this->resolveSeedPassword('SEED_SUPERADMIN_PASSWORD', 'Super Admin');
        $adminPassword = $this->resolveSeedPassword('SEED_ADMIN_PASSWORD', 'Admin Instansi');

        $superAdmin = User::where('username', 'superadmin')->first();
        $superCreated = false;

        if (!$superAdmin) {
            $superAdmin = new User([
                'name' => 'Super Admin Disperkim',
                'username' => 'superadmin',
                'email' => null,
                'password' => Hash::make($superPassword),
            ]);
            $superAdmin->assignAccess(User::ROLE_SUPER_ADMIN, true);
            $superAdmin->save();
            $superCreated = true;
        }

        if ($superCreated) {
            AdminAccountHistory::create([
                'target_user_id' => $superAdmin->id,
                'actor_id' => $superAdmin->id,
                'aksi' => 'dibuat',
                'perubahan' => [
                    'username' => $superAdmin->username,
                    'role' => $superAdmin->role,
                    'is_active' => $superAdmin->is_active,
                ],
                'keterangan' => 'Akun Super Admin awal dibuat oleh seeder sistem.',
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $superAdmin->id,
                'actor_name' => 'Sistem Seeder',
                'actor_role' => User::ROLE_SUPER_ADMIN,
                'action' => 'admin_account.seeded',
                'target_type' => 'User',
                'target_id' => $superAdmin->id,
                'description' => 'Akun awal Super Admin (superadmin) diinisialisasi.',
                'created_at' => now(),
            ]);
        }

        $adminInstansi = User::where('username', 'admininstansi')->first();
        $adminCreated = false;

        if (!$adminInstansi) {
            $adminInstansi = new User([
                'name' => 'Admin Instansi Disperkim',
                'username' => 'admininstansi',
                'email' => null,
                'password' => Hash::make($adminPassword),
                'created_by' => $superAdmin->id,
            ]);
            $adminInstansi->assignAccess(User::ROLE_ADMIN_INSTANSI, true);
            $adminInstansi->save();
            $adminCreated = true;
        }

        if ($adminCreated) {
            AdminAccountHistory::create([
                'target_user_id' => $adminInstansi->id,
                'actor_id' => $superAdmin->id,
                'aksi' => 'dibuat',
                'perubahan' => [
                    'username' => $adminInstansi->username,
                    'role' => $adminInstansi->role,
                    'is_active' => $adminInstansi->is_active,
                ],
                'keterangan' => 'Akun Admin Instansi awal dibuat oleh seeder sistem.',
                'created_at' => now(),
            ]);

            AuditLog::create([
                'user_id' => $superAdmin->id,
                'actor_name' => 'Sistem Seeder',
                'actor_role' => User::ROLE_SUPER_ADMIN,
                'action' => 'admin_account.seeded',
                'target_type' => 'User',
                'target_id' => $adminInstansi->id,
                'description' => 'Akun awal Admin Instansi (admininstansi) diinisialisasi.',
                'created_at' => now(),
            ]);
        }
    }

    private function resolveSeedPassword(string $envKey, string $label): string
    {
        $configured = env($envKey);

        if (app()->isProduction()) {
            if (!is_string($configured) || strlen($configured) < 12 || $configured === 'Password123!') {
                throw new RuntimeException(
                    "{$envKey} wajib diisi minimal 12 karakter (tidak boleh password bawaan) sebelum menjalankan AdminSeeder untuk {$label} di lingkungan produksi."
                );
            }

            return $configured;
        }

        return is_string($configured) && $configured !== '' ? $configured : 'Password123!';
    }
}
