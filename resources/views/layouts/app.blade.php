<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Dashboard') — SIM Kas & SPP PP Al-Maliki 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f7f6; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        .sidebar { min-height: 100vh; width: 260px; background: linear-gradient(180deg, #0f5132 0%, #0a3622 100%); }
        .sidebar .nav-link { color: rgba(255,255,255,0.82); border-radius: 8px; padding: 9px 14px; margin-bottom: 3px; font-size: 0.94rem; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background-color: rgba(255,255,255,0.16); color: #fff; font-weight: 600; }
        .sidebar .nav-section { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,0.5); padding: 12px 14px 5px; }
        .mobile-nav .nav-link { color: rgba(255,255,255,0.85); border-radius: 8px; padding: 9px 12px; margin-bottom: 3px; }
        .mobile-nav .nav-link:hover, .mobile-nav .nav-link.active { background-color: rgba(255,255,255,0.18); color: #fff; font-weight: 600; }
        .mobile-nav .nav-section { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.08em; color: rgba(255,255,255,0.5); padding: 10px 12px 4px; }
        .card { border: none; border-radius: 12px; box-shadow: 0 2px 10px rgba(0,0,0,0.04); }
        @media (min-width: 992px) { .main-wrapper { margin-left: 260px; } }
    </style>
</head>
<body>
    {{-- Sidebar Desktop --}}
    <aside class="sidebar text-white position-fixed top-0 start-0 d-none d-lg-flex flex-column p-3">
        <div class="d-flex align-items-center gap-2 pb-3 mb-2 border-bottom border-white border-opacity-25">
            <div class="bg-white text-success rounded-3 d-flex align-items-center justify-content-center overflow-hidden flex-shrink-0" style="width:42px;height:42px;">
                @if(file_exists(public_path('images/logo-pondok.png')))
                    <img src="{{ asset('images/logo-pondok.png') }}" alt="Logo PP Al-Maliki 2" style="width:36px;height:36px;object-fit:contain;">
                @else
                    <i class="bi bi-bank2 fs-5"></i>
                @endif
            </div>
            <div>
                <div class="fw-bold lh-1">PP Al-Maliki 2</div>
                <small class="text-white-50">Kas & SPP Bahrul Ulum</small>
            </div>
        </div>

        <nav class="nav flex-column flex-grow-1">
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2 me-2"></i> Dashboard
            </a>

            @if(auth()->user()->isBendahara())
                <div class="nav-section">Data Master</div>
                <a href="{{ route('tahun-ajaran.index') }}" class="nav-link {{ request()->routeIs('tahun-ajaran.*') ? 'active' : '' }}">
                    <i class="bi bi-calendar-check me-2"></i> Tahun Ajaran & Tarif
                </a>
                <a href="{{ route('santri.index') }}" class="nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                    <i class="bi bi-people me-2"></i> Data Santri
                </a>
                <a href="{{ route('kategori-kas.index') }}" class="nav-link {{ request()->routeIs('kategori-kas.*') ? 'active' : '' }}">
                    <i class="bi bi-tags me-2"></i> Kategori Kas
                </a>
            @endif

            <div class="nav-section">Transaksi & Audit</div>
            <a href="{{ route('spp.index') }}" class="nav-link {{ request()->routeIs('spp.*') ? 'active' : '' }}">
                <i class="bi bi-receipt me-2"></i> Pembayaran SPP
            </a>
            <a href="{{ route('kas.index') }}" class="nav-link {{ request()->routeIs('kas.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text me-2"></i> Kas Operasional
            </a>
            <a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                <i class="bi bi-shield-check me-2"></i> Audit & Rekonsiliasi
            </a>

            <div class="nav-section">Komunikasi & Laporan</div>
            <a href="{{ route('whatsapp.index') }}" class="nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}">
                <i class="bi bi-whatsapp me-2"></i> Log WhatsApp Gateway
            </a>
            <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan & Ekspor
            </a>

            <div class="nav-section">Akun</div>
            <a href="{{ route('profil.edit') }}" class="nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear me-2"></i> Profil & Kata Sandi
            </a>
        </nav>

        <div class="pt-3 border-top border-white border-opacity-25">
            <div class="small fw-semibold">{{ auth()->user()->name }}</div>
            <div class="small text-white-50 text-capitalize mb-2">Role: {{ auth()->user()->role }}</div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-outline-light btn-sm w-100">
                    <i class="bi bi-box-arrow-right me-1"></i> Keluar
                </button>
            </form>
        </div>
    </aside>

    {{-- Offcanvas Mobile --}}
    <div class="offcanvas offcanvas-start text-white" style="background:#0f5132;width:270px;" tabindex="-1" id="mobileSidebar">
        <div class="offcanvas-header border-bottom border-white border-opacity-25">
            <h6 class="offcanvas-title fw-bold">
                @if(file_exists(public_path('images/logo-pondok.png')))
                    <img src="{{ asset('images/logo-pondok.png') }}" alt="Logo" style="width:24px;height:24px;object-fit:contain;" class="me-2 bg-white rounded p-1">
                @else
                    <i class="bi bi-bank2 me-2"></i>
                @endif
                PP Al-Maliki 2
            </h6>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">
            <nav class="nav mobile-nav flex-column flex-grow-1">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2 me-2"></i> Dashboard
                </a>

                @if(auth()->user()->isBendahara())
                    <div class="nav-section">Data Master</div>
                    <a href="{{ route('tahun-ajaran.index') }}" class="nav-link {{ request()->routeIs('tahun-ajaran.*') ? 'active' : '' }}">
                        <i class="bi bi-calendar-check me-2"></i> Tahun Ajaran & Tarif
                    </a>
                    <a href="{{ route('santri.index') }}" class="nav-link {{ request()->routeIs('santri.*') ? 'active' : '' }}">
                        <i class="bi bi-people me-2"></i> Data Santri
                    </a>
                    <a href="{{ route('kategori-kas.index') }}" class="nav-link {{ request()->routeIs('kategori-kas.*') ? 'active' : '' }}">
                        <i class="bi bi-tags me-2"></i> Kategori Kas
                    </a>
                @endif

                <div class="nav-section">Transaksi & Audit</div>
                <a href="{{ route('spp.index') }}" class="nav-link {{ request()->routeIs('spp.*') ? 'active' : '' }}">
                    <i class="bi bi-receipt me-2"></i> Pembayaran SPP
                </a>
                <a href="{{ route('kas.index') }}" class="nav-link {{ request()->routeIs('kas.*') ? 'active' : '' }}">
                    <i class="bi bi-journal-text me-2"></i> Kas Operasional
                </a>
                <a href="{{ route('audit.index') }}" class="nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                    <i class="bi bi-shield-check me-2"></i> Audit & Rekonsiliasi
                </a>

                <div class="nav-section">Komunikasi & Laporan</div>
                <a href="{{ route('whatsapp.index') }}" class="nav-link {{ request()->routeIs('whatsapp.*') ? 'active' : '' }}">
                    <i class="bi bi-whatsapp me-2"></i> Log WhatsApp Gateway
                </a>
                <a href="{{ route('laporan.index') }}" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                    <i class="bi bi-file-earmark-bar-graph me-2"></i> Laporan & Ekspor
                </a>

                <div class="nav-section">Akun</div>
                <a href="{{ route('profil.edit') }}" class="nav-link {{ request()->routeIs('profil.*') ? 'active' : '' }}">
                    <i class="bi bi-person-gear me-2"></i> Profil & Kata Sandi
                </a>
            </nav>

            <div class="pt-3 border-top border-white border-opacity-25 mt-3">
                <div class="small fw-semibold">{{ auth()->user()->name }}</div>
                <div class="small text-white-50 text-capitalize mb-2">Role: {{ auth()->user()->role }}</div>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-light btn-sm w-100">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Konten Utama --}}
    <div class="main-wrapper min-vh-100 d-flex flex-column">
        <header class="bg-white border-bottom px-3 px-lg-4 py-3 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-success btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold text-dark">@yield('page_title', 'Dashboard')</h5>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('profil.edit') }}" class="btn btn-light btn-sm border d-none d-sm-inline-flex align-items-center gap-1">
                    <i class="bi bi-person-circle"></i> {{ auth()->user()->username }}
                </a>
                <span class="badge {{ auth()->user()->isPengasuh() ? 'text-bg-primary' : 'text-bg-success' }} text-uppercase">
                    {{ auth()->user()->role }}
                </span>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>Periksa kembali isian Anda:</strong>
                    <ul class="mb-0 mt-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="text-center text-muted small py-3 border-top bg-white">
            &copy; {{ date('Y') }} Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang — SIM Kas Operasional & SPP
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>