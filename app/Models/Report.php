<?php

namespace App\Models;

use App\Casts\SafeEncrypted;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Report extends Model
{
    public const STATUSES = [
        'menunggu_konfirmasi' => 'Menunggu Konfirmasi',
        'hilang' => 'Hilang',
        'ditemukan' => 'Ditemukan',
        'dikembalikan' => 'Dikembalikan',
        'selesai' => 'Selesai',
    ];

    public const TERMINAL_STATUSES = [
        'dikembalikan',
        'selesai',
    ];

    public const ROLES = [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'staf' => 'Staf',
        'tamu' => 'Tamu',
    ];

    protected $fillable = [
        'code',
        'claim_pin',
        'type',
        'status',
        'item_name',
        'category_id',
        'description',
        'secret_note',
        'location',
        'found_location',
        'found_at',
        'found_notes',
        'resolution_note',
        'event_date',
        'reporter_name',
        'reporter_contact',
        'reporter_role',
        'reporter_id_number',
        'returned_at',
        'lost_confirmed_at',
    ];

    public function getReporterRoleLabelAttribute(): string
    {
        return self::ROLES[$this->reporter_role] ?? ($this->reporter_role ? ucfirst($this->reporter_role) : '-');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    protected function casts(): array
    {
        return [
            'claim_pin' => SafeEncrypted::class,
            'secret_note' => SafeEncrypted::class,
            'reporter_id_number' => SafeEncrypted::class,
            'reporter_contact' => SafeEncrypted::class,
            'event_date' => 'date',
            'found_at' => 'datetime',
            'returned_at' => 'datetime',
            'lost_confirmed_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public static function generateUniqueCode(): string
    {
        do {
            // format: TK-5 karakter huruf besar dan angka tanpa karakter ambigu
            $code = 'TK-' . strtoupper(Str::random(5));
        } while (static::where('code', $code)->exists());

        return $code;
    }

    public static function generateClaimPin(): string
    {
        return sprintf('%04d', random_int(1000, 9999));
    }

    /**
     * Jika barang tidak ditemukan dalam 24 jam sejak laporan dibuat,
     * status otomatis ditetapkan menjadi hilang.
     * shortcut: dijalankan lazy saat data dibaca karena hosting Free Tier hanya memakai satu container web tanpa cron worker terpisah.
     */
    public static function autoConfirmOverdueLostReports(): int
    {
        $overdue = static::where('status', 'menunggu_konfirmasi')
            ->where('created_at', '<=', now()->subHours(24))
            ->get(['id', 'code', 'item_name']);

        if ($overdue->isEmpty()) {
            return 0;
        }

        $now = now();
        $updated = static::whereIn('id', $overdue->pluck('id'))
            ->where('status', 'menunggu_konfirmasi')
            ->update([
                'status' => 'hilang',
                'lost_confirmed_at' => $now,
            ]);

        if ($updated > 0) {
            foreach ($overdue as $rep) {
                AuditLog::record(
                    action: 'auto_konfirmasi_24_jam',
                    description: "Status laporan {$rep->code} ({$rep->item_name}) otomatis ditetapkan menjadi 'hilang' setelah melewati 24 jam.",
                    targetType: 'Report',
                    targetCode: $rep->code,
                    actorEmail: 'sistem',
                );
            }
        }

        return $updated;
    }

    public function isTerminalStatus(): bool
    {
        return in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function allowedStatusTransitions(): array
    {
        return match ($this->status) {
            'menunggu_konfirmasi' => ['hilang', 'ditemukan', 'selesai'],
            'hilang' => ['ditemukan', 'dikembalikan', 'selesai'],
            'ditemukan' => ['dikembalikan'],
            default => [],
        };
    }
}
