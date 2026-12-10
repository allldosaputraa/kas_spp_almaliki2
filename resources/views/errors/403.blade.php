<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Dibatasi | SIM Kas &amp; SPP PP Al-Maliki 2</title>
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
                 style="width:60px;height:60px;background:#FEE2E2;color:#B91C1C;font-size:1.75rem;">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <span class="badge-ft badge-ft-danger mb-2">Error 403</span>
            <h1 class="h5 fw-bold mb-2">Akses Dibatasi</h1>
            <p class="text-ft-secondary mb-4" style="font-size:0.84rem;">
                {{ (isset($exception) && $exception->getMessage()) ? $exception->getMessage() : 'Peran akun Anda tidak memiliki wewenang untuk membuka halaman atau menjalankan tindakan ini.' }}
            </p>
            <div class="d-grid gap-2">
                <a href="{{ url('/dashboard') }}" class="btn btn-ft-primary py-2 fw-semibold">
                    <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
                </a>
            </div>
        </div>
        <footer class="text-center mt-4 ft-guest-footer">
            &copy; {{ date('Y') }} PP Al-Maliki 2 Bahrul Ulum Jombang &middot; Proteksi Multi-Role RBAC
        </footer>
    </main>
</body>
</html>