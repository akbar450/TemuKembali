@extends('layouts.admin')

@section('title', 'Detail Laporan ' . $report->code)

@php
    $contact = trim($report->reporter_contact);
    $isEmail = filter_var($contact, FILTER_VALIDATE_EMAIL);
    $waNumber = null;
    if (!$isEmail) {
        $digits = preg_replace('/[^0-9]/', '', $contact);
        if (str_starts_with($digits, '0')) {
            $waNumber = '62' . substr($digits, 1);
        } elseif (str_starts_with($digits, '62')) {
            $waNumber = $digits;
        } else {
            $waNumber = $digits;
        }
    }
    $selectedStatus = old('status', '');
@endphp

@section('content')
    <div class="tk-container--narrow mx-auto">
        <a href="{{ route('admin.reports.index') }}" class="d-inline-block mb-3 text-decoration-none" style="font-size: 14px; font-weight: 600; color: var(--biru);">
            ← Kembali ke daftar laporan
        </a>

        {{-- Header Ringkasan --}}
        <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="kode-laporan" style="font-size: 1.15rem;">{{ $report->code }}</span>
                <x-badge-status :status="$report->status" />
            </div>
            <h1 style="font-size: 1.35rem; margin-bottom: 0;">{{ $report->item_name }}</h1>
        </div>

        {{-- Panduan Konfirmasi 24 Jam untuk Admin --}}
        @if ($report->status === 'menunggu_konfirmasi')
            <div class="p-3 mb-4" style="background: rgba(242, 178, 76, 0.16); border: 1.5px solid var(--tag-hilang); border-radius: var(--r-tag);">
                <div style="font-weight: 700; font-size: 15px; color: var(--tinta); margin-bottom: 6px;">
                    Perlu Konfirmasi Pelapor (Batas Waktu 24 Jam)
                </div>
                <p style="font-size: 14px; color: var(--tinta); margin-bottom: 8px; line-height: 1.5;">
                    Jika barang tidak ditemukan dalam waktu 24 jam sejak laporan dibuat (batas: <strong>{{ $report->created_at->addHours(24)->translatedFormat('j F Y, H:i') }} WITA</strong>), maka barang akan dianggap hilang.
                </p>
                <p style="font-size: 13.5px; color: var(--tinta-redup); margin-bottom: 12px; line-height: 1.5;">
                    Sebelum menetapkan status sebagai <strong>Hilang</strong>, hubungi pelapor terlebih dahulu untuk mengantisipasi kemungkinan barang sebenarnya tertinggal di kos, rumah, atau lupa meletakkan barang tersebut. Jika barang ditemukan sendiri oleh pemiliknya, perbarui status ke <strong>Selesai</strong>.
                </p>
                @if ($isEmail)
                    <a href="mailto:{{ $contact }}" class="btn btn-tk-utama" style="min-height: 40px; font-size: 14px;">
                        Hubungi Pelapor via Email ({{ $contact }})
                    </a>
                @elseif ($waNumber)
                    <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" class="btn btn-tk-utama" style="min-height: 40px; font-size: 14px;">
                        Hubungi Pelapor via WhatsApp ({{ $contact }})
                    </a>
                @endif
            </div>
        @endif

        {{-- Bagian Rincian Barang (Read-Only) --}}
        <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
            <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 12px;">Rincian barang</h2>
            <div class="tanda-terima-list p-0 border-0 mb-0">
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Jenis laporan</span>
                    <span class="tanda-terima-value font-weight-bold" style="font-weight: 600;">
                        {{ $report->type === 'lost' ? 'Barang Hilang' : 'Barang Ditemukan' }}
                    </span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Nama barang</span>
                    <span class="tanda-terima-value font-weight-bold" style="font-weight: 700;">{{ $report->item_name }}</span>
                </div>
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
                    <span class="tanda-terima-value">{{ $report->event_date ? $report->event_date->translatedFormat('l, j F Y') : '-' }}</span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Ciri-ciri barang</span>
                    <span class="tanda-terima-value" style="white-space: pre-line;">{{ $report->description }}</span>
                </div>
            </div>
        </div>

        {{-- Informasi Penemuan Barang (jika sudah diisi admin) --}}
        @if ($report->found_location || $report->found_at || $report->found_notes)
            <div style="background: rgba(140, 199, 168, 0.16); border: 1px solid var(--tag-ditemukan); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
                <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 12px;">Keterangan Penemuan Barang</h2>
                <div class="tanda-terima-list p-0 border-0 mb-0" style="background: transparent;">
                    <div class="tanda-terima-row">
                        <span class="tanda-terima-label">Lokasi penemuan</span>
                        <span class="tanda-terima-value">{{ $report->found_location ?? '-' }}</span>
                    </div>
                    <div class="tanda-terima-row">
                        <span class="tanda-terima-label">Waktu penemuan</span>
                        <span class="tanda-terima-value">{{ $report->found_at ? $report->found_at->translatedFormat('j F Y, H:i') . ' WITA' : '-' }}</span>
                    </div>
                    <div class="tanda-terima-row">
                        <span class="tanda-terima-label">Keterangan tambahan</span>
                        <span class="tanda-terima-value" style="white-space: pre-line;">{{ $report->found_notes ?? '-' }}</span>
                    </div>
                </div>
            </div>
        @endif

        {{-- Keterangan Penyelesaian oleh Pemilik Sendiri --}}
        @if ($report->status === 'selesai' && $report->resolution_note)
            <div style="background: rgba(183, 196, 204, 0.22); border: 1px solid var(--garis-tegas); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
                <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 8px;">Keterangan Penyelesaian</h2>
                <p style="font-size: 14px; color: var(--tinta); margin-bottom: 0; white-space: pre-line;">{{ $report->resolution_note }}</p>
            </div>
        @endif

        {{-- Bagian Pelapor (Hanya Terlihat Oleh Admin Sesuai PRD) --}}
        <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
            <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 12px;">Informasi pelapor & verifikasi</h2>
            <div class="tanda-terima-list p-0 border-0 mb-0">
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">PIN Verifikasi (Anti-Klaim Palsu)</span>
                    <span class="tanda-terima-value">
                        <span class="kode-laporan" style="font-size: 1.15rem; color: var(--biru); background: rgba(42, 111, 134, 0.08); padding: 2px 8px; border-radius: 4px;">
                            {{ $report->claim_pin ?? 'Belum ada PIN' }}
                        </span>
                    </span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Nama pelapor</span>
                    <span class="tanda-terima-value">{{ $report->reporter_name }}</span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Peran pelapor</span>
                    <span class="tanda-terima-value">{{ $report->reporter_role_label }}</span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">NIM / NIK</span>
                    <span class="tanda-terima-value">{{ $report->reporter_id_number ?? '-' }}</span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Kontak pelapor</span>
                    <span class="tanda-terima-value">
                        @if ($isEmail)
                            <a href="mailto:{{ $contact }}" style="font-weight: 600;">{{ $contact }}</a>
                        @elseif ($waNumber)
                            <a href="https://wa.me/{{ $waNumber }}" target="_blank" rel="noopener" style="font-weight: 600;">
                                {{ $contact }} (Hubungi WhatsApp)
                            </a>
                        @else
                            <span>{{ $contact }}</span>
                        @endif
                    </span>
                </div>
                <div class="tanda-terima-row">
                    <span class="tanda-terima-label">Waktu laporan</span>
                    <span class="tanda-terima-value">{{ $report->created_at->translatedFormat('j F Y, H:i') }} WITA</span>
                </div>
                @if ($report->lost_confirmed_at)
                    <div class="tanda-terima-row">
                        <span class="tanda-terima-label">Ditetapkan hilang pada</span>
                        <span class="tanda-terima-value">{{ $report->lost_confirmed_at->translatedFormat('j F Y, H:i') }} WITA</span>
                    </div>
                @endif
                @if ($report->returned_at)
                    <div class="tanda-terima-row">
                        <span class="tanda-terima-label">{{ $report->status === 'selesai' ? 'Waktu selesai' : 'Waktu dikembalikan' }}</span>
                        <span class="tanda-terima-value">{{ $report->returned_at->translatedFormat('j F Y, H:i') }} WITA</span>
                    </div>
                @endif
            </div>

            @if ($report->secret_note)
                <div class="mt-3 p-3" style="background: rgba(242, 178, 76, 0.12); border: 1.5px dashed var(--tag-hilang); border-radius: var(--r-kontrol);">
                    <div style="font-weight: 700; font-size: 13px; color: var(--tinta); margin-bottom: 4px;">
                        🔍 Ciri Rahasia untuk Uji Kepemilikan (Tidak Terlihat di Web Publik):
                    </div>
                    <div style="font-size: 14px; color: var(--tinta); line-height: 1.5;">
                        {{ $report->secret_note }}
                    </div>
                </div>
            @endif
        </div>

        {{-- Bagian Ubah Status --}}
        <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 18px 20px; margin-bottom: 24px;">
            <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 12px;">Ubah status laporan</h2>
            
            @if (!auth()->user()->canManageReports())
                <p style="color: var(--tinta-redup); font-size: 14px; margin-bottom: 0;">
                    Akun dengan peran <strong>{{ auth()->user()->role_label }}</strong> hanya memiliki akses baca dan evaluasi laporan (tidak dapat mengubah status).
                </p>
            @elseif ($report->isTerminalStatus())
                <p style="color: var(--tinta-redup); font-size: 14px; margin-bottom: 0;">
                    Status barang ini telah <strong>{{ strtolower($report->status_label) }}</strong> dan tidak dapat diubah lagi.
                </p>
            @elseif (empty($allowedTransitions))
                <p style="color: var(--tinta-redup); font-size: 14px; margin-bottom: 0;">
                    Tidak ada perubahan status yang tersedia.
                </p>
            @else
                <form action="{{ route('admin.reports.update-status', $report->code) }}" method="POST" id="status-form">
                    @csrf
                    @method('PATCH')

                    <div class="form-group mb-3">
                        <label for="status" class="form-label">Status berikutnya</label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="">Pilih status</option>
                            @foreach ($allowedTransitions as $trans)
                                @php
                                    $transLabel = match($trans) {
                                        'hilang' => 'Hilang (Konfirmasi barang benar-benar hilang)',
                                        'ditemukan' => 'Ditemukan (Barang telah ditemukan)',
                                        'dikembalikan' => 'Dikembalikan (Diserahkan di pos)',
                                        'selesai' => 'Selesai (Ditemukan kembali oleh pemilik sendiri)',
                                        default => ucfirst($trans),
                                    };
                                @endphp
                                <option value="{{ $trans }}" {{ $selectedStatus === $trans ? 'selected' : '' }}>
                                    {{ $transLabel }}
                                </option>
                            @endforeach
                        </select>
                        @error('status')
                            <div class="invalid-feedback" role="alert">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- Kolom Wajib Saat Mengubah Status ke "Ditemukan" --}}
                    <div id="found-details-fields" class="p-3 mb-3 {{ $selectedStatus === 'ditemukan' ? '' : 'd-none' }}" style="background: rgba(140, 199, 168, 0.14); border: 1px solid var(--tag-ditemukan); border-radius: var(--r-kontrol);">
                        <div style="font-weight: 700; font-size: 14px; margin-bottom: 10px; color: var(--tinta);">
                            Detail Penemuan Barang (Wajib diisi)
                        </div>
                        <div class="form-group mb-3">
                            <label for="found_location" class="form-label">Lokasi penemuan <span class="wajib">(wajib)</span></label>
                            <input type="text"
                                   id="found_location"
                                   name="found_location"
                                   value="{{ old('found_location', $report->found_location) }}"
                                   class="form-control @error('found_location') is-invalid @enderror"
                                   placeholder="Contoh: Pos Satpam Gedung Utama / Meja Perpustakaan Lt. 2">
                            @error('found_location')
                                <div class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mb-3">
                            <label for="found_at" class="form-label">Waktu penemuan (tanggal & jam) <span class="wajib">(wajib)</span></label>
                            <input type="datetime-local"
                                   id="found_at"
                                   name="found_at"
                                   value="{{ old('found_at', $report->found_at ? $report->found_at->format('Y-m-d\TH:i') : now()->format('Y-m-d\TH:i')) }}"
                                   class="form-control @error('found_at') is-invalid @enderror">
                            @error('found_at')
                                <div class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="form-group mb-0">
                            <label for="found_notes" class="form-label">Keterangan tambahan <span class="wajib">(wajib)</span></label>
                            <textarea id="found_notes"
                                      name="found_notes"
                                      rows="3"
                                      class="form-control @error('found_notes') is-invalid @enderror"
                                      placeholder="Contoh: Diserahkan oleh mahasiswa ke petugas jaga dalam kondisi baik.">{{ old('found_notes', $report->found_notes) }}</textarea>
                            @error('found_notes')
                                <div class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    {{-- Kolom Deskripsi Wajib Saat Mengubah Status ke "Selesai" (Ditemukan Pemilik Sendiri) --}}
                    <div id="resolution-fields" class="p-3 mb-3 {{ $selectedStatus === 'selesai' ? '' : 'd-none' }}" style="background: rgba(183, 196, 204, 0.22); border: 1px solid var(--garis-tegas); border-radius: var(--r-kontrol);">
                        <div style="font-weight: 700; font-size: 14px; margin-bottom: 10px; color: var(--tinta);">
                            Konfirmasi Penyelesaian Laporan (Wajib diisi)
                        </div>
                        <div class="form-group mb-0">
                            <label for="resolution_note" class="form-label">Deskripsi penyelesaian <span class="wajib">(wajib)</span></label>
                            <textarea id="resolution_note"
                                      name="resolution_note"
                                      rows="3"
                                      class="form-control @error('resolution_note') is-invalid @enderror"
                                      placeholder="Barang telah ditemukan oleh pemiliknya sendiri.">{{ old('resolution_note', $report->resolution_note ?: 'Barang telah ditemukan oleh pemiliknya sendiri.') }}</textarea>
                            <span class="form-keterangan">
                                Jelaskan hasil konfirmasi dengan pelapor (misalnya barang tertinggal di kos/rumah dan sudah ditemukan pemiliknya sendiri).
                            </span>
                            @error('resolution_note')
                                <div class="invalid-feedback" role="alert">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <button type="submit" class="btn btn-tk-utama" id="btn-simpan-status">
                        Simpan status
                    </button>
                </form>
            @endif
        </div>

        {{-- Zona Bahaya: Hapus Laporan (Hanya Admin Utama / Least Privilege) --}}
        @if (auth()->user()->canDeleteReports())
            <div style="border-top: 1px solid var(--garis); padding-top: 24px; margin-bottom: 40px;">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 style="font-size: 1rem; color: var(--bahaya); margin-bottom: 4px;">Zona bahaya</h3>
                        <p style="font-size: 13px; color: var(--tinta-redup); margin-bottom: 0;">
                            Laporan ini akan dihapus secara permanen dari sistem.
                        </p>
                    </div>
                    <button type="button" class="btn btn-tk-bahaya" data-dialog-target="dialog-hapus">
                        Hapus laporan
                    </button>
                </div>
            </div>
        @endif
    </div>

    @if (auth()->user()->canDeleteReports())
        {{-- Dialog Konfirmasi Hapus Laporan (Section 5.7) --}}
        <x-dialog-konfirmasi 
            id="dialog-hapus"
            title="Hapus laporan ini?"
            message="Laporan yang sudah dihapus tidak dapat dipulihkan kembali."
            actionText="Hapus laporan"
            actionRoute="{{ route('admin.reports.destroy', $report->code) }}"
            method="DELETE"
            :isDanger="true" />
    @endif
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const statusSelect = document.getElementById('status');
        const foundBox = document.getElementById('found-details-fields');
        const resolutionBox = document.getElementById('resolution-fields');
        const foundLocation = document.getElementById('found_location');
        const foundAt = document.getElementById('found_at');
        const foundNotes = document.getElementById('found_notes');
        const resolutionNote = document.getElementById('resolution_note');

        function toggleConditionalFields() {
            if (!statusSelect) return;
            const val = statusSelect.value;

            const isFound = val === 'ditemukan';
            const isDone = val === 'selesai';

            if (foundBox) foundBox.classList.toggle('d-none', !isFound);
            if (resolutionBox) resolutionBox.classList.toggle('d-none', !isDone);

            if (foundLocation) foundLocation.required = isFound;
            if (foundAt) foundAt.required = isFound;
            if (foundNotes) foundNotes.required = isFound;
            if (resolutionNote) resolutionNote.required = isDone;
        }

        if (statusSelect) {
            statusSelect.addEventListener('change', toggleConditionalFields);
            toggleConditionalFields();
        }
    });
</script>
@endpush
