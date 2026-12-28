<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;
use Throwable;

class MonitoringController extends Controller
{
    public function index(): View
    {
        $dbStatus = 'connected';
        $dbLatencyMs = null;

        $start = microtime(true);
        try {
            DB::select('SELECT 1');
            $dbLatencyMs = round((microtime(true) - $start) * 1000, 2);
        } catch (Throwable) {
            $dbStatus = 'disconnected';
        }

        $failedLoginsLastHour = AuditLog::where('action', 'login_gagal')
            ->where('created_at', '>=', now()->subHour())
            ->count();

        $rbacDeniedLast24h = AuditLog::where('action', 'akses_ditolak')
            ->where('created_at', '>=', now()->subDay())
            ->count();

        $pendingNearDeadline = Report::where('status', 'menunggu_konfirmasi')
            ->where('created_at', '<=', now()->subHours(12))
            ->count();

        $alerts = [];
        if ($dbStatus !== 'connected') {
            $alerts[] = [
                'level' => 'critical',
                'title' => 'Koneksi Database Terputus',
                'message' => 'Aplikasi tidak dapat menghubungi database PostgreSQL Supabase.',
            ];
        }
        if ($failedLoginsLastHour >= 3) {
            $alerts[] = [
                'level' => 'critical',
                'title' => 'Anomali Percobaan Login Gagal',
                'message' => "Terdapat {$failedLoginsLastHour} percobaan login gagal dalam 1 jam terakhir (ambang batas: >= 3).",
            ];
        }
        if ($rbacDeniedLast24h > 0) {
            $alerts[] = [
                'level' => 'warning',
                'title' => 'Upaya Akses Ditolak (RBAC)',
                'message' => "Tercatat {$rbacDeniedLast24h} percobaan akses tanpa otorisasi dalam 24 jam terakhir.",
            ];
        }
        if ($pendingNearDeadline > 0) {
            $alerts[] = [
                'level' => 'warning',
                'title' => 'Laporan Mendekati Batas Konfirmasi 24 Jam',
                'message' => "{$pendingNearDeadline} laporan berstatus Menunggu Konfirmasi sudah melewati 12 jam.",
            ];
        }

        $metrics = [
            'db_status' => $dbStatus,
            'db_driver' => config('database.default'),
            'db_latency_ms' => $dbLatencyMs,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'memory_mb' => round(memory_get_usage(true) / 1048576, 2),
            'encryption_cipher' => config('app.cipher'),
            'hsts_active' => app()->isProduction() || request()->isSecure(),
            'webhook_configured' => filled(config('services.alert_webhook.url')),
            'counts' => [
                'reports' => Report::count(),
                'categories' => Category::count(),
                'users' => User::count(),
                'audit_logs' => AuditLog::count(),
            ],
        ];

        $recentBackups = AuditLog::whereIn('action', ['backup_diunduh', 'restore_backup', 'simulasi_alert'])
            ->orderByDesc('created_at')
            ->limit(8)
            ->get();

        return view('admin.monitoring.index', compact('metrics', 'alerts', 'recentBackups'));
    }

    public function triggerTestAlert(Request $request): RedirectResponse
    {
        $sentToWebhook = self::notifyWebhook(
            'Simulasi Alert Keamanan TemuKembali',
            'Uji coba pengiriman alert dari dashboard monitoring oleh ' . ($request->user()?->email ?? 'admin') . '.'
        );

        AuditLog::record(
            action: 'simulasi_alert',
            description: $sentToWebhook
                ? 'Simulasi alert dikirim ke dashboard dan webhook eksternal.'
                : 'Simulasi alert dicatat di dashboard monitoring (ALERT_WEBHOOK_URL belum dikonfigurasi).',
            targetType: 'Monitoring',
            request: $request,
        );

        $msg = $sentToWebhook
            ? 'Simulasi alert berhasil dicatat dan dikirim ke webhook.'
            : 'Simulasi alert berhasil dicatat di log monitoring.';

        return back()->with('sukses', $msg);
    }

