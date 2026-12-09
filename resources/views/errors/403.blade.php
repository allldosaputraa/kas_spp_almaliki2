<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | PP Al-Maliki 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-sm text-center p-4 p-md-5" style="max-width:480px;border-radius:16px;">
        <div class="text-danger mb-3"><i class="bi bi-shield-lock-fill" style="font-size:3.5rem;"></i></div>
        <h4 class="fw-bold mb-2">403 — Akses Dibatasi</h4>
        <p class="text-muted small mb-4">
            {{ $exception->getMessage() ?: 'Peran akun Anda tidak memiliki hak akses untuk membuka halaman atau menjalankan tindakan ini.' }}
        </p>
        <a href="{{ url('/dashboard') }}" class="btn btn-success btn-sm px-4">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Dashboard
        </a>
    </div>
</body>
</html>