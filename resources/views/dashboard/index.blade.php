@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', auth()->user()->isPengasuh() ? 'Dashboard Eksekutif Pengasuh' : 'Dashboard Bendahara')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-success">
            <div class="text-muted small">Saldo Kas Operasional</div>
            <h4 class="fw-bold text-success mt-1 mb-0">Rp {{ number_format($saldoKas, 0, ',', '.') }}</h4>
            <small class="text-muted mt-1">Masuk: Rp {{ number_format($totalKasMasuk, 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small">Total Kas Keluar</div>
            <h4 class="fw-bold text-danger mt-1 mb-0">Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}</h4>
            <small class="text-muted mt-1">Tercatat pada Buku Kas Umum</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-primary">
            <div class="text-muted small">Santri Aktif</div>
            <h4 class="fw-bold text-primary mt-1 mb-0">{{ $totalSantriAktif }} Santri</h4>
            <small class="text-muted mt-1">{{ $totalGolonganAktif }} golongan tarif aktif</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small">Antrean Verifikasi SPP</div>
            <h4 class="fw-bold text-warning mt-1 mb-0">{{ $menungguVerifikasi }} Tagihan</h4>
            <small class="text-muted mt-1">Belum lunas: {{ $tunggakanSpp }} tagihan</small>
        </div>
    </div>
</div>

<div class="card p-4">
    <h6 class="fw-bold mb-2">Selamat Datang, {{ auth()->user()->name }}</h6>
    @if(auth()->user()->isBendahara())
        <p class="text-muted mb-3">Anda masuk sebagai <strong>Bendahara</strong>. Lengkapi data master pondok sebelum memulai pencatatan tagihan SPP dan kas operasional pada Fase 3.</p>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('tahun-ajaran.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-calendar-check me-1"></i> Kelola Tahun Ajaran</a>
            <a href="{{ route('santri.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-people me-1"></i> Kelola Data Santri</a>
            <a href="{{ route('kategori-kas.index') }}" class="btn btn-outline-success btn-sm"><i class="bi bi-tags me-1"></i> Kelola Kategori Kas</a>
        </div>
    @else
        <p class="text-muted mb-0">Anda masuk sebagai <strong>Pengasuh / Auditor Internal</strong>. Akses pengelolaan data master dibatasi khusus Bendahara, sedangkan seluruh pemantauan saldo kas, audit trail, dan rekonsiliasi tutup buku tersedia di panel Pengasuh.</p>
    @endif
</div>
@endsection