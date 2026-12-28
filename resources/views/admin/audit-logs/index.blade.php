@extends('layouts.admin')

@section('title', 'Audit Log Aktivitas')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 style="font-size: 1.5rem; margin-bottom: 2px;">Audit Log Aktivitas</h1>
            <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                Rekaman riwayat login admin, perubahan status, penghapusan laporan, dan otomatisasi 24 jam.
            </p>
        </div>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-tk-sekunder" style="min-height: 38px; padding: 0 14px; font-size: 14px;">
            ← Kembali ke daftar laporan
        </a>
    </div>

    {{-- Ringkasan Audit Aktivitas --}}
    <div class="row g-2 mb-4">
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Total Aktivitas</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $stats['total'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">Semua catatan tersimpan</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: #276749; text-transform: uppercase;">Login Berhasil</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $stats['login_berhasil'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">Akses admin terverifikasi</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid {{ $stats['login_gagal'] > 0 ? 'var(--bahaya)' : 'var(--garis)' }}; border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--bahaya); text-transform: uppercase;">Login Gagal</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $stats['login_gagal'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">Pantau anomali akses</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--biru); text-transform: uppercase;">Aktivitas Laporan</div>
                <div style="font-size: 1.65rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $stats['aktivitas_laporan'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">Ubah status, edit & hapus</div>
            </div>
        </div>
    </div>

    {{-- Filter & Pencarian --}}
    <form action="{{ route('admin.audit-logs.index') }}" method="GET" class="mb-4">
        <div class="row g-2">
            <div class="col-12 col-md-6">
                <input type="search"
                       name="q"
                       value="{{ $keyword }}"
                       class="form-control"
                       placeholder="Cari email aktor, kode laporan, IP, atau keterangan...">
            </div>
            <div class="col-12 col-md-4">
                <select name="action" class="form-select">
                    <option value="">Semua jenis aktivitas</option>
                    @foreach ($actions as $key => $label)
                        <option value="{{ $key }}" {{ $activeAction === $key ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="submit" class="btn btn-tk-utama w-100" style="min-height: 48px;">Filter</button>
                @if ($keyword || $activeAction)
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-tk-sekunder" style="min-height: 48px;" title="Reset filter">×</a>
                @endif
            </div>
        </div>
    </form>

    @if ($logs->isEmpty())
        <div class="text-center py-5" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
            <p style="color: var(--tinta-redup); margin-bottom: 0;">Belum ada catatan audit log.</p>
        </div>
    @else
        {{-- Tampilan Desktop --}}
        <div class="d-none d-lg-block table-responsive mb-4">
            <table class="table-admin">
                <thead>
                    <tr>
                        <th scope="col" style="width: 155px;">Waktu (WITA)</th>
                        <th scope="col" style="width: 170px;">Aktivitas</th>
                        <th scope="col" style="width: 170px;">Aktor</th>
                        <th scope="col">Keterangan</th>
                        <th scope="col" style="width: 120px;">Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($logs as $log)
                        @php
                            $badgeStyle = match ($log->action) {
                                'login_gagal', 'hapus_laporan' => 'background: rgba(179, 57, 47, 0.14); color: #8c261e;',
                                'login_berhasil', 'ubah_status' => 'background: rgba(140, 199, 168, 0.35); color: #1b4d3e;',
                                'auto_konfirmasi_24_jam' => 'background: rgba(242, 178, 76, 0.35); color: #744d0c;',
                                default => 'background: rgba(183, 196, 204, 0.4); color: var(--tinta);',
                            };
                        @endphp
                        <tr>
                            <td style="font-size: 13px; color: var(--tinta-redup); white-space: nowrap;">
                                {{ $log->created_at ? $log->created_at->translatedFormat('j M Y, H:i:s') : '-' }}
                            </td>
                            <td>
                                <span class="badge-status" style="{{ $badgeStyle }}">{{ $log->action_label }}</span>
                            </td>
                            <td style="font-size: 13.5px; font-weight: 600;">
                                {{ $log->actor_email ?? 'sistem' }}
                            </td>
                            <td style="font-size: 13.5px;">
                                {{ $log->description }}
                            </td>
                            <td style="font-size: 12.5px; color: var(--tinta-redup); font-family: monospace;">
                                {{ $log->ip_address ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Tampilan Mobile --}}
        <div class="d-lg-none d-flex flex-column gap-2 mb-4">
            @foreach ($logs as $log)
                <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 14px;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="fw-bold" style="font-size: 13px;">{{ $log->action_label }}</span>
                        <span style="font-size: 12px; color: var(--tinta-redup);">
                            {{ $log->created_at ? $log->created_at->translatedFormat('j M Y, H:i') : '-' }}
                        </span>
                    </div>
                    <div style="font-size: 13.5px; margin-bottom: 6px;">{{ $log->description }}</div>
                    <div class="d-flex justify-content-between" style="font-size: 12px; color: var(--tinta-redup);">
                        <span>{{ $log->actor_email ?? 'sistem' }}</span>
                        <span>IP: {{ $log->ip_address ?? '-' }}</span>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($logs->hasPages())
            <nav class="pagination-nav" aria-label="Navigasi halaman audit log">
                @if ($logs->onFirstPage())
                    <span class="btn btn-tk-sekunder" aria-disabled="true" style="opacity: 0.4; cursor: not-allowed;">Sebelumnya</span>
                @else
                    <a href="{{ $logs->previousPageUrl() }}" class="btn btn-tk-sekunder" rel="prev">Sebelumnya</a>
                @endif

                <span class="pagination-info">
                    Halaman {{ $logs->currentPage() }} dari {{ $logs->lastPage() }}
                </span>

                @if ($logs->hasMorePages())
                    <a href="{{ $logs->nextPageUrl() }}" class="btn btn-tk-sekunder" rel="next">Berikutnya</a>
                @else
                    <span class="btn btn-tk-sekunder" aria-disabled="true" style="opacity: 0.4; cursor: not-allowed;">Berikutnya</span>
                @endif
            </nav>
        @endif
    @endif
@endsection
