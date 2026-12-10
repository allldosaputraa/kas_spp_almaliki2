@extends('layouts.app')

@section('title', 'Profil & Kata Sandi')
@section('page_title', 'Profil Akun & Keamanan')
@section('page_subtitle', 'Kelola identitas pengurus, nomor WhatsApp notifikasi, dan pembaruan kata sandi')

@section('content')
<div class="row g-3">
    {{-- Kiri: Ringkasan Akun & Panduan Keamanan --}}
    <div class="col-12 col-lg-4">
        <div class="ft-card mb-3">
            <div class="ft-card-body text-center">
                <div class="mx-auto mb-3 d-inline-flex align-items-center justify-content-center rounded-circle"
                     style="width:64px;height:64px;background:#ECFDF5;border:1.5px solid #A7F3D0;color:#047857;font-size:1.6rem;">
                    <i class="bi bi-person-badge"></i>
                </div>
                <h2 class="h6 fw-semibold mb-1">{{ $user->name }}</h2>
                <div class="text-ft-secondary font-monospace mb-2" style="font-size:0.78rem;">@{{ $user->username }}</div>
                <span class="badge-ft {{ $user->isPengasuh() ? 'badge-ft-info' : 'badge-ft-success' }} text-uppercase">
                    {{ $user->role }}
                </span>

                <div class="mt-4 pt-3 border-top text-start" style="border-color:#EDF2F7 !important;">
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Email</span>
                        <span class="ft-receipt-value" style="font-size:0.8rem;">{{ $user->email }}</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">WhatsApp</span>
                        <span class="ft-receipt-value font-monospace" style="font-size:0.8rem;">{{ $user->no_wa ?: 'Belum diatur' }}</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Terakhir Diperbarui</span>
                        <span class="ft-receipt-value nominal" style="font-size:0.78rem;">{{ $user->updated_at?->format('d/m/Y H:i') }} WIB</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="ft-card">
            <div class="ft-card-body">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="ft-kpi-icon emerald" style="width:28px;height:28px;font-size:0.85rem;">
                        <i class="bi bi-shield-lock"></i>
                    </span>
                    <h3 class="ft-section-title" style="font-size:0.86rem;">Standar Keamanan Akun</h3>
                </div>
                <ul class="text-ft-secondary mb-0 ps-3" style="font-size:0.78rem;line-height:1.6;">
                    <li>Gunakan kata sandi minimal 8 karakter kombinasi huruf dan angka sebelum naik ke <em>hosting</em> produksi.</li>
                    <li>Nomor WhatsApp Pengasuh digunakan sebagai tujuan default pengiriman laporan ringkas kas.</li>
                    <li>Setiap pembaruan profil dan kata sandi terekam otomatis di <code>audit_logs</code>.</li>
                </ul>
            </div>
        </div>
    </div>

    {{-- Kanan: Form Pembaruan Profil & Ganti Kata Sandi --}}
    <div class="col-12 col-lg-8">
        <form action="{{ route('profil.update') }}" method="POST" class="ft-card">
            @csrf
            @method('PUT')

            <div class="ft-card-header">
                <div>
                    <h2 class="ft-section-title">Informasi Pengurus</h2>
                    <div class="text-ft-secondary" style="font-size:0.76rem;">Nama lengkap tampil pada kop tanda tangan E-Kuitansi &amp; Buku Besar PDF</div>
                </div>
            </div>

            <div class="ft-card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="inpName" class="form-label">Nama Lengkap</label>
                        <input type="text" id="inpName" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="inpUsername" class="form-label">Username Login</label>
                        <input type="text" id="inpUsername" value="{{ $user->username }}" class="form-control font-monospace bg-light" readonly>
                    </div>
                    <div class="col-md-6">
                        <label for="inpEmail" class="form-label">Alamat Email</label>
                        <input type="email" id="inpEmail" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label for="inpWa" class="form-label">Nomor WhatsApp (08... / 628...)</label>
                        <input type="text" id="inpWa" name="no_wa" value="{{ old('no_wa', $user->no_wa) }}" class="form-control font-monospace" placeholder="6281234567890">
                    </div>
                </div>

                <div class="pt-3 border-top" style="border-color:#EDF2F7 !important;">
                    <h3 class="ft-section-title mb-1" style="font-size:0.9rem;">Ubah Kata Sandi</h3>
                    <p class="text-ft-secondary mb-3" style="font-size:0.78rem;">Kosongkan ketiga kolom di bawah ini jika Anda tidak ingin mengganti kata sandi.</p>

                    <div class="row g-3">
                        <div class="col-12">
                            <label for="pwdLama" class="form-label">Kata Sandi Saat Ini</label>
                            <div class="input-group">
                                <input type="password" id="pwdLama" name="password_lama" class="form-control border-end-0" placeholder="Masukkan kata sandi saat ini" autocomplete="current-password">
                                <button type="button" class="btn btn-ft-secondary border-start-0" onclick="toggleFieldPwd('pwdLama', 'icoLama')" tabindex="-1">
                                    <i class="bi bi-eye text-ft-secondary" id="icoLama"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="pwdBaru" class="form-label">Kata Sandi Baru <span class="text-ft-muted">(min. 8 karakter)</span></label>
                            <div class="input-group">
                                <input type="password" id="pwdBaru" name="password_baru" class="form-control border-end-0" placeholder="Kata sandi baru" autocomplete="new-password">
                                <button type="button" class="btn btn-ft-secondary border-start-0" onclick="toggleFieldPwd('pwdBaru', 'icoBaru')" tabindex="-1">
                                    <i class="bi bi-eye text-ft-secondary" id="icoBaru"></i>
                                </button>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label for="pwdKonfirm" class="form-label">Konfirmasi Kata Sandi Baru</label>
                            <div class="input-group">
                                <input type="password" id="pwdKonfirm" name="password_baru_confirmation" class="form-control border-end-0" placeholder="Ulangi kata sandi baru" autocomplete="new-password">
                                <button type="button" class="btn btn-ft-secondary border-start-0" onclick="toggleFieldPwd('pwdKonfirm', 'icoKonfirm')" tabindex="-1">
                                    <i class="bi bi-eye text-ft-secondary" id="icoKonfirm"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="px-4 py-3 border-top d-flex justify-content-end gap-2" style="background:#FCFDFE;border-color:#EDF2F7 !important;border-bottom-left-radius:12px;border-bottom-right-radius:12px;">
                <a href="{{ route('dashboard') }}" class="btn btn-ft-secondary btn-sm">Kembali</a>
                <button type="submit" class="btn btn-ft-primary btn-sm fw-semibold">
                    <i class="bi bi-check-lg me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleFieldPwd(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input || !icon) return;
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