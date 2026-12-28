<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->orderByDesc('created_at')->orderByDesc('id');

        if ($request->filled('action') && array_key_exists($request->input('action'), AuditLog::ACTIONS)) {
            $query->where('action', $request->input('action'));
        }

        if ($request->filled('q')) {
            $keyword = trim($request->input('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('actor_email', 'like', "%{$keyword}%")
                  ->orWhere('target_code', 'like', "%{$keyword}%")
                  ->orWhere('description', 'like', "%{$keyword}%")
                  ->orWhere('ip_address', 'like', "%{$keyword}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $counts = AuditLog::selectRaw("
            count(*) as total,
            count(case when action = 'login_berhasil' then 1 end) as login_berhasil,
            count(case when action = 'login_gagal' then 1 end) as login_gagal,
            count(case when action in ('ubah_status', 'ubah_laporan', 'hapus_laporan', 'auto_konfirmasi_24_jam') then 1 end) as aktivitas_laporan
        ")->first();

        $stats = [
            'total' => (int) ($counts->total ?? 0),
            'login_berhasil' => (int) ($counts->login_berhasil ?? 0),
            'login_gagal' => (int) ($counts->login_gagal ?? 0),
            'aktivitas_laporan' => (int) ($counts->aktivitas_laporan ?? 0),
        ];

        return view('admin.audit-logs.index', [
            'logs' => $logs,
            'actions' => AuditLog::ACTIONS,
            'activeAction' => $request->input('action'),
            'keyword' => $request->input('q'),
            'stats' => $stats,
        ]);
    }
}
