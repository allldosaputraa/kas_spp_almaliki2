@extends('layouts.portal')

@section('title', 'Verifikasi Keaslian E-Kuitansi')
@section('portal_subtitle', 'Sistem Verifikasi Kriptografi QR Hash')

@php
    $record = $spp ?? $tagihan ?? null;
    $hashDiperiksa = $qrHash ?? ($qr_hash ?? request()->route('qr_hash'));
    $isSah = isset($isValid)
        ? (bool) $isValid
        : ($record && $record->status === 'lunas' && !$record->is_void);
    $bulanMap = $daftarBulan ?? \App\Http\Controllers\PembayaranSppController::$daftarBulan;
@endphp

@section('portal_badge')
    @if($isSah)
        <span class="badge-ft badge-ft-success">
            <i class="bi bi-patch-check-fill"></i> Asli &amp; Sah
        </span>
    @else
        <span class="badge-ft badge-ft-danger">
            <i class="bi bi-x-octagon-fill"></i> Tidak Valid
        </span>
    @endif
@endsection

@section('content')
<div class="ft-receipt-card">
    @if($isSah && $record)
        {{-- HEADER VERIFIKASI SAH --}}
        <div class="p-4 text-center border-bottom" style="background:#ECFDF5;border-color:#A7F3D0 !important;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white mb-2" style="width:52px;height:52px;border:1px solid #A7F3D0;">
                <i class="bi bi-patch-check-fill" style="font-size:1.6rem;color:#059669;"></i>
            </div>
            <h1 class="h6 fw-bold mb-1" style="color:#047857;letter-spacing:-0.015em;">E-KUITANSI ASLI &amp; SAH (LUNAS)</h1>
            <p class="mb-3" style="font-size:0.78rem;color:#065F46;">
                Dokumen ini tercatat resmi di server Pondok Pesantren Al-Maliki 2 Bahrul Ulum Jombang dan belum pernah dibatalkan.
            </p>
            <div class="fw-bold nominal" style="font-size:1.85rem;letter-spacing:-0.03em;color:#047857;">
                Rp {{ number_format($record->nominal, 0, ',', '.') }}
            </div>
        </div>

        {{-- RINCIAN DOKUMEN TERVERIFIKASI --}}
        <div class="px-4 py-3 border-bottom" style="border-color:#F1F5F9 !important;">
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Nomor Referensi</span>
                <span class="ft-receipt-value font-monospace fw-semibold">{{ $record->kode_kuitansi }}</span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Nama Santri</span>
                <span class="ft-receipt-value fw-semibold">{{ $record->santri->nama_santri ?? '-' }}</span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">NIS / Kamar</span>
                <span class="ft-receipt-value">
                    <span class="font-monospace">{{ $record->santri->nis ?? '-' }}</span> &middot; {{ $record->santri->kamar_asrama ?? '-' }}
                </span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Periode SPP</span>
                <span class="ft-receipt-value">{{ $bulanMap[$record->bulan] ?? $record->bulan }} {{ $record->tahun }}</span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Jalur Pembayaran</span>
                <span class="ft-receipt-value">
                    <span class="badge-ft badge-ft-info text-uppercase">{{ $record->metode_bayar ?? '-' }}</span>
                </span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Waktu Pelunasan</span>
                <span class="ft-receipt-value nominal">{{ $record->tanggal_bayar?->format('d/m/Y H:i') ?? '-' }} WIB</span>
            </div>
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Diverifikasi Oleh</span>
                <span class="ft-receipt-value">{{ $record->verifikator->name ?? 'Bendahara Pondok' }}</span>
            </div>
        </div>

        {{-- KOTAK DIGITAL SIGNATURE SHA-256 & AKSI --}}
        <div class="p-4">
            <div class="ft-qr-box mb-3">
                <div class="d-flex align-items-center justify-content-between mb-1">
                    <span class="fw-semibold" style="font-size:0.78rem;color:#0F172A;">
                        <i class="bi bi-fingerprint text-success me-1"></i>Digital Signature (SHA-256)
                    </span>
                    <span class="badge-ft badge-ft-success" style="font-size:0.68rem;">Cocok</span>
                </div>
                <div class="font-monospace text-ft-secondary text-break" style="font-size:0.72rem;">
                    {{ $record->qr_hash }}
                </div>
            </div>

            @if($record->magic_token)
                <div class="d-grid gap-2">
                    <a href="{{ route('wali.kuitansi.pdf', $record->magic_token) }}" target="_blank" class="btn btn-ft-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Unduh Salinan E-Kuitansi PDF
                    </a>
                    <a href="{{ route('wali.tagihan', $record->magic_token) }}" class="btn btn-ft-secondary w-100 py-2">
                        <i class="bi bi-clock-history me-1"></i> Lihat Riwayat SPP Santri
                    </a>
                </div>
            @endif
        </div>
    @else
        {{-- HEADER VERIFIKASI GAGAL / TIDAK VALID / VOID --}}
        <div class="p-4 text-center border-bottom" style="background:#FEE2E2;border-color:#FECACA !important;">
            <div class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white mb-2" style="width:52px;height:52px;border:1px solid #FECACA;">
                <i class="bi bi-shield-x" style="font-size:1.6rem;color:#DC2626;"></i>
            </div>
            <h1 class="h6 fw-bold mb-1" style="color:#B91C1C;letter-spacing:-0.015em;">E-KUITANSI TIDAK VALID</h1>
            <p class="mb-0" style="font-size:0.8rem;color:#991B1B;">
                Kode verifikasi tidak ditemukan pada server resmi, telah diubah, atau pelunasan kuitansi ini telah dibatalkan (<strong>VOID</strong>).
            </p>
        </div>

        <div class="p-4">
            <div class="ft-qr-box mb-3">
                <div class="fw-semibold mb-1" style="font-size:0.76rem;color:#64748B;">Hash QR yang Diperiksa</div>
                <div class="font-monospace text-break text-danger" style="font-size:0.74rem;">
                    {{ $hashDiperiksa ?: '—' }}
                </div>
            </div>

            <div class="alert alert-warning mb-3" style="font-size:0.8rem;">
                <i class="bi bi-info-circle me-1"></i>
                Jika Anda merasa dokumen ini seharusnya sah, segera konfirmasikan nomor kuitansi kepada <strong>Bendahara PP Al-Maliki 2 Bahrul Ulum</strong>.
            </div>

            <a href="{{ route('login') }}" class="btn btn-ft-secondary w-100 py-2">
                <i class="bi bi-house me-1"></i> Ke Halaman Utama Sistem
            </a>
        </div>
    @endif
</div>
@endsection