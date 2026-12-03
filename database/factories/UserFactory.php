<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => null,
            'email' => fake()->unique()->safeEmail(),
            'google_id' => 'google-'.Str::uuid(),
            'avatar' => null,
            'email_verified_at' => now(),
            'password' => null,
            'role' => User::ROLE_PESERTA,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function adminInstansi(string $username = 'admin_test'): static
    {
        return $this->state(fn () => [
            'username' => $username,
            'email' => null,
            'google_id' => null,
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => User::ROLE_ADMIN_INSTANSI,
            'is_active' => true,
        ]);
    }

    public function superAdmin(string $username = 'superadmin_test'): static
    {
        return $this->state(fn () => [
            'username' => $username,
            'email' => null,
            'google_id' => null,
            'password' => static::$password ??= Hash::make('Password123!'),
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
    }
}
