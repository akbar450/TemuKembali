@extends('layouts.publik')

@section('title', 'Detail Laporan ' . $report->code)

@php
    $statusText = $report->status_label;
@endphp

@section('content')
    <div class="tk-container--narrow mx-auto">
        <a href="{{ route('report.index') }}" class="d-inline-block mb-3 text-decoration-none" style="font-size: 14px; font-weight: 600; color: var(--biru);">
            ← Kembali ke daftar laporan
        </a>

        {{-- Tag Header Ukuran Penuh (Section 5.6) --}}
        <div class="detail-tag-header tag--{{ $report->status }}">
            <div class="detail-tag-header__stub">
                <span style="font-size: 15px;">{{ $statusText }}</span>
                <span class="kode-laporan" style="font-size: 16px;">{{ $report->code }}</span>
            </div>
            <div class="detail-tag-header__body">
                <h1 style="font-size: 1.5rem; margin-bottom: 0;">{{ $report->item_name }}</h1>
            </div>
        </div>

        {{-- Keterangan Batas Konfirmasi 24 Jam untuk Laporan Kehilangan --}}
        @if ($report->status === 'menunggu_konfirmasi')
            <div class="kotak-petunjuk" style="background: rgba(242, 178, 76, 0.14); border-color: var(--tag-hilang);">
                <div class="kotak-petunjuk__title">Menunggu Konfirmasi (Batas 24 Jam)</div>
                <p class="kotak-petunjuk__text">
                    Jika barang tidak ditemukan dalam waktu 24 jam sejak laporan dibuat, maka barang akan dianggap hilang.
                    <br>
                    <small style="color: var(--tinta-redup);">
                        Batas konfirmasi otomatis: {{ $report->created_at->addHours(24)->translatedFormat('j F Y, H:i') }} WITA.
                    </small>
                </p>
            </div>
        @endif

        {{-- Keterangan Penemuan Barang (jika admin mengubah dari Hilang menjadi Ditemukan) --}}
        @if ($report->found_location || $report->found_at || $report->found_notes)
            <div class="kotak-petunjuk" style="background: rgba(140, 199, 168, 0.18); border-color: var(--tag-ditemukan);">
                <div class="kotak-petunjuk__title">Informasi Penemuan Barang</div>
                <div class="tanda-terima-list p-0 border-0 mb-0" style="background: transparent;">
                    @if ($report->found_location)
                        <div class="tanda-terima-row" style="padding: 8px 0;">
                            <span class="tanda-terima-label">Lokasi penemuan</span>
                            <span class="tanda-terima-value">{{ $report->found_location }}</span>
                        </div>
                    @endif
                    @if ($report->found_at)
                        <div class="tanda-terima-row" style="padding: 8px 0;">
                            <span class="tanda-terima-label">Waktu penemuan</span>
                            <span class="tanda-terima-value">{{ $report->found_at->translatedFormat('j F Y, H:i') }} WITA</span>
                        </div>
                    @endif
                    @if ($report->found_notes)
                        <div class="tanda-terima-row" style="padding: 8px 0;">
                            <span class="tanda-terima-label">Keterangan tambahan</span>
                            <span class="tanda-terima-value" style="white-space: pre-line;">{{ $report->found_notes }}</span>
                        </div>
                    @endif
                </div>
            </div>
        @endif

        {{-- Keterangan Penyelesaian (jika ditemukan kembali oleh pemiliknya sendiri) --}}
        @if ($report->status === 'selesai' && $report->resolution_note)
            <div class="kotak-petunjuk" style="background: rgba(183, 196, 204, 0.22); border-color: var(--tag-kembali);">
                <div class="kotak-petunjuk__title">Laporan Selesai</div>
                <p class="kotak-petunjuk__text" style="white-space: pre-line;">{{ $report->resolution_note }}</p>
            </div>
        @endif

        {{-- Kotak Petunjuk Pengambilan (Paling Penting, Langsung Terlihat) --}}
        <div class="kotak-petunjuk">
            <div class="kotak-petunjuk__title">Petunjuk pengambilan barang</div>
            <p class="kotak-petunjuk__text">
                Untuk mengambil atau menanyakan barang ini, datang ke <strong>{{ $campusPostLocation }}</strong> dan sebutkan kode <strong>{{ $report->code }}</strong> kepada petugas.
            </p>
        </div>

        {{-- Lembar Keterangan Tanda Terima --}}
        <div class="tanda-terima-list">
            <div class="tanda-terima-row">
                <span class="tanda-terima-label">Kategori</span>
                <span class="tanda-terima-value">{{ $report->category->name ?? 'Lainnya' }}</span>
            </div>
            <div class="tanda-terima-row">
                <span class="tanda-terima-label">Lokasi kejadian</span>
                <span class="tanda-terima-value">{{ $report->location }}</span>
            </div>
            <div class="tanda-terima-row">
                <span class="tanda-terima-label">Tanggal kejadian</span>
                <span class="tanda-terima-value">{{ $report->event_date ? $report->event_date->translatedFormat('j F Y') : '-' }}</span>
            </div>
            <div class="tanda-terima-row">
                <span class="tanda-terima-label">Dilaporkan pada</span>
                <span class="tanda-terima-value">{{ $report->created_at->translatedFormat('j F Y, H:i') }} WITA</span>
            </div>
            @if ($report->status === 'dikembalikan' && $report->returned_at)
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Dikembalikan pada</span>
                    <span class="tanda-terima-value">{{ $report->returned_at->translatedFormat('j F Y, H:i') }} WITA</span>
                </div>
            @endif
            @if ($report->status === 'selesai' && $report->returned_at)
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Diselesaikan pada</span>
                    <span class="tanda-terima-value">{{ $report->returned_at->translatedFormat('j F Y, H:i') }} WITA</span>
                </div>
            @endif
        </div>

        {{-- Ciri-ciri Barang / Deskripsi --}}
        <div class="mb-4">
            <h2 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 8px;">Ciri-ciri barang</h2>
            <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 16px; font-size: 15px; line-height: 1.6; white-space: pre-line;">{{ $report->description }}</div>
        </div>
    </div>
@endsection
