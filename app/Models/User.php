<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'username',
    'email',
    'google_id',
    'avatar',
    'email_verified_at',
    'password',
    'created_by',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_PESERTA = 'peserta';
    public const ROLE_ADMIN_INSTANSI = 'admin_instansi';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const INTERNAL_ROLES = [
        self::ROLE_ADMIN_INSTANSI,
        self::ROLE_SUPER_ADMIN,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function isPeserta(): bool
    {
        return $this->role === self::ROLE_PESERTA;
    }

    public function isAdminInstansi(): bool
    {
        return $this->role === self::ROLE_ADMIN_INSTANSI;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, self::INTERNAL_ROLES, true);
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => 'Super Admin',
            self::ROLE_ADMIN_INSTANSI => 'Admin Instansi',
            default => 'Peserta PKL',
        };
    }

    /**
     * Tetapkan peran dan status aktif secara eksplisit (tidak melalui mass-assignment).
     */
    public function assignAccess(string $role, bool $isActive): static
    {
        $this->role = $role;
        $this->is_active = $isActive;

        return $this;
    }

    /**
     * Putar remember_token dan cabut sesi aktif di penyimpanan database.
     */
    public function revokeSessions(?string $exceptSessionId = null): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();

        $sessionTable = config('session.table', 'sessions');
        if (config('session.driver') === 'database' && Schema::hasTable($sessionTable)) {
            DB::table($sessionTable)
                ->where('user_id', $this->id)
                ->when($exceptSessionId, fn ($q) => $q->where('id', '!=', $exceptSessionId))
                ->delete();
        }
    }

    public function pengajuans(): HasMany
    {
        return $this->hasMany(Pengajuan::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(self::class, 'created_by');
    }

    public function adminHistories(): HasMany
    {
        return $this->hasMany(AdminAccountHistory::class, 'target_user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }
}
