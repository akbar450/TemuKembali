@extends('layouts.admin')

@section('title', 'Monitoring, Alerting & Backup')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 style="font-size: 1.5rem; margin-bottom: 2px;">Monitoring, Alerting & Backup</h1>
            <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                Pemantauan kesehatan layanan cloud, deteksi anomali keamanan, dan pencadangan data terverifikasi.
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('health') }}" target="_blank" rel="noopener" class="btn btn-tk-sekunder" style="min-height: 38px; padding: 0 14px; font-size: 14px;">
                Endpoint /health (JSON)
            </a>
            <a href="{{ route('admin.reports.index') }}" class="btn btn-tk-sekunder" style="min-height: 38px; padding: 0 14px; font-size: 14px;">
                ← Daftar laporan
            </a>
        </div>
    </div>

    {{-- Panel Alerting Otomatis --}}
    <div class="p-3 mb-4" style="background: var(--kartu); border: 1.5px solid {{ empty($alerts) ? 'var(--tag-ditemukan)' : 'var(--bahaya)' }}; border-radius: var(--r-tag);">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 0;">
                Status Alerting Keamanan & Operasional
            </h2>
            <form action="{{ route('admin.monitoring.test-alert') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-tk-sekunder" style="min-height: 36px; padding: 0 12px; font-size: 13px;">
                    Uji Simulasi Alert
                </button>
            </form>
        </div>

        @if (empty($alerts))
            <p style="font-size: 14px; color: #276749; margin-bottom: 0;">
                Semua indikator normal: database terhubung, tidak ada lonjakan login gagal, dan seluruh kontrol keamanan aktif.
            </p>
        @else
            <div class="d-flex flex-column gap-2 mt-2">
                @foreach ($alerts as $alert)
                    <div class="p-2 px-3" style="border-radius: var(--r-kontrol); background: {{ $alert['level'] === 'critical' ? 'rgba(179, 57, 47, 0.12)' : 'rgba(242, 178, 76, 0.18)' }}; border-left: 4px solid {{ $alert['level'] === 'critical' ? 'var(--bahaya)' : 'var(--tag-hilang)' }};">
                        <div style="font-weight: 700; font-size: 14px;">{{ $alert['title'] }}</div>
                        <div style="font-size: 13.5px; color: var(--tinta);">{{ $alert['message'] }}</div>
                    </div>
                @endforeach
            </div>
        @endif
        <div style="font-size: 12.5px; color: var(--tinta-redup); margin-top: 8px;">
            Webhook Alert Eksternal (`ALERT_WEBHOOK_URL`): <strong>{{ $metrics['webhook_configured'] ? 'Aktif' : 'Belum dikonfigurasi (mode log internal)' }}</strong>
        </div>
    </div>

    {{-- Metrik Kesehatan Sistem --}}
    <div class="row g-2 mb-4">
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Status Database</div>
                <div style="font-size: 1.4rem; font-weight: 800; color: {{ $metrics['db_status'] === 'connected' ? '#276749' : 'var(--bahaya)' }}; margin-top: 4px;">
                    {{ $metrics['db_status'] === 'connected' ? 'Terhubung' : 'Terputus' }}
                </div>
                <div style="font-size: 12px; color: var(--tinta-redup);">
                    Driver: {{ strtoupper($metrics['db_driver']) }} · {{ $metrics['db_latency_ms'] ?? '-' }} ms
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Enkripsi & TLS</div>
                <div style="font-size: 1.4rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $metrics['encryption_cipher'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">HSTS: {{ $metrics['hsts_active'] ? 'Aktif' : 'Siap (HTTP Lokal)' }}</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Runtime & Memori</div>
                <div style="font-size: 1.4rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">PHP {{ $metrics['php_version'] }}</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">Memori proses: {{ $metrics['memory_mb'] }} MB</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Volume Rekaman</div>
                <div style="font-size: 1.4rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $metrics['counts']['reports'] }} Laporan</div>
                <div style="font-size: 12px; color: var(--tinta-redup);">
                    {{ $metrics['counts']['categories'] }} kategori · {{ $metrics['counts']['audit_logs'] }} log audit
                </div>
            </div>
        </div>
    </div>

    {{-- Backup & Uji Restore --}}
    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-6">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 8px;">Backup Data Terverifikasi (SHA-256)</h2>
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 16px;">
                    Unduh salinan cadangan kategori dan seluruh laporan dalam format JSON disertai hash integritas <strong>SHA-256</strong> (tanpa menyertakan password admin).
                </p>
                <a href="{{ route('admin.backup.download') }}" class="btn btn-tk-utama">
                    Unduh Backup JSON
                </a>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 8px;">Restore / Uji Pemulihan Data</h2>
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 12px;">
                    Unggah file backup JSON untuk memulihkan laporan yang terhapus atau menguji pemulihan bencana (*disaster recovery*). Sistem menolak file jika hash SHA-256 tidak cocok.
                </p>
                <form action="{{ route('admin.backup.restore') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <input type="file"
                               name="backup_file"
                               accept=".json,application/json"
                               class="form-control @error('backup_file') is-invalid @enderror"
                               required>
                        @error('backup_file')
                            <div class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-tk-sekunder">
                        Jalankan Restore & Verifikasi
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Riwayat Backup, Restore & Simulasi Alert --}}
    <div class="p-3 mb-4" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
        <h2 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 12px;">Riwayat Backup, Restore & Alert</h2>
        @if ($recentBackups->isEmpty())
            <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">Belum ada aktivitas backup, restore, atau simulasi alert.</p>
        @else
            <div class="table-responsive">
                <table class="table-admin" style="margin-bottom: 0;">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 160px;">Waktu</th>
                            <th scope="col" style="width: 160px;">Aktivitas</th>
                            <th scope="col" style="width: 170px;">Aktor</th>
                            <th scope="col">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentBackups as $item)
                            <tr>
                                <td style="font-size: 13px; color: var(--tinta-redup);">{{ $item->created_at?->translatedFormat('j M Y, H:i') }}</td>
                                <td><span class="badge-status">{{ $item->action_label }}</span></td>
                                <td style="font-size: 13.5px; font-weight: 600;">{{ $item->actor_email }}</td>
                                <td style="font-size: 13.5px;">{{ $item->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
