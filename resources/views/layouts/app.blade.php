<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — SIM Kas & SPP PP Al-Maliki 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=4" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $waIsSimulation = (bool) config('services.fonnte.simulation', true);
    $waHasToken = filled(config('services.fonnte.token'));
    if (! $waIsSimulation && $waHasToken) {
        $waStateClass = 'connected';
        $waStateLabel = 'WA Connected';
    } elseif ($waIsSimulation) {
        $waStateClass = 'simulation';
        $waStateLabel = 'WA Simulasi';
    } else {
        $waStateClass = 'disconnected';
        $waStateLabel = 'WA Disconnected';
    }
@endphp

<div class="ft-shell">
    {{-- Executive Royal Emerald Sidebar (Fixed 260px on Desktop, Offcanvas on Mobile) --}}
    <aside class="ft-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="ftSidebar" aria-labelledby="ftSidebarLabel">
        <div class="ft-sidebar-brand">
            <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 text-decoration-none overflow-hidden">
                <div class="ft-brand-mark">
                    @if(!empty($logoUrl))
                        <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 text-success"></i>
                    @endif
                </div>
                <div class="text-truncate">
                    <div class="ft-brand-name text-truncate" id="ftSidebarLabel">PP Al-Maliki 2</div>
                    <div class="ft-brand-sub text-truncate">SIM Kas &amp; SPP</div>
                </div>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#ftSidebar" aria-label="Tutup menu"></button>
        </div>

        <nav class="ft-sidebar-nav" aria-label="Navigasi Utama">
            <a href="{{ route('dashboard') }}" class="ft-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i>
                <span>Dashboard</span>
            </a>

            @if(auth()->user()->isBendahara())
                <div class="ft-nav-group">Data Master</div>
                <a href="{{ route('tahun-ajaran.index') }}" class="ft-nav-link {{ request()->routeIs('tahun-ajaran.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i>
                    <span>Tahun Ajaran &amp; Tarif</span>
                </a>
                <a href="{{ route('santri.index') }}" class="ft-nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i>
                    <span>Data Santri</span>
                </a>
                <a href="{{ route('kategori-kas.index') }}" class="ft-nav-link {{ request()->routeIs('kategori-kas.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i>
                    <span>Kategori Kas</span>
                </a>
            @endif

            <div class="ft-nav-group">Keuangan &amp; Audit</div>
            <a href="{{ route('spp.index') }}" class="ft-nav-link {{ request()->routeIs('spp.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i>
                <span>Pembayaran SPP</span>
            </a>
            <a href="{{ route('kas.index') }}" class="ft-nav-link {{ request()->routeIs('kas.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i>
                <span>Kas Operasional</span>
            </a>
            <a href="{{ route('audit.index') }}" class="ft-nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i>
                <span>Audit &amp; Rekonsiliasi</span>
            </a>

            <div class="ft-nav-group">Gateway &amp; Laporan</div>
            <a href="{{ route('whatsapp.index') }}" class="ft-nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}">
                <i class="bi bi-whatsapp"></i>
                <span>WhatsApp Gateway</span>
            </a>
            <a href="{{ route('laporan.index') }}" class="ft-nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>Laporan &amp; Ekspor</span>
            </a>

            <div class="ft-nav-group">Pengaturan</div>
            <a href="{{ route('profil.edit') }}" class="ft-nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i>
                <span>Profil &amp; Kata Sandi</span>
            </a>
        </nav>

        <div class="ft-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <a href="{{ route('profil.edit') }}" class="d-flex align-items-center gap-2 text-decoration-none overflow-hidden">
                    <div class="ft-sidebar-avatar">
                        <i class="bi bi-person"></i>
                    </div>
                    <div class="text-truncate">
                        <div class="ft-sidebar-user-name text-truncate">{{ auth()->user()->name }}</div>
                        <div class="ft-sidebar-user-role text-capitalize">{{ auth()->user()->role }}</div>
                    </div>
                </a>
                <form action="{{ route('logout') }}" method="POST" class="flex-shrink-0">
                    @csrf
                    <button type="submit" class="btn-ft-sidebar-logout" title="Keluar">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Main Workspace --}}
    <div class="ft-main-wrap">
        <header class="ft-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-ft-secondary btn-sm d-lg-none px-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#ftSidebar" aria-controls="ftSidebar" aria-label="Buka menu">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="ft-page-title text-truncate">@yield('page_title', 'Dashboard')</h1>
                    @hasSection('page_subtitle')
                        <div class="text-ft-secondary text-truncate" style="font-size:0.76rem;">@yield('page_subtitle')</div>
                    @endif
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                {{-- Indikator Status Koneksi WhatsApp Gateway --}}
                <a href="{{ route('whatsapp.index') }}" class="ft-wa-pill {{ $waStateClass }}" title="Status WhatsApp Gateway — Klik untuk detail">
                    <span class="ft-status-dot {{ $waStateClass }}"></span>
                    <span class="d-none d-sm-inline">{{ $waStateLabel }}</span>
                    <span class="d-inline d-sm-none">WA</span>
                </a>

                {{-- Slot Tombol Aksi Utama Halaman --}}
                @yield('topbar_actions')

                {{-- Badge Role --}}
                <span class="badge-ft {{ auth()->user()->isPengasuh() ? 'badge-ft-info' : 'badge-ft-success' }} d-none d-md-inline-flex text-uppercase">
                    {{ auth()->user()->role }}
                </span>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            <div class="container-fluid px-0" style="max-width: 1360px;">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                        <div class="flex-grow-1">{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-octagon-fill flex-shrink-0"></i>
                        <div class="flex-grow-1">{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                        <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali isian Anda:</div>
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="py-3 px-4 border-top bg-white d-flex justify-content-between align-items-center flex-wrap gap-2" style="font-size:0.76rem;color:#8492A6;">
            <span>&copy; {{ date('Y') }} Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang</span>
            <span>SIM Kas Operasional &amp; SPP &middot; Immutable Audit Trail</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>