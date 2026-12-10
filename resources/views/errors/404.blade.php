<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 — Halaman Tidak Ditemukan | SIM Kas &amp; SPP PP Al-Maliki 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=4" rel="stylesheet">
</head>
<body>
    <main class="ft-guest-shell">
        <div class="ft-guest-card text-center">
            <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                 style="width:60px;height:60px;background:#FEF3C7;color:#B45309;font-size:1.75rem;">
                <i class="bi bi-compass"></i>
            </div>
            <span class="badge-ft badge-ft-warning mb-2">Error 404</span>
            <h1 class="h5 fw-bold mb-2">Tautan Tidak Ditemukan</h1>
            <p class="text-ft-secondary mb-4" style="font-size:0.84rem;">
                Halaman atau tautan <em>Magic Link</em> yang Anda buka tidak tersedia, salah ketik, atau sudah tidak berlaku.
            </p>
            <div class="d-grid gap-2">
                <a href="{{ url('/') }}" class="btn btn-ft-primary py-2 fw-semibold">
                    <i class="bi bi-house me-1"></i> Ke Halaman Utama
                </a>
            </div>
        </div>
        <footer class="text-center mt-4 ft-guest-footer">
            &copy; {{ date('Y') }} PP Al-Maliki 2 Bahrul Ulum Jombang &middot; SIM Kas Operasional &amp; SPP
        </footer>
    </main>
</body>
</html>