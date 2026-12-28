<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Report;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * Daftar laporan untuk admin
     */
    public function index(Request $request): View
    {
        Report::autoConfirmOverdueLostReports();

        $query = Report::with('category')->latest();

        if ($request->filled('q')) {
            $keyword = trim($request->input('q'));
            $query->where(function ($q) use ($keyword) {
                $q->where('item_name', 'like', "%{$keyword}%")
                  ->orWhere('code', 'like', "%{$keyword}%")
                  ->orWhere('reporter_name', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('kategori')) {
            $query->where('category_id', $request->input('kategori'));
        }

        if ($request->filled('status') && array_key_exists($request->input('status'), Report::STATUSES)) {
            $query->where('status', $request->input('status'));
        }

        $reports = $query->paginate(15)->withQueryString();
        $categories = Category::ordered()->get();

        $counts = Report::selectRaw("
            count(*) as total,
            count(case when status = 'menunggu_konfirmasi' then 1 end) as menunggu_konfirmasi,
            count(case when status = 'hilang' then 1 end) as hilang,
            count(case when status = 'ditemukan' then 1 end) as ditemukan,
            count(case when status = 'dikembalikan' then 1 end) as dikembalikan,
            count(case when status = 'selesai' then 1 end) as selesai
        ")->first();

        $stats = [
            'total' => (int) ($counts->total ?? 0),
            'menunggu_konfirmasi' => (int) ($counts->menunggu_konfirmasi ?? 0),
            'hilang' => (int) ($counts->hilang ?? 0),
            'ditemukan' => (int) ($counts->ditemukan ?? 0),
            'dikembalikan' => (int) ($counts->dikembalikan ?? 0),
            'selesai' => (int) ($counts->selesai ?? 0),
        ];

        return view('admin.reports.index', [
            'reports' => $reports,
            'categories' => $categories,
            'activeCategory' => $request->input('kategori'),
            'activeStatus' => $request->input('status'),
            'keyword' => $request->input('q'),
            'stats' => $stats,
        ]);
    }

    /**
     * Rekapitulasi Bulanan Laporan Barang Hilang (untuk bahan laporan & evaluasi lokasi rawan)
     */
    public function recap(Request $request): View
    {
        Report::autoConfirmOverdueLostReports();

        $monthParam = $request->input('bulan');
        if (is_string($monthParam) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $monthParam)) {
            $selectedMonth = $monthParam;
        } else {
            $selectedMonth = now()->format('Y-m');
        }

        $startDate = Carbon::createFromFormat('Y-m', $selectedMonth)->startOfMonth();
        $endDate = $startDate->copy()->endOfMonth();

        $monthReports = Report::with('category')
            ->whereBetween('event_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->orderByDesc('event_date')
            ->orderByDesc('created_at')
            ->get();

        $lostReports = $monthReports->where('type', 'lost')->values();
        $foundReportsCount = $monthReports->where('type', 'found')->count();

        $totalLost = $lostReports->count();
        $statusBreakdown = [
            'menunggu_konfirmasi' => $lostReports->where('status', 'menunggu_konfirmasi')->count(),
            'hilang' => $lostReports->where('status', 'hilang')->count(),
            'ditemukan' => $lostReports->where('status', 'ditemukan')->count(),
            'dikembalikan' => $lostReports->where('status', 'dikembalikan')->count(),
            'selesai' => $lostReports->where('status', 'selesai')->count(),
        ];

        $locationSummary = $lostReports
            ->groupBy(fn (Report $item) => mb_strtolower(trim($item->location)))
            ->map(function ($group) use ($totalLost) {
                $first = $group->first();
                $count = $group->count();
                return [
                    'location' => trim($first->location),
                    'count' => $count,
                    'percentage' => $totalLost > 0 ? round(($count / $totalLost) * 100, 1) : 0,
                    'is_prone' => $count >= 2,
                    'active_lost' => $group->whereIn('status', ['menunggu_konfirmasi', 'hilang'])->count(),
                    'resolved' => $group->whereIn('status', ['ditemukan', 'dikembalikan', 'selesai'])->count(),
                ];
            })
            ->sortByDesc('count')
            ->values();

        $categorySummary = $lostReports
            ->groupBy(fn (Report $item) => $item->category->name ?? 'Lainnya')
            ->map(function ($group, $catName) use ($totalLost) {
                $count = $group->count();
                return [
                    'category' => $catName,
                    'count' => $count,
                    'percentage' => $totalLost > 0 ? round(($count / $totalLost) * 100, 1) : 0,
                ];
            })
            ->sortByDesc('count')
            ->values();

        $proneLocations = $locationSummary->where('is_prone', true)->values();

        return view('admin.reports.recap', [
            'selectedMonth' => $selectedMonth,
            'monthLabel' => $startDate->translatedFormat('F Y'),
            'lostReports' => $lostReports,
            'foundReportsCount' => $foundReportsCount,
            'totalLost' => $totalLost,
            'statusBreakdown' => $statusBreakdown,
            'locationSummary' => $locationSummary,
            'proneLocations' => $proneLocations,
            'categorySummary' => $categorySummary,
        ]);
    }

    /**
     * Detail dan ubah laporan untuk admin
     */
    public function show(string $code): View
    {
        Report::autoConfirmOverdueLostReports();

        $report = Report::with('category')->where('code', $code)->firstOrFail();
        $categories = Category::ordered()->get();
        $allowedTransitions = $report->allowedStatusTransitions();

        return view('admin.reports.show', compact('report', 'categories', 'allowedTransitions'));
    }

    /**
     * Ubah status laporan (mematuhi aturan transisi, konfirmasi 24 jam, dan detail penemuan)
     */
    public function updateStatus(Request $request, string $code): RedirectResponse
    {
        $report = Report::where('code', $code)->firstOrFail();

        if ($report->isTerminalStatus()) {
            return back()->with('error', 'Status sudah selesai/dikembalikan dan tidak dapat diubah lagi.');
        }

        $allowed = $report->allowedStatusTransitions();
        $validated = $request->validate([
            'status' => ['required', Rule::in($allowed)],
            'found_location' => ['required_if:status,ditemukan', 'nullable', 'string', 'max:255'],
            'found_at' => ['required_if:status,ditemukan', 'nullable', 'date'],
            'found_notes' => ['required_if:status,ditemukan', 'nullable', 'string', 'min:3', 'max:1000'],
            'resolution_note' => ['required_if:status,selesai', 'nullable', 'string', 'min:5', 'max:1000'],
        ], [
            'status.required' => 'Pilih status baru.',
            'status.in' => 'Perubahan status ini tidak diizinkan oleh sistem.',
            'found_location.required_if' => 'Lokasi penemuan wajib diisi saat status diubah ke Ditemukan.',
            'found_at.required_if' => 'Waktu penemuan (tanggal dan jam) wajib diisi.',
            'found_at.date' => 'Format waktu penemuan tidak valid.',
            'found_notes.required_if' => 'Keterangan tambahan penemuan wajib diisi.',
            'found_notes.min' => 'Keterangan tambahan minimal 3 karakter.',
            'resolution_note.required_if' => 'Deskripsi penyelesaian wajib diisi (misalnya barang telah ditemukan oleh pemiliknya sendiri).',
            'resolution_note.min' => 'Deskripsi penyelesaian minimal 5 karakter.',
        ]);

        $oldStatus = $report->status;
        $newStatus = $validated['status'];
        $report->status = $newStatus;

        if ($newStatus === 'hilang') {
            $report->lost_confirmed_at = now();
        } elseif ($newStatus === 'ditemukan') {
            $report->found_location = $validated['found_location'];
            $report->found_at = Carbon::parse($validated['found_at']);
            $report->found_notes = $validated['found_notes'];
        } elseif ($newStatus === 'dikembalikan') {
            $report->returned_at = now();
        } elseif ($newStatus === 'selesai') {
            $report->resolution_note = $validated['resolution_note'];
            $report->returned_at = now();
        }

        $report->save();

        $detailSuffix = match ($newStatus) {
            'ditemukan' => ' (Lokasi penemuan: ' . $report->found_location . ')',
            'selesai' => ' (Keterangan: ' . $report->resolution_note . ')',
            default => '',
        };

        AuditLog::record(
            action: 'ubah_status',
            description: "Status laporan {$report->code} ({$report->item_name}) diubah dari '{$oldStatus}' menjadi '{$newStatus}'{$detailSuffix}.",
            targetType: 'Report',
            targetCode: $report->code,
            request: $request,
        );

        $message = match ($newStatus) {
            'dikembalikan' => 'Ditandai dikembalikan.',
            'selesai' => 'Laporan ditandai selesai.',
            default => 'Status disimpan.',
        };

        return back()->with('sukses', $message);
    }

    /**
     * Ubah isi laporan (perbaikan data / typo)
     */
    public function update(Request $request, string $code): RedirectResponse
    {
        $report = Report::where('code', $code)->firstOrFail();

        $validated = $request->validate([
            'item_name' => ['required', 'string', 'min:3', 'max:100'],
            'category_id' => ['required', 'exists:categories,id'],
            'description' => ['required', 'string', 'min:10'],
            'secret_note' => ['nullable', 'string', 'max:500'],
            'location' => ['required', 'string', 'max:255'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'reporter_name' => ['required', 'string', 'max:100'],
            'reporter_role' => ['nullable', 'in:mahasiswa,dosen,staf,tamu'],
            'reporter_id_number' => ['nullable', 'string', 'max:50'],
            'reporter_contact' => ['required', 'string', 'max:100'],
        ], [
            'item_name.required' => 'Nama barang harus diisi.',
            'category_id.required' => 'Pilih kategori barang.',
            'description.required' => 'Ciri-ciri barang harus diisi.',
            'location.required' => 'Lokasi harus diisi.',
            'event_date.required' => 'Tanggal kejadian harus diisi.',
            'reporter_name.required' => 'Nama pelapor harus diisi.',
            'reporter_contact.required' => 'Kontak pelapor harus diisi.',
        ]);

        $report->update($validated);

        AuditLog::record(
            action: 'ubah_laporan',
            description: "Data rincian laporan {$report->code} ({$report->item_name}) diperbarui oleh admin.",
            targetType: 'Report',
            targetCode: $report->code,
            request: $request,
        );

        return back()->with('sukses', 'Perubahan disimpan.');
    }

    /**
     * Hapus laporan dengan konfirmasi
     */
    public function destroy(Request $request, string $code): RedirectResponse
    {
        $report = Report::where('code', $code)->firstOrFail();
        $itemName = $report->item_name;
        $report->delete();

        AuditLog::record(
            action: 'hapus_laporan',
            description: "Laporan {$code} ({$itemName}) dihapus permanen oleh admin.",
            targetType: 'Report',
            targetCode: $code,
            request: $request,
        );

        return redirect()->route('admin.reports.index')
            ->with('sukses', 'Laporan dihapus.');
    }
}
