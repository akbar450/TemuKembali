<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLog extends Model
{
    public $timestamps = false;

    public const ACTIONS = [
        'login_berhasil' => 'Login Berhasil',
        'login_gagal' => 'Login Gagal',
        'logout' => 'Logout',
        'ubah_status' => 'Ubah Status',
        'ubah_laporan' => 'Ubah Laporan',
        'hapus_laporan' => 'Hapus Laporan',
        'auto_konfirmasi_24_jam' => 'Auto Konfirmasi 24 Jam',
        'akses_ditolak' => 'Akses Ditolak (RBAC)',
        'backup_diunduh' => 'Backup Diunduh',
        'restore_backup' => 'Restore Backup',
        'simulasi_alert' => 'Simulasi Alert',
        'kelola_pengguna' => 'Kelola Pengguna',
    ];

    protected $fillable = [
        'user_id',
        'actor_email',
        'action',
        'target_type',
        'target_code',
        'description',
        'ip_address',
        'user_agent',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getActionLabelAttribute(): string
    {
        return self::ACTIONS[$this->action] ?? ucfirst(str_replace('_', ' ', (string) $this->action));
    }

    public static function record(
        string $action,
        string $description,
        ?string $targetType = null,
        ?string $targetCode = null,
        ?User $actor = null,
        ?string $actorEmail = null,
        ?Request $request = null,
    ): self {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $resolvedActor = $actor ?? auth()->user();

        return static::create([
            'user_id' => $resolvedActor?->id,
            'actor_email' => $actorEmail ?? $resolvedActor?->email ?? 'sistem',
            'action' => $action,
            'target_type' => $targetType,
            'target_code' => $targetCode,
            'description' => $description,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent() ? Str::limit((string) $req->userAgent(), 255) : null,
            'created_at' => now(),
        ]);
    }
}
