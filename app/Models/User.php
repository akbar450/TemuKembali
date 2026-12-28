<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';
    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_PIMPINAN = 'pimpinan';

    public const ROLES = [
        self::ROLE_ADMIN => 'Admin Utama',
        self::ROLE_PETUGAS => 'Petugas Pos',
        self::ROLE_PIMPINAN => 'Pimpinan',
    ];

    protected $attributes = [
        'role' => self::ROLE_ADMIN,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function getRoleLabelAttribute(): string
    {
        return self::ROLES[$this->role ?? self::ROLE_ADMIN] ?? ucfirst((string) $this->role);
    }

    public function hasRole(string ...$roles): bool
    {
        $current = $this->role ?: self::ROLE_ADMIN;

        return in_array($current, $roles, true);
    }

    public function canManageReports(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN, self::ROLE_PETUGAS);
    }

    public function canDeleteReports(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    public function canViewAuditLogs(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }
}
