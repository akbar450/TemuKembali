<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#EDF1F2">
    <title>{{ isset($title) ? $title . ' — ' : '' }}Admin TemuKembali</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/base.css') }}?v=2">
    <link rel="stylesheet" href="{{ asset('assets/css/components.css') }}?v=5">
</head>
<body>
    <header class="tk-header">
        <div class="container-fluid px-3 px-lg-4 tk-header__inner">
            <div class="d-flex align-items-center gap-2">
                @auth
                    <button type="button"
                            class="admin-hamburger-btn admin-menu-toggle"
                            id="admin-sidebar-toggle"
                            aria-controls="admin-sidebar"
                            aria-expanded="true"
                            aria-label="Buka atau tutup menu sidebar"
                            title="Buka atau tutup sidebar">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                @endauth
                <a href="{{ route('admin.reports.index') }}" class="tk-brand">TemuKembali Admin</a>
            </div>
        </div>
    </header>

    @auth
        <div class="admin-sidebar-backdrop" id="admin-sidebar-backdrop"></div>
        <div class="admin-shell" id="admin-shell">
            <aside class="admin-sidebar" id="admin-sidebar" aria-label="Menu Navigasi Admin">
                <div class="admin-sidebar__profile">
                    <div class="admin-sidebar__name">{{ auth()->user()->name }}</div>
                    <span class="badge-status" style="background: rgba(42, 111, 134, 0.12); color: var(--biru-tua); font-size: 12px;">
                        {{ auth()->user()->role_label }}
                    </span>
                </div>

                <nav class="admin-sidebar__nav">
                    <a href="{{ route('admin.reports.index') }}"
                       class="admin-sidebar__link {{ request()->routeIs('admin.reports.index', 'admin.reports.show') ? 'active' : '' }}">
                        Daftar Laporan
                    </a>
                    <a href="{{ route('admin.reports.recap') }}"
                       class="admin-sidebar__link {{ request()->routeIs('admin.reports.recap') ? 'active' : '' }}">
                        Rekap Bulanan
                    </a>
                    @if (auth()->user()->canViewAuditLogs())
                        <a href="{{ route('admin.audit-logs.index') }}"
                           class="admin-sidebar__link {{ request()->routeIs('admin.audit-logs.index') ? 'active' : '' }}">
                            Audit Log
                        </a>
                        <a href="{{ route('admin.monitoring.index') }}"
                           class="admin-sidebar__link {{ request()->routeIs('admin.monitoring.index') ? 'active' : '' }}">
                            Monitoring & Backup
                        </a>
                        <a href="{{ route('admin.users.index') }}"
                           class="admin-sidebar__link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            Kelola Pengguna
                        </a>
                    @endif
                </nav>

                <div class="admin-sidebar__footer">
                    <a href="{{ route('home') }}" class="admin-sidebar__link" style="font-size: 13.5px; color: var(--tinta-redup);">
                        ← Lihat Web Publik
                    </a>
                    <form action="{{ route('admin.logout') }}" method="POST" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-tk-sekunder w-100" style="min-height: 40px; font-size: 14px;">
                            Keluar
                        </button>
                    </form>
                </div>
            </aside>

            <div class="admin-content-area">
                <main class="tk-container my-4" id="admin-page-content">
                    @if (session('sukses'))
                        <div class="notifikasi notifikasi--sukses" role="alert">
                            {{ session('sukses') }}
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="notifikasi notifikasi--error" role="alert">
                            {{ session('error') }}
                        </div>
                    @endif

                    @yield('content')
                </main>

                <footer class="tk-footer">
                    <div class="tk-container tk-footer__inner">
                        <span>Panel Pengelola Petugas Kampus</span>
                        <span>Zona waktu: WITA</span>
                    </div>
                </footer>
            </div>
        </div>
    @else
        <main class="tk-container my-4">
            @yield('content')
        </main>
    @endauth

    <script src="{{ asset('assets/js/app.js') }}?v=5"></script>
    @stack('scripts')
</body>
</html>
