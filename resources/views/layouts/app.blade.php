<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'E-Bezetting PSDKP Cilacap')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo_PSDKP.png') }}?v=1">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
@php
    $user = auth()->user();
    $user?->loadMissing('roles');
    $canHrAdmin = $user?->canManageKepegawaian() ?? false;
    $isSuperAdmin = $user?->isSuperAdmin() ?? false;
    $kompetensiActive = request()->routeIs('kewenangan.*', 'pengawas-perikanan.*', 'polsus.*', 'ppns.*');
    $rekapActive = request()->routeIs('rekap.*');
    $masterActive = request()->routeIs('master.*', 'pemetaan.*');
@endphp

<div class="app-shell">
    <div id="sidebar-backdrop" class="sidebar-backdrop" aria-hidden="true"></div>

    <aside id="app-sidebar" class="app-sidebar" aria-label="Navigasi Utama">
        <div class="sidebar-brand d-flex align-items-center justify-content-between">
            <div>
                <div class="sidebar-brand-title d-flex align-items-center gap-2">
                    <img src="{{ asset('images/logo_PSDKP.png') }}?v=1" alt="Logo PSDKP Cilacap" class="sidebar-brand-logo" width="30" height="30">
                    <span>E-Bezetting</span>
                </div>
                <div class="sidebar-brand-sub">Pangkalan PSDKP Cilacap</div>
            </div>
            <button type="button" id="sidebar-close-btn" class="btn btn-sm btn-outline-light d-lg-none" aria-label="Tutup menu">
                <i class="bi bi-x-lg" aria-hidden="true"></i>
            </button>
        </div>

        <nav class="sidebar-nav" aria-label="Menu Aplikasi">
            <div class="sidebar-section-label">Utama</div>
            <a href="{{ route('dashboard') }}"
               class="sidebar-link"
               @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                <i class="bi bi-house-door" aria-hidden="true"></i>
                <span>Dashboard</span>
            </a>

            @if ($canHrAdmin)
                <div class="sidebar-section-label">Referensi & Struktur</div>
                <button type="button"
                        class="sidebar-group-btn"
                        aria-expanded="{{ $masterActive ? 'true' : 'false' }}"
                        aria-controls="submenu-master"
                        data-submenu-target="submenu-master">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-database" aria-hidden="true"></i>
                        <span>Master Data</span>
                    </span>
                    <i class="bi bi-chevron-down small" aria-hidden="true"></i>
                </button>
                <ul id="submenu-master" class="sidebar-submenu" @if (! $masterActive) hidden @endif>
                    <li>
                        <a href="{{ route('master.index', ['type' => 'unit-kerja']) }}"
                           class="sidebar-link"
                           @if (request()->routeIs('master.*')) aria-current="page" @endif>
                            <span>Data Master Referensi</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('pemetaan.index') }}"
                           class="sidebar-link"
                           @if (request()->routeIs('pemetaan.*')) aria-current="page" @endif>
                            <span>Pemetaan Unit &amp; Jabatan</span>
                        </a>
                    </li>
                </ul>
            @endif

            <div class="sidebar-section-label">Kepegawaian</div>
            <a href="{{ route('pegawai.index') }}"
               class="sidebar-link"
               @if (request()->routeIs('pegawai.*')) aria-current="page" @endif>
                <i class="bi bi-people" aria-hidden="true"></i>
                <span>Data ASN</span>
            </a>

            <a href="{{ route('peta-jabatan.index') }}"
               class="sidebar-link"
               @if (request()->routeIs('peta-jabatan.*')) aria-current="page" @endif>
                <i class="bi bi-diagram-3" aria-hidden="true"></i>
                <span>Peta Jabatan</span>
            </a>

            <button type="button"
                    class="sidebar-group-btn"
                    aria-expanded="{{ $kompetensiActive ? 'true' : 'false' }}"
                    aria-controls="submenu-kompetensi"
                    data-submenu-target="submenu-kompetensi">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-award" aria-hidden="true"></i>
                    <span>Kewenangan &amp; Kompetensi</span>
                </span>
                <i class="bi bi-chevron-down small" aria-hidden="true"></i>
            </button>
            <ul id="submenu-kompetensi" class="sidebar-submenu" @if (! $kompetensiActive) hidden @endif>
                <li>
                    <a href="{{ route('kewenangan.index') }}" class="sidebar-link" @if (request()->routeIs('kewenangan.*')) aria-current="page" @endif>
                        <span>Data Kewenangan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('pengawas-perikanan.index') }}" class="sidebar-link" @if (request()->routeIs('pengawas-perikanan.*')) aria-current="page" @endif>
                        <span>Pengawas Perikanan</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('polsus.index') }}" class="sidebar-link" @if (request()->routeIs('polsus.*')) aria-current="page" @endif>
                        <span>Data Polsus</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('ppns.index') }}" class="sidebar-link" @if (request()->routeIs('ppns.*')) aria-current="page" @endif>
                        <span>Data PPNS</span>
                    </a>
                </li>
            </ul>

            <div class="sidebar-section-label">Analisis &amp; Pelaporan</div>
            <button type="button"
                    class="sidebar-group-btn"
                    aria-expanded="{{ $rekapActive ? 'true' : 'false' }}"
                    aria-controls="submenu-rekap"
                    data-submenu-target="submenu-rekap">
                <span class="d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line" aria-hidden="true"></i>
                    <span>Rekapitulasi</span>
                </span>
                <i class="bi bi-chevron-down small" aria-hidden="true"></i>
            </button>
            <ul id="submenu-rekap" class="sidebar-submenu" @if (! $rekapActive) hidden @endif>
                <li>
                    <a href="{{ route('rekap.unit-kerja') }}" class="sidebar-link" @if (request()->routeIs('rekap.unit-kerja')) aria-current="page" @endif>
                        <span>PNS/PPPK per Unit Kerja</span>
                    </a>
                </li>
                <li>
                    <a href="{{ route('rekap.jabatan') }}" class="sidebar-link" @if (request()->routeIs('rekap.jabatan')) aria-current="page" @endif>
                        <span>Pegawai per Jabatan</span>
                    </a>
                </li>
            </ul>

            <a href="{{ route('bezetting.index') }}"
               class="sidebar-link"
               @if (request()->routeIs('bezetting.*')) aria-current="page" @endif>
                <i class="bi bi-calculator" aria-hidden="true"></i>
                <span>Bezetting</span>
            </a>

            <a href="{{ route('reports.index') }}"
               class="sidebar-link"
               @if (request()->routeIs('reports.*')) aria-current="page" @endif>
                <i class="bi bi-file-earmark-spreadsheet" aria-hidden="true"></i>
                <span>Laporan</span>
            </a>

            @if ($canHrAdmin || $isSuperAdmin)
                <div class="sidebar-section-label">Administrasi</div>
            @endif

            @if ($canHrAdmin)
                <a href="{{ route('import.index') }}"
                   class="sidebar-link"
                   @if (request()->routeIs('import.*')) aria-current="page" @endif>
                    <i class="bi bi-upload" aria-hidden="true"></i>
                    <span>Impor Excel</span>
                </a>
            @endif

            @if ($isSuperAdmin)
                <a href="{{ route('settings.index') }}"
                   class="sidebar-link"
                   @if (request()->routeIs('settings.*')) aria-current="page" @endif>
                    <i class="bi bi-gear" aria-hidden="true"></i>
                    <span>Pengaturan</span>
                </a>
            @endif
        </nav>
    </aside>

    <div class="app-main">
        <header class="app-topbar d-flex align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <button type="button"
                        id="sidebar-open-btn"
                        class="btn btn-outline-secondary btn-sm d-lg-none"
                        aria-label="Buka menu navigasi"
                        aria-controls="app-sidebar"
                        aria-expanded="false">
                    <i class="bi bi-list fs-5" aria-hidden="true"></i>
                </button>
                <nav aria-label="Breadcrumb" class="min-w-0">
                    <ol class="breadcrumb mb-0 small">
                        <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">E-Bezetting</a></li>
                        @yield('breadcrumb')
                    </ol>
                </nav>
            </div>

            <div class="d-flex align-items-center gap-3 flex-shrink-0">
                <div class="text-end d-none sm-block d-sm-block">
                    <div class="fw-semibold small lh-sm">{{ $user?->name }}</div>
                    <div class="text-muted" style="font-size: 0.72rem;">{{ $user?->primaryRoleLabel() }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST" class="m-0">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1">
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                        <span class="d-none d-md-inline">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="app-content">
            <x-alert />
            @yield('content')
        </main>
    </div>
</div>

{{-- Global Native Confirmation <dialog> (Modern Web Guidance) --}}
<dialog id="global-confirm-dialog" class="ebz-dialog" aria-labelledby="global-confirm-title" closedby="any">
    <div class="p-4">
        <h1 id="global-confirm-title" class="h5 fw-bold mb-2 d-flex align-items-center gap-2 text-danger">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <span>Konfirmasi Tindakan</span>
        </h1>
        <p id="global-confirm-message" class="text-muted mb-4"></p>
        <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-outline-secondary" data-dialog-close autofocus>Batal</button>
            <button type="button" id="global-confirm-proceed" class="btn btn-danger">Ya, Lanjutkan</button>
        </div>
    </div>
</dialog>

@stack('scripts')
</body>
</html>
