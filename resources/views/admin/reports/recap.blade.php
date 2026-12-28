@extends('layouts.admin')

@section('title', 'Rekapitulasi Bulanan Barang Hilang')

@section('content')
    <div class="d-print-none mb-4">
        <a href="{{ route('admin.reports.index') }}" class="d-inline-block mb-3 text-decoration-none" style="font-size: 14px; font-weight: 600; color: var(--biru);">
            ← Kembali ke kelola laporan
        </a>

        <div class="d-flex flex-wrap justify-content-between align-items-end gap-3">
            <div>
                <h1 style="font-size: 1.5rem; margin-bottom: 4px;">Rekapitulasi Bulanan Laporan Barang Hilang</h1>
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                    Bahan laporan petugas kepada atasan serta evaluasi lokasi rawan kehilangan di kampus.
                </p>
            </div>
            <div class="d-flex flex-wrap align-items-end gap-2">
                <form action="{{ route('admin.reports.recap') }}" method="GET" class="d-flex align-items-end gap-2">
                    <div>
                        <label for="bulan" class="form-label mb-1" style="font-size: 13px;">Pilih Bulan</label>
                        <input type="month" id="bulan" name="bulan" value="{{ $selectedMonth }}" class="form-control" style="min-height: 42px;">
                    </div>
                    <button type="submit" class="btn btn-tk-utama" style="min-height: 42px;">Tampilkan</button>
                </form>
                <button type="button" class="btn btn-tk-sekunder" style="min-height: 42px;" onclick="window.print()">
                    Cetak / Simpan PDF
                </button>
            </div>
        </div>
    </div>

    <div class="rekap-print-area">
        {{-- Kop Laporan Cetak --}}
        <div class="mb-4 pb-3" style="border-bottom: 2px solid var(--garis-tegas);">
            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: var(--tinta-redup); font-weight: 700;">
                Laporan Evaluasi Bulanan — TemuKembali Kampus
            </div>
            <h2 style="font-size: 1.35rem; margin-bottom: 2px; margin-top: 4px;">Periode: {{ $monthLabel }}</h2>
            <div style="font-size: 13px; color: var(--tinta-redup);">
                Dicetak pada {{ now()->translatedFormat('j F Y, H:i') }} WITA
            </div>
        </div>

        {{-- Ringkasan Angka Bulan Ini --}}
        <div class="row g-2 mb-4">
            <div class="col-6 col-lg-3">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <div style="font-size: 12px; font-weight: 700; color: var(--tinta-redup); text-transform: uppercase;">Total Barang Hilang</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $totalLost }}</div>
                    <div style="font-size: 12px; color: var(--tinta-redup);">Laporan kehilangan bulan ini</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <div style="font-size: 12px; font-weight: 700; color: #b7791f; text-transform: uppercase;">Masih Hilang / Konfirmasi</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $statusBreakdown['hilang'] + $statusBreakdown['menunggu_konfirmasi'] }}</div>
                    <div style="font-size: 12px; color: var(--tinta-redup);">{{ $statusBreakdown['menunggu_konfirmasi'] }} menunggu konfirmasi, {{ $statusBreakdown['hilang'] }} hilang</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <div style="font-size: 12px; font-weight: 700; color: #276749; text-transform: uppercase;">Ditemukan / Dikembalikan</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $statusBreakdown['ditemukan'] + $statusBreakdown['dikembalikan'] + $statusBreakdown['selesai'] }}</div>
                    <div style="font-size: 12px; color: var(--tinta-redup);">Termasuk {{ $statusBreakdown['selesai'] }} selesai oleh pemilik</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <div style="font-size: 12px; font-weight: 700; color: var(--bahaya); text-transform: uppercase;">Lokasi Rawan (Berulang)</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: var(--tinta); margin-top: 4px;">{{ $proneLocations->count() }}</div>
                    <div style="font-size: 12px; color: var(--tinta-redup);">Lokasi dengan >= 2 kejadian</div>
                </div>
            </div>
        </div>

        {{-- Sorotan Evaluasi Lokasi Rawan --}}
        <div class="p-3 mb-4" style="background: var(--kartu); border: 1.5px solid {{ $proneLocations->isNotEmpty() ? 'var(--tag-hilang)' : 'var(--garis)' }}; border-radius: var(--r-tag);">
            <h3 style="font-size: 1.05rem; font-weight: 700; margin-bottom: 6px;">Evaluasi & Identifikasi Lokasi Rawan Kehilangan</h3>
            @if ($totalLost === 0)
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                    Tidak ada laporan kehilangan barang pada periode {{ $monthLabel }}. (Tercatat {{ $foundReportsCount }} laporan temuan barang).
                </p>
            @elseif ($proneLocations->isNotEmpty())
                <p style="font-size: 14px; color: var(--tinta); margin-bottom: 8px;">
                    Teridentifikasi <strong>{{ $proneLocations->count() }} lokasi</strong> dengan laporan kehilangan berulang pada bulan {{ $monthLabel }}:
                    <strong>{{ $proneLocations->pluck('location')->join(', ') }}</strong>.
                </p>
                <p style="font-size: 13.5px; color: var(--tinta-redup); margin-bottom: 0;">
                    Rekomendasi pencegahan: Tingkatkan frekuensi patroli keamanan, periksa pencahayaan/CCTV, atau pasang papan imbauan kewaspadaan di area tersebut.
                </p>
            @else
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                    Belum ditemukan pola kehilangan berulang di satu lokasi yang sama pada bulan {{ $monthLabel }} (masing-masing lokasi tercatat maksimal 1 kejadian).
                </p>
            @endif
        </div>

        {{-- Tabel Lokasi Kehilangan & Kategori --}}
        <div class="row g-3 mb-4">
            <div class="col-12 col-lg-7">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 12px;">Rekapitulasi per Lokasi Kejadian</h3>
                    @if ($locationSummary->isEmpty())
                        <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">Belum ada data lokasi.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table-admin" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th scope="col">Lokasi</th>
                                        <th scope="col" style="width: 90px; text-align: center;">Jumlah</th>
                                        <th scope="col" style="width: 90px; text-align: center;">Porsi</th>
                                        <th scope="col" style="width: 150px;">Evaluasi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($locationSummary as $loc)
                                        <tr>
                                            <td class="fw-semibold">{{ $loc['location'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $loc['count'] }}</td>
                                            <td style="text-align: center; color: var(--tinta-redup);">{{ $loc['percentage'] }}%</td>
                                            <td>
                                                @if ($loc['is_prone'])
                                                    <span class="badge-status badge-status--hilang">Rawan / Berulang</span>
                                                @else
                                                    <span style="font-size: 12.5px; color: var(--tinta-redup);">Pantauan normal</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="p-3 h-100" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
                    <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 12px;">Rekapitulasi per Kategori</h3>
                    @if ($categorySummary->isEmpty())
                        <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">Belum ada data kategori.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table-admin" style="margin-bottom: 0;">
                                <thead>
                                    <tr>
                                        <th scope="col">Kategori</th>
                                        <th scope="col" style="width: 80px; text-align: center;">Jumlah</th>
                                        <th scope="col" style="width: 80px; text-align: center;">Porsi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($categorySummary as $cat)
                                        <tr>
                                            <td>{{ $cat['category'] }}</td>
                                            <td style="text-align: center; font-weight: 700;">{{ $cat['count'] }}</td>
                                            <td style="text-align: center; color: var(--tinta-redup);">{{ $cat['percentage'] }}%</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Daftar Rinci Laporan Bulan Ini --}}
        <div class="p-3 mb-4" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
            <h3 style="font-size: 1rem; font-weight: 700; margin-bottom: 12px;">Daftar Rincian Laporan Barang Hilang ({{ $monthLabel }})</h3>
            @if ($lostReports->isEmpty())
                <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">Tidak ada laporan barang hilang pada bulan ini.</p>
            @else
                <div class="table-responsive">
                    <table class="table-admin" style="margin-bottom: 0;">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 110px;">Kode</th>
                                <th scope="col">Nama Barang</th>
                                <th scope="col">Kategori</th>
                                <th scope="col">Lokasi</th>
                                <th scope="col" style="width: 120px;">Tanggal</th>
                                <th scope="col" style="width: 145px;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($lostReports as $rep)
                                <tr>
                                    <td><span class="kode-laporan">{{ $rep->code }}</span></td>
                                    <td class="fw-semibold">{{ $rep->item_name }}</td>
                                    <td style="color: var(--tinta-redup);">{{ $rep->category->name ?? 'Lainnya' }}</td>
                                    <td>{{ $rep->location }}</td>
                                    <td style="color: var(--tinta-redup); font-size: 13px;">{{ $rep->event_date ? $rep->event_date->translatedFormat('j M Y') : '-' }}</td>
                                    <td><x-badge-status :status="$rep->status" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
