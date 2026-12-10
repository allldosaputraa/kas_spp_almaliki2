<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — SIM Kas & SPP PP Al-Maliki 2</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=2" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background-color: #f8fafc;
            background-image: radial-gradient(#cbd5e1 1px, transparent 1px);
            background-size: 24px 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .ft-login-wrap {
            max-width: 420px;
            width: 100%;
        }
        .ft-login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 18px 40px -15px rgba(15, 23, 42, 0.08);
            padding: 36px 32px;
        }
        .ft-logo-box {
            width: 68px;
            height: 68px;
            border-radius: 16px;
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px;
            margin-bottom: 16px;
        }
    </style>
</head>
<body>
    <div class="ft-login-wrap">
        <div class="ft-login-card">
            <div class="text-center mb-4">
                <div class="ft-logo-box">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 text-success fs-2"></i>
                    @endif
                </div>
                <h5 class="fw-bold mb-1" style="letter-spacing:-0.025em;color:#0f172a;">SIM Kas & SPP Pesantren</h5>
                <p class="small mb-0" style="color:#64748b;">Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang</p>
            </div>

            @if(session('success'))
                <div class="alert alert-success py-2 small mb-3">
                    <i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger py-2 small mb-3">
                    <i class="bi bi-exclamation-circle-fill me-1"></i> {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Username atau Email</label>
                    <input type="text" name="login" value="{{ old('login') }}" class="form-control" placeholder="bendahara / pengasuh" required autofocus>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold text-secondary">Kata Sandi</label>
                    <div class="input-group">
                        <input type="password" name="password" id="inputPassword" class="form-control border-end-0" placeholder="Masukkan kata sandi" required>
                        <button type="button" class="btn btn-outline-secondary border-start-0" style="border-color:#cbd5e1;" onclick="togglePwd()" tabindex="-1">
                            <i class="bi bi-eye" id="iconPwd"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small text-muted" for="remember">Ingat sesi saya</label>
                    </div>
                    <span class="small text-muted"><i class="bi bi-lock-fill text-success"></i> Terenkripsi</span>
                </div>

                <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                    Masuk ke Dashboard <i class="bi bi-arrow-right ms-1"></i>
                </button>
            </form>
        </div>

        <div class="text-center mt-4 small" style="color:#94a3b8;font-size:0.76rem;">
            &copy; {{ date('Y') }} PP Al-Maliki 2 Bahrul Ulum &middot; Sistem Keuangan Terintegrasi
        </div>
    </div>

    <script>
        function togglePwd() {
            const input = document.getElementById('inputPassword');
            const icon = document.getElementById('iconPwd');
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                input.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }
    </script>
</body>
</html>