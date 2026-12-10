<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Masuk') — SIM Kas & SPP PP Al-Maliki 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=4" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <main class="ft-guest-shell">
        <div class="ft-guest-card">
            <div class="text-center mb-4">
                <div class="ft-brand-mark mx-auto mb-3" style="width:58px;height:58px;border-radius:14px;padding:6px;background:#ECFDF5;">
                    @if(!empty($logoUrl))
                        <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 text-success fs-3"></i>
                    @endif
                </div>
                <h1 class="h5 fw-bold mb-1" style="letter-spacing:-0.02em;">@yield('auth_title', 'SIM Kas & SPP Pesantren')</h1>
                <p class="text-ft-secondary mb-0" style="font-size:0.82rem;">@yield('auth_subtitle', 'Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang')</p>
            </div>

            @yield('content')
        </div>

        <footer class="text-center mt-4 ft-guest-footer">
            &copy; {{ date('Y') }} PP Al-Maliki 2 Bahrul Ulum Jombang &middot; Sistem Keuangan Terintegrasi
        </footer>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>
</html>