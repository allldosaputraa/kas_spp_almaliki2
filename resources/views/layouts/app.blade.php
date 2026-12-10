<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — SIM Kas & SPP PP Al-Maliki 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=2" rel="stylesheet">
</head>
<body>
    {{-- Light Minimalist Sidebar (Desktop) --}}
    <aside class="ft-sidebar d-none d-lg-flex">
        <div class="ft-brand">
            <div class="ft-brand-logo">
                @if($logoUrl)
                    <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                @else
                    <i class="bi bi-bank2 text-success fs-5"></i>
                @endif
            </div>
            <div>
                <div class="ft-brand-title">PP Al-Maliki 2</div>
                <div class="ft-brand-sub">SIM Kas & SPP Bahrul Ulum</div>
            </div>
        </div>

        <nav class="ft-nav-scroll">
            <a href="{{ route('dashboard') }}" class="ft-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> <span>Dashboard</span>
            </a>

            @if(auth()->user()->isBendahara())
                <div class="ft-nav-section">Data Master</div>
                <a href="{{ route('tahun-ajaran.index') }}" class="ft-nav-link {{ request()->routeIs('tahun-ajaran.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar3"></i> <span>Tahun Ajaran & Tarif</span>
                </a>
                <a href="{{ route('santri.index') }}" class="ft-nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                    <i class="bi bi-people"></i> <span>Data Santri</span>
                </a>
                <a href="{{ route('kategori-kas.index') }}" class="ft-nav-link {{ request()->routeIs('kategori-kas.*') ? 'active' : '' }}">
                    <i class="bi bi-tags"></i> <span>Kategori Kas</span>
                </a>
            @endif

            <div class="ft-nav-section">Keuangan & Audit</div>
            <a href="{{ route('spp.index') }}" class="ft-nav-link {{ request()->routeIs('spp.*') ? 'active' : '' }}">
                <i class="bi bi-receipt-cutoff"></i> <span>Pembayaran SPP</span>
            </a>
            <a href="{{ route('kas.index') }}" class="ft-nav-link {{ request()->routeIs('kas.*') ? 'active' : '' }}">
                <i class="bi bi-journal-bookmark"></i> <span>Kas Operasional</span>
            </a>
            <a href="{{ route('audit.index') }}" class="ft-nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i> <span>Audit & Rekonsiliasi</span>
            </a>

            <div class="ft-nav-section">Gateway & Laporan</div>
            <a href="{{ route('whatsapp.index') }}" class="ft-nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}">
                <i class="bi bi-whatsapp"></i> <span>WhatsApp Gateway</span>
            </a>
            <a href="{{ route('laporan.index') }}" class="ft-nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i> <span>Laporan & Ekspor</span>
            </a>

            <div class="ft-nav-section">Pengaturan</div>
            <a href="{{ route('profil.edit') }}" class="ft-nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i> <span>Profil & Kata Sandi</span>
            </a>
        </nav>

        <div class="ft-sidebar-footer">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div class="text-truncate pe-2">
                    <div class="fw-semibold text-truncate" style="font-size:0.82rem;color:#0f172a;">{{ auth()->user()->name }}</div>
                    <div class="text-capitalize" style="font-size:0.72rem;color:#64748b;">{{ auth()->user()->role }}</div>
                </div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm px-2 py-1" title="Keluar dari Sistem">
                        <i class="bi bi-box-arrow-right"></i>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    {{-- Offcanvas Mobile (Light Fintech Style) --}}
    <div class="offcanvas offcanvas-start" style="width:276px;background:#ffffff;" tabindex="-1" id="mobileSidebar">
        <div class="offcanvas-header border-bottom">
            <div class="d-flex align-items-center gap-2">
                <div class="ft-brand-logo" style="width:34px;height:34px;">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo" style="width:100%;height:100%;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 text-success"></i>
                    @endif
                </div>
                <span class="fw-bold" style="font-size:0.92rem;color:#0f172a;">PP Al-Maliki 2</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column p-3">
            <nav class="flex-grow-1">
                <a href="{{ route('dashboard') }}" class="ft-nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2"></i> <span>Dashboard</span>
                </a>

                @if(auth()->user()->isBendahara())
                    <div class="ft-nav-section">Data Master</div>
                    <a href="{{ route('tahun-ajaran.index') }}" class="ft-nav-link {{ request()->routeIs('tahun-ajaran.*') ? 'active' : '' }}">
                        <i class="bi bi-calendar3"></i> <span>Tahun Ajaran & Tarif</span>
                    </a>
                    <a href="{{ route('santri.index') }}" class="ft-nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                        <i class="bi bi-people"></i> <span>Data Santri</span>
                    </a>
                    <a href="{{ route('kategori-kas.index') }}" class="ft-nav-link {{ request()->routeIs('kategori-kas.*') ? 'active' : '' }}">
                        <i class="bi bi-tags"></i> <span>Kategori Kas</span>
                    </a>
                @endif

                <div class="ft-nav-section">Keuangan & Audit</div>
                <a href="{{ route('spp.index') }}" class="ft-nav-link {{ request()->routeIs('spp.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt-cutoff"></i> <span>Pembayaran SPP</span>
                </a>
                <a href="{{ route('kas.index') }}" class="ft-nav-link {{ request()->routeIs('kas.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-bookmark"></i> <span>Kas Operasional</span>
                </a>
                <a href="{{ route('audit.index') }}" class="ft-nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check"></i> <span>Audit & Rekonsiliasi</span>
                </a>

                <div class="ft-nav-section">Gateway & Laporan</div>
                <a href="{{ route('whatsapp.index') }}" class="ft-nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}">
                    <i class="bi bi-whatsapp"></i> <span>WhatsApp Gateway</span>
                </a>
                <a href="{{ route('laporan.index') }}" class="ft-nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph"></i> <span>Laporan & Ekspor</span>
                </a>

                <div class="ft-nav-section">Pengaturan</div>
                <a href="{{ route('profil.edit') }}" class="ft-nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                    <i class="bi bi-sliders"></i> <span>Profil & Kata Sandi</span>
                </a>
            </nav>

            <div class="pt-3 border-top mt-3">
                <div class="small fw-semibold text-dark">{{ auth()->user()->name }}</div>
                <div class="small text-muted text-capitalize mb-2">Role: {{ auth()->user()->role }}</div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Konten Utama --}}
    <div class="ft-main-wrapper">
        <header class="ft-topbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-outline-secondary btn-sm d-lg-none px-2" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div>
                    <h1 class="mb-0 fw-bold" style="font-size:1.1rem;letter-spacing:-0.02em;color:#0f172a;">@yield('page_title', 'Dashboard')</h1>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('profil.edit') }}" class="btn btn-outline-secondary btn-sm d-none d-sm-inline-flex align-items-center gap-2">
                    <i class="bi bi-person-circle text-muted"></i>
                    <span>{{ auth()->user()->username }}</span>
                </a>
                <span class="badge {{ auth()->user()->isPengasuh() ? 'text-bg-primary' : 'text-bg-success' }} text-uppercase">
                    {{ auth()->user()->role }}
                </span>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            <div class="container-fluid px-0" style="max-width: 1400px;">
                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>{{ session('success') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                        <div>{{ session('error') }}</div>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                @endif

                @yield('content')
            </div>
        </main>

        <footer class="text-center small py-3 border-top bg-white" style="color:#94a3b8;font-size:0.78rem;">
            &copy; {{ date('Y') }} Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang &middot; SIM Kas Operasional & SPP
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>