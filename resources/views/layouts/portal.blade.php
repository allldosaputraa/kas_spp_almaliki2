<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Portal Wali Santri') — PP Al-Maliki 2 Bahrul Ulum</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=4" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="ft-portal-wrap">
        <div class="ft-portal-container">
            {{-- Header Identitas Zamrud Mobile-First --}}
            <header class="d-flex align-items-center justify-content-between mb-3 px-1">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <div class="ft-brand-mark" style="width:38px;height:38px;">
                        @if(!empty($logoUrl))
                            <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                        @else
                            <i class="bi bi-bank2 text-success"></i>
                        @endif
                    </div>
                    <div class="min-w-0">
                        <div class="ft-portal-title text-truncate">
                            PP Al-Maliki 2 Bahrul Ulum
                        </div>
                        <div class="ft-portal-subtitle text-truncate">
                            @yield('portal_subtitle', 'Tambakberas, Jombang')
                        </div>
                    </div>
                </div>
                @yield('portal_badge')
            </header>

            @if(session('success'))
                <div class="alert alert-success d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-check-circle-fill flex-shrink-0"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2 mb-3">
                    <i class="bi bi-exclamation-octagon-fill flex-shrink-0"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger mb-3">
                    <div class="fw-semibold mb-1">Periksa kembali data Anda:</div>
                    <ul class="mb-0 ps-3">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')

            <footer class="text-center mt-4 text-ft-muted" style="font-size:0.74rem;">
                <div>Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang</div>
                <div>NSP: 510035170229 &middot; Rekening Resmi: <span class="font-monospace">0111241767</span></div>
            </footer>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>