@extends('layouts.admin')

@section('title', 'Kelola Pengguna & RBAC')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 style="font-size: 1.5rem; margin-bottom: 2px;">Kelola Pengguna & Peran (IAM)</h1>
            <p style="font-size: 14px; color: var(--tinta-redup); margin-bottom: 0;">
                Buat akun petugas pos atau pimpinan kampus dengan hak akses sesuai prinsip <em>least privilege</em>.
            </p>
        </div>
        <a href="{{ route('admin.reports.index') }}" class="btn btn-tk-sekunder" style="min-height: 38px; padding: 0 14px; font-size: 14px;">
            ← Daftar laporan
        </a>
    </div>

    {{-- Form Tambah Pengguna Baru --}}
    <div class="p-3 p-md-4 mb-4" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
        <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 14px;">Tambah Akun Pengguna Baru</h2>

        <form action="{{ route('admin.users.store') }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="user-name" class="form-label">Nama lengkap <span class="wajib">(wajib)</span></label>
                    <input type="text"
                           id="user-name"
                           name="name"
                           value="{{ old('name') }}"
                           class="form-control @error('name') is-invalid @enderror"
                           placeholder="Contoh: Budi Petugas Pos 2"
                           required>
                    @error('name')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="user-email" class="form-label">Email login <span class="wajib">(wajib)</span></label>
                    <input type="email"
                           id="user-email"
                           name="email"
                           value="{{ old('email') }}"
                           class="form-control @error('email') is-invalid @enderror"
                           placeholder="Contoh: petugas@kampus.ac.id"
                           required>
                    @error('email')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="user-role" class="form-label">Peran akses (Role) <span class="wajib">(wajib)</span></label>
                    <select id="user-role"
                            name="role"
                            class="form-select @error('role') is-invalid @enderror"
                            required>
                        <option value="petugas" {{ old('role', 'petugas') === 'petugas' ? 'selected' : '' }}>
                            Petugas Pos (Kelola laporan & status, tanpa hapus permanen)
                        </option>
                        <option value="pimpinan" {{ old('role') === 'pimpinan' ? 'selected' : '' }}>
                            Pimpinan (Baca rekap bulanan & laporan saja)
                        </option>
                        <option value="admin" {{ old('role') === 'admin' ? 'selected' : '' }}>
                            Admin Utama (Akses penuh termasuk Audit Log & Monitoring)
                        </option>
                    </select>
                    @error('role')
                        <div class="invalid-feedback" role="alert">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-6">
                    <label for="user-password" class="form-label">Password awal <span class="wajib">(minimal 8 karakter)</span></label>
                    <div class="position-relative">
                        <input type="password"
                               id="user-password"
                               name="password"
                               class="form-control @error('password') is-invalid @enderror"
                               style="padding-right: 46px;"
                               placeholder="Minimal 8 karakter"
                               required>
                        <button type="button"
                                data-toggle-password="user-password"
                                aria-label="Lihat password"
                                aria-pressed="false"
                                title="Lihat password"
                                style="position: absolute; top: 50%; right: 6px; transform: translateY(-50%); width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; background: transparent; border: none; border-radius: var(--r-kontrol); color: var(--tinta-redup); cursor: pointer;">
                            <svg data-eye-show width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg data-eye-hide class="d-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                <line x1="1" y1="1" x2="23" y2="23"></line>
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <div class="invalid-feedback d-block" role="alert">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-tk-utama">
                    Tambah Pengguna
                </button>
            </div>
        </form>
    </div>

    {{-- Daftar Akun Terdaftar --}}
    <div class="p-3 mb-4" style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag);">
        <h2 style="font-size: 1.1rem; font-weight: 700; margin-bottom: 12px;">Daftar Akun Pengelola ({{ $users->count() }})</h2>

        <div class="table-responsive">
            <table class="table-admin" style="margin-bottom: 0;">
                <thead>
                    <tr>
                        <th scope="col">Nama</th>
                        <th scope="col">Email</th>
                        <th scope="col" style="width: 240px;">Peran (RBAC)</th>
                        <th scope="col" style="width: 110px; text-align: center;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $u)
                        @php
                            $isSelf = $u->id === auth()->id();
                        @endphp
                        <tr>
                            <td class="fw-semibold">
                                {{ $u->name }}
                                @if ($isSelf)
                                    <span class="badge-status ms-1" style="background: rgba(42, 111, 134, 0.12); color: var(--biru-tua);">Anda</span>
                                @endif
                            </td>
                            <td style="font-size: 14px;">{{ $u->email }}</td>
                            <td>
                                @if ($isSelf)
                                    <span class="badge-status" style="background: rgba(42, 111, 134, 0.14); color: var(--biru-tua);">
                                        {{ $u->role_label }}
                                    </span>
                                @else
                                    <form action="{{ route('admin.users.update-role', $u) }}" method="POST" class="d-flex gap-1 align-items-center m-0">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="form-select" style="min-height: 36px; padding-top: 4px; padding-bottom: 4px; font-size: 13.5px;">
                                            @foreach ($roles as $roleKey => $roleLabel)
                                                <option value="{{ $roleKey }}" {{ $u->role === $roleKey ? 'selected' : '' }}>
                                                    {{ $roleLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-tk-sekunder" style="min-height: 36px; padding: 0 10px; font-size: 13px;">
                                            Simpan
                                        </button>
                                    </form>
                                @endif
                            </td>
                            <td style="text-align: center;">
                                @if ($isSelf)
                                    <span style="font-size: 12.5px; color: var(--tinta-redup);">Aktif</span>
                                @else
                                    <button type="button"
                                            class="btn btn-tk-bahaya"
                                            style="min-height: 36px; padding: 0 10px; font-size: 13px;"
                                            data-dialog-target="dialog-hapus-user-{{ $u->id }}">
                                        Hapus
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @foreach ($users as $u)
        @if ($u->id !== auth()->id())
            <x-dialog-konfirmasi
                id="dialog-hapus-user-{{ $u->id }}"
                title="Hapus akun {{ $u->email }}?"
                message="Akun ini tidak lagi dapat login ke panel pengelola TemuKembali."
                actionText="Hapus akun"
                actionRoute="{{ route('admin.users.destroy', $u) }}"
                method="DELETE"
                :isDanger="true" />
        @endif
    @endforeach
@endsection
