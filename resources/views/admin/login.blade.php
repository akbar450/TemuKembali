@extends('layouts.publik')

@section('title', 'Masuk Petugas')

@section('content')
    <div class="d-flex align-items-center justify-content-center" style="min-height: 60vh;">
        <div style="max-width: 400px; width: 100%;">
            <div style="background: var(--kartu); border: 1px solid var(--garis); border-radius: var(--r-tag); padding: 28px 24px;">
                <h1 style="font-size: 1.5rem; margin-bottom: 6px;">Masuk admin</h1>
                <p style="color: var(--tinta-redup); font-size: 14px; margin-bottom: 20px;">
                    Akses khusus petugas kampus pengelola barang hilang dan temuan.
                </p>

                @if ($errors->any())
                    <div class="notifikasi notifikasi--error" role="alert" style="margin-bottom: 16px; padding: 10px 14px; font-size: 14px;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('admin.login.submit') }}" method="POST" autocomplete="on">
                    @csrf

                    <div class="form-group mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="{{ old('email') }}" 
                               class="form-control @error('email') is-invalid @enderror" 
                               required 
                               autofocus 
                               autocomplete="username">
                    </div>

                    <div class="form-group mb-4">
                        <label for="password" class="form-label">Password</label>
                        <div class="position-relative">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   class="form-control" 
                                   style="padding-right: 46px;"
                                   required 
                                   autocomplete="current-password">
                            <button type="button"
                                    id="togglePassword"
                                    aria-label="Lihat password"
                                    aria-pressed="false"
                                    title="Lihat password"
                                    style="position: absolute; top: 50%; right: 6px; transform: translateY(-50%); width: 38px; height: 38px; display: inline-flex; align-items: center; justify-content: center; background: transparent; border: none; border-radius: var(--r-kontrol); color: var(--tinta-redup); cursor: pointer;">
                                <svg id="icon-eye-show" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                    <circle cx="12" cy="12" r="3"></circle>
                                </svg>
                                <svg id="icon-eye-hide" class="d-none" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                                    <line x1="1" y1="1" x2="23" y2="23"></line>
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-tk-utama w-100">
                        Masuk
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('togglePassword');
        const passInput = document.getElementById('password');
        const iconShow = document.getElementById('icon-eye-show');
        const iconHide = document.getElementById('icon-eye-hide');

        if (toggleBtn && passInput && iconShow && iconHide) {
            toggleBtn.addEventListener('click', function () {
                const isHidden = passInput.type === 'password';
                passInput.type = isHidden ? 'text' : 'password';
                iconShow.classList.toggle('d-none', isHidden);
                iconHide.classList.toggle('d-none', !isHidden);
                toggleBtn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
                const label = isHidden ? 'Sembunyikan password' : 'Lihat password';
                toggleBtn.setAttribute('aria-label', label);
                toggleBtn.setAttribute('title', label);
            });
        }
    });
</script>
@endpush
