@extends('layouts.guest')

@section('title', 'Masuk')
@section('auth_title', 'SIM Kas & SPP Pesantren')
@section('auth_subtitle', 'Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang')

@section('content')
    @if(session('success'))
        <div class="alert alert-success py-2 small mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger py-2 small mb-3 d-flex align-items-center gap-2">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <form method="POST" action="{{ route('login.post') }}">
        @csrf
        <div class="mb-3">
            <label for="login" class="form-label">Username atau Email</label>
            <input type="text" id="login" name="login" value="{{ old('login') }}" class="form-control" placeholder="bendahara / pengasuh" required autofocus>
        </div>

        <div class="mb-3">
            <label for="inputPassword" class="form-label">Kata Sandi</label>
            <div class="input-group">
                <input type="password" name="password" id="inputPassword" class="form-control border-end-0" placeholder="Masukkan kata sandi" required>
                <button type="button" class="btn btn-ft-secondary border-start-0" onclick="togglePwd()" tabindex="-1" aria-label="Tampilkan atau sembunyikan kata sandi">
                    <i class="bi bi-eye text-ft-secondary" id="iconPwd"></i>
                </button>
            </div>
        </div>

        <div class="d-flex justify-content-between align-items-center mb-4">
            <div class="form-check mb-0">
                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                <label class="form-check-label text-ft-secondary" style="font-size:0.82rem;" for="remember">Ingat sesi saya</label>
            </div>
            <span class="text-ft-muted" style="font-size:0.78rem;">
                <i class="bi bi-lock-fill text-success me-1"></i>Terenkripsi
            </span>
        </div>

        <button type="submit" class="btn btn-ft-primary w-100 py-2 fw-semibold">
            Masuk ke Dashboard <i class="bi bi-arrow-right ms-1"></i>
        </button>
    </form>
@endsection

@push('scripts')
<script>
    function togglePwd() {
        const input = document.getElementById('inputPassword');
        const icon = document.getElementById('iconPwd');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash text-ft-secondary';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye text-ft-secondary';
        }
    }
</script>
@endpush