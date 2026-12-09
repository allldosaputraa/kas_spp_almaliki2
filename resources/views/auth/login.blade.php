<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM Kas & SPP PP Al-Maliki 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f5132 0%, #198754 55%, #d1e7dd 100%);
            display: flex; align-items: center; justify-content: center;
            padding: 16px;
        }
        .login-card { max-width: 430px; width: 100%; border: none; border-radius: 16px; }
    </style>
</head>
<body>
    <div class="card login-card shadow-lg">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                @if(file_exists(public_path('images/logo-pondok.png')))
                    <img src="{{ asset('images/logo-pondok.png') }}" alt="Logo PP Al-Maliki 2" class="mb-3" style="width:76px;height:76px;object-fit:contain;">
                @else
                    <div class="bg-success bg-opacity-10 text-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:68px;height:68px;">
                        <i class="bi bi-bank2 fs-2"></i>
                    </div>
                @endif
                <h5 class="fw-bold mb-1">SIM Kas & SPP Pesantren</h5>
                <p class="text-muted small mb-0">Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang</p>
            </div>

            @if(session('success'))
                <div class="alert alert-success small py-2">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger small py-2">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Username atau Email</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                        <input type="text" name="login" value="{{ old('login') }}" class="form-control" placeholder="bendahara / pengasuh" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kata Sandi</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" placeholder="Masukkan kata sandi" required>
                    </div>
                </div>

                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" name="remember" id="remember">
                    <label class="form-check-label small text-muted" for="remember">Ingat sesi saya</label>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Sistem
                </button>
            </form>
        </div>
    </div>
</body>
</html>