    public function downloadBackup(Request $request): Response
    {
        $categories = Category::orderBy('id')->get(['id', 'name'])->toArray();
        $reports = Report::orderBy('id')->get()->map(function (Report $r) {
            return [
                'code' => $r->code,
                'claim_pin' => $r->claim_pin,
                'type' => $r->type,
                'status' => $r->status,
                'item_name' => $r->item_name,
                'category_name' => $r->category?->name ?? 'Lainnya',
                'description' => $r->description,
                'secret_note' => $r->secret_note,
                'location' => $r->location,
                'found_location' => $r->found_location,
                'found_at' => $r->found_at?->toIso8601String(),
                'found_notes' => $r->found_notes,
                'resolution_note' => $r->resolution_note,
                'event_date' => $r->event_date?->format('Y-m-d'),
                'reporter_name' => $r->reporter_name,
                'reporter_role' => $r->reporter_role,
                'reporter_id_number' => $r->reporter_id_number,
                'reporter_contact' => $r->reporter_contact,
                'returned_at' => $r->returned_at?->toIso8601String(),
                'lost_confirmed_at' => $r->lost_confirmed_at?->toIso8601String(),
                'created_at' => $r->created_at?->toIso8601String(),
            ];
        })->values()->all();

        $dataBlock = [
            'categories' => $categories,
            'reports' => $reports,
        ];

        $payload = [
            'app' => 'TemuKembali',
            'exported_at' => now()->toIso8601String(),
            'record_counts' => [
                'categories' => count($categories),
                'reports' => count($reports),
            ],
            'integrity_sha256' => hash('sha256', json_encode($dataBlock, JSON_UNESCAPED_UNICODE)),
            'data' => $dataBlock,
        ];

        AuditLog::record(
            action: 'backup_diunduh',
            description: 'Backup JSON diunduh (' . count($reports) . ' laporan, ' . count($categories) . ' kategori).',
            targetType: 'Backup',
            request: $request,
        );

        $filename = 'temukembali-backup-' . now()->format('Ymd-His') . '.json';

        return response(
            json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            200,
            [
                'Content-Type' => 'application/json',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ]
        );
    }

    public function restoreBackup(Request $request): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:5120'],
        ], [
            'backup_file.required' => 'Pilih file backup JSON terlebih dahulu.',
            'backup_file.mimes' => 'File backup harus berformat JSON.',
            'backup_file.max' => 'Ukuran file backup maksimal 5 MB.',
        ]);

        $raw = file_get_contents($request->file('backup_file')->getRealPath());
        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded) || !isset($decoded['data']['categories'], $decoded['data']['reports'], $decoded['integrity_sha256'])) {
            return back()->with('error', 'Format file backup tidak valid atau rusak.');
        }

        $expectedHash = hash('sha256', json_encode($decoded['data'], JSON_UNESCAPED_UNICODE));
        if (!hash_equals($expectedHash, (string) $decoded['integrity_sha256'])) {
            return back()->with('error', 'Verifikasi integritas SHA-256 gagal: file backup telah berubah atau korup.');
        }

        $restoredReports = 0;

        DB::transaction(function () use ($decoded, &$restoredReports) {
            $categoryMap = [];
            foreach ($decoded['data']['categories'] as $catData) {
                if (empty($catData['name'])) {
                    continue;
                }
                $cat = Category::firstOrCreate(['name' => $catData['name']]);
                $categoryMap[$cat->name] = $cat->id;
            }

            foreach ($decoded['data']['reports'] as $repData) {
                if (empty($repData['code']) || empty($repData['item_name'])) {
                    continue;
                }
                $catName = $repData['category_name'] ?? 'Lainnya';
                $categoryId = $categoryMap[$catName] ?? Category::firstOrCreate(['name' => $catName])->id;

                Report::updateOrCreate(
                    ['code' => $repData['code']],
                    [
                        'claim_pin' => $repData['claim_pin'] ?? null,
                        'type' => $repData['type'] ?? 'lost',
                        'status' => $repData['status'] ?? 'hilang',
                        'item_name' => $repData['item_name'],
                        'category_id' => $categoryId,
                        'description' => $repData['description'] ?? '-',
                        'secret_note' => $repData['secret_note'] ?? null,
                        'location' => $repData['location'] ?? '-',
                        'found_location' => $repData['found_location'] ?? null,
                        'found_at' => $repData['found_at'] ?? null,
                        'found_notes' => $repData['found_notes'] ?? null,
                        'resolution_note' => $repData['resolution_note'] ?? null,
                        'event_date' => $repData['event_date'] ?? now()->format('Y-m-d'),
                        'reporter_name' => $repData['reporter_name'] ?? '-',
                        'reporter_role' => $repData['reporter_role'] ?? 'tamu',
                        'reporter_id_number' => $repData['reporter_id_number'] ?? null,
                        'reporter_contact' => $repData['reporter_contact'] ?? '-',
                        'returned_at' => $repData['returned_at'] ?? null,
                        'lost_confirmed_at' => $repData['lost_confirmed_at'] ?? null,
                    ]
                );
                $restoredReports++;
            }
        });

        AuditLog::record(
            action: 'restore_backup',
            description: "Uji/pemulihan restore berhasil memproses {$restoredReports} laporan dengan integritas SHA-256 terverifikasi.",
            targetType: 'Backup',
            request: $request,
        );

        return back()->with('sukses', "Restore berhasil: {$restoredReports} laporan dipulihkan & diverifikasi (SHA-256 valid).");
    }

    public static function notifyWebhook(string $title, string $message): bool
    {
        $url = config('services.alert_webhook.url');
        if (blank($url)) {
            return false;
        }

        try {
            $response = Http::timeout(3)->post($url, [
                'content' => "**[{$title}]** {$message}",
                'text' => "[{$title}] {$message}",
            ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }
}
