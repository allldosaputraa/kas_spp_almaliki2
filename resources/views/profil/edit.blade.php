@extends('layouts.app')

@section('title', 'Profil & Kata Sandi')
@section('page_title', 'Pengaturan Profil Akun & Kata Sandi')

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-lg-7">
        <div class="card p-4">
            <h6 class="fw-bold mb-1">Informasi Akun Pengurus</h6>
            <p class="small text-muted mb-3">Perbarui nama tampilan, nomor WhatsApp (digunakan untuk menerima ringkasan laporan kas bagi Pengasuh), atau ganti kata sandi akun.</p>

            <form action="{{ route('profil.update') }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Username (Login)</label>
                        <input type="text" class="form-control bg-light" value="{{ $user->username }}" readonly>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Peran (Role)</label>
                        <input type="text" class="form-control bg-light text-uppercase" value="{{ $user->role }}" readonly>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Nomor WhatsApp (08... / 628...)</label>
                        <input type="text" name="no_wa" class="form-control" value="{{ old('no_wa', $user->no_wa) }}" placeholder="6281234567890">
                    </div>
                </div>

                <hr class="my-4">
                <h6 class="fw-bold mb-1">Ubah Kata Sandi (Opsional)</h6>
                <p class="small text-muted mb-3">Kosongkan bagian di bawah jika tidak ingin mengubah kata sandi saat ini.</p>

                <div class="row g-3 mb-4">
                    <div class="col-md-12">
                        <label class="form-label small fw-semibold">Kata Sandi Saat Ini</label>
                        <input type="password" name="password_lama" class="form-control" placeholder="Masukkan kata sandi lama">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kata Sandi Baru (Min. 8 karakter)</label>
                        <input type="password" name="password_baru" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ulangi Kata Sandi Baru</label>
                        <input type="password" name="password_baru_confirmation" class="form-control">
                    </div>
                </div>

                <button type="submit" class="btn btn-success fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan Profil
                </button>
            </form>
        </div>
    </div>
</div>
@endsection