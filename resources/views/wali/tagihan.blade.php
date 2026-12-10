@extends('layouts.portal')

@section('title', 'Tagihan SPP ' . ($daftarBulan[$tagihan->bulan] ?? $tagihan->bulan) . ' ' . $tagihan->tahun)
@section('portal_subtitle', 'Portal Wali Santri · Akses Tanpa Login')

@section('portal_badge')
    <span class="badge-ft badge-ft-success">
        <i class="bi bi-shield-check"></i> Magic Link
    </span>
@endsection

@section('content')
@php
    $statusMeta = match($tagihan->status) {
        'lunas' => ['badge-ft-success', 'Lunas / Terverifikasi', 'bi-patch-check-fill'],
        'menunggu_verifikasi' => ['badge-ft-warning', 'Menunggu Verifikasi', 'bi-hourglass-split'],
        'ditolak' => ['badge-ft-danger', 'Bukti Ditolak', 'bi-exclamation-triangle-fill'],
        default => ['badge-ft-neutral', 'Belum Lunas', 'bi-clock'],
    };
@endphp

{{-- =====================================================================
     KARTU STRUK DIGITAL UTAMA (MAX-WIDTH 480px — STRIPE / WISE RECEIPT)
     ===================================================================== --}}
<div class="ft-receipt-card mb-3">
    {{-- Bagian Atas: Identitas, Lencana Status & Nominal Utama --}}
    <div class="p-4 text-center border-bottom" style="border-color:#F1F5F9 !important;">
        <div class="mb-2">
            <span class="badge-ft {{ $statusMeta[0] }} px-3 py-2" style="font-size:0.76rem;">
                <i class="bi {{ $statusMeta[2] }}"></i> {{ $statusMeta[1] }}
            </span>
        </div>

        <div class="text-ft-secondary mt-3" style="font-size:0.78rem;">
            Tagihan Syahriyah (SPP) &middot; {{ $daftarBulan[$tagihan->bulan] ?? $tagihan->bulan }} {{ $tagihan->tahun }}
        </div>

        <div class="fw-bold nominal mt-1" style="font-size:2rem;letter-spacing:-0.03em;color:{{ $tagihan->status === 'lunas' ? '#047857' : '#0F172A' }};">
            Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}
        </div>

        <div class="text-ft-muted font-monospace mt-1" style="font-size:0.74rem;">
            PP Al-Maliki 2 Bahrul Ulum Jombang
        </div>
    </div>

    {{-- Bagian Tengah: Rincian Transaksi (Label Kiri — Nilai Kanan) --}}
    <div class="px-4 py-3 border-bottom" style="border-color:#F1F5F9 !important;">
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">Nama Santri</span>
            <span class="ft-receipt-value fw-semibold">{{ $tagihan->santri->nama_santri }}</span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">NIS / Kamar</span>
            <span class="ft-receipt-value">
                <span class="font-monospace">{{ $tagihan->santri->nis }}</span> &middot; {{ $tagihan->santri->kamar_asrama }}
            </span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">Wali Santri</span>
            <span class="ft-receipt-value">{{ $tagihan->santri->nama_wali }}</span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">Periode SPP</span>
            <span class="ft-receipt-value">{{ $daftarBulan[$tagihan->bulan] ?? $tagihan->bulan }} {{ $tagihan->tahun }}</span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">Metode / Jalur</span>
            <span class="ft-receipt-value">
                @if($tagihan->metode_bayar)
                    <span class="badge-ft badge-ft-info text-uppercase">{{ $tagihan->metode_bayar }}</span>
                @else
                    <span class="text-ft-muted">Belum dipilih</span>
                @endif
            </span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">
                {{ $tagihan->status === 'lunas' ? 'Tanggal Lunas' : ($tagihan->uploaded_at ? 'Waktu Unggah' : 'Tanggal Tagihan') }}
            </span>
            <span class="ft-receipt-value nominal">
                @if($tagihan->tanggal_bayar)
                    {{ $tagihan->tanggal_bayar->format('d/m/Y H:i') }} WIB
                @elseif($tagihan->uploaded_at)
                    {{ $tagihan->uploaded_at->format('d/m/Y H:i') }} WIB
                @else
                    {{ $tagihan->created_at?->format('d/m/Y') ?? '-' }}
                @endif
            </span>
        </div>
        <div class="ft-receipt-row">
            <span class="ft-receipt-label">Nomor Referensi</span>
            <span class="ft-receipt-value font-monospace">{{ $tagihan->kode_kuitansi }}</span>
        </div>
        @if($tagihan->status === 'lunas' && $tagihan->verifikator)
            <div class="ft-receipt-row">
                <span class="ft-receipt-label">Diverifikasi Oleh</span>
                <span class="ft-receipt-value">{{ $tagihan->verifikator->name }}</span>
            </div>
        @endif
    </div>

    {{-- Bagian Verifikasi & Aksi Kontekstual --}}
    <div class="p-4">
        {{-- KONDISI 1: LUNAS — KOTAK QR HASH & TOMBOL UNDUH PDF --}}
        @if($tagihan->status === 'lunas' && !$tagihan->is_void)
            <div class="ft-qr-box text-center mb-3">
                @if(!empty($qrBase64))
                    <div class="d-inline-block bg-white p-2 rounded-3 border mb-2" style="border-color:#E2E8F0 !important;">
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi E-Kuitansi" width="132" height="132" style="display:block;">
                    </div>
                @endif

                <div class="d-flex justify-content-center align-items-center gap-1 fw-semibold mb-1" style="font-size:0.82rem;color:#047857;">
                    <i class="bi bi-patch-check-fill"></i>
                    <span>E-Kuitansi Asli &amp; Terverifikasi Permanen</span>
                </div>

                @if($tagihan->qr_hash)
                    <div class="text-ft-muted font-monospace text-break px-2" style="font-size:0.7rem;">
                        SHA-256: {{ $tagihan->qr_hash }}
                    </div>
                @endif
            </div>

            <div class="d-grid gap-2">
                <a href="{{ route('wali.kuitansi.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-ft-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh E-Kuitansi PDF
                </a>
                @if($tagihan->qr_hash)
                    <a href="{{ route('verifikasi.kuitansi', $tagihan->qr_hash) }}" target="_blank" class="btn btn-ft-secondary w-100 py-2">
                        <i class="bi bi-qr-code-scan me-1"></i> Buka Halaman Verifikasi QR
                    </a>
                @endif
            </div>

        {{-- KONDISI 2: MENUNGGU VERIFIKASI BENDAHARA --}}
        @elseif($tagihan->status === 'menunggu_verifikasi')
            <div class="alert alert-warning mb-3" style="font-size:0.82rem;">
                <div class="fw-semibold mb-1"><i class="bi bi-hourglass-split me-1"></i> Bukti Sedang Diperiksa Bendahara</div>
                <div class="mb-0">
                    Bukti pembayaran Anda telah masuk antrean verifikasi mutasi Rekening <strong>0111241767</strong> / QRIS.
                    Sistem otomatis menjeda pengingat tagihan selama proses ini berlangsung.
                </div>
            </div>

            @if($tagihan->bukti_bayar_path)
                <a href="{{ asset('storage/' . $tagihan->bukti_bayar_path) }}" target="_blank" class="btn btn-ft-secondary w-100 py-2">
                    <i class="bi bi-image me-1"></i> Lihat Bukti Pembayaran Terunggah
                </a>
            @endif

        {{-- KONDISI 3: BELUM LUNAS ATAU DITOLAK — KANAL BAYAR & FORM UNGGAH --}}
        @else
            @if($tagihan->status === 'ditolak' && $tagihan->catatan_verifikasi)
                <div class="alert alert-danger mb-3" style="font-size:0.82rem;">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1"></i> Catatan Penolakan Bendahara</div>
                    <div>{{ $tagihan->catatan_verifikasi }}</div>
                </div>
            @endif

            {{-- Kanal Pembayaran Resmi Pondok --}}
            <div class="mb-3">
                <div class="fw-semibold mb-2" style="font-size:0.82rem;color:#0F172A;">Pilih Jalur Pembayaran Resmi</div>

                {{-- Jalur 1: Transfer Bank --}}
                <div class="p-3 rounded-3 mb-2" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div>
                            <div class="text-ft-secondary" style="font-size:0.72rem;">Transfer Rekening Resmi Pondok</div>
                            <div class="fw-bold font-monospace" id="noRekPondok" style="font-size:1.1rem;color:#0F172A;">0111241767</div>
                            <div class="text-ft-muted" style="font-size:0.74rem;">a.n. PP Al-Maliki 2 Bahrul Ulum</div>
                        </div>
                        <button type="button" class="btn btn-outline-success btn-sm flex-shrink-0" onclick="salinRekening()">
                            <i class="bi bi-clipboard me-1"></i><span id="txtSalin">Salin</span>
                        </button>
                    </div>
                </div>

                {{-- Jalur 2: QRIS Statis Yayasan (Collapsible agar hemat ruang di layar ponsel) --}}
                <div class="rounded-3 mb-2 overflow-hidden" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <button type="button"
                            class="btn w-100 d-flex justify-content-between align-items-center text-start px-3 py-2 border-0"
                            style="background:transparent;"
                            data-bs-toggle="collapse"
                            data-bs-target="#collapseQris"
                            aria-expanded="{{ !empty($qrisUrl) ? 'true' : 'false' }}"
                            aria-controls="collapseQris">
                        <span>
                            <i class="bi bi-qr-code text-success me-2"></i>
                            <span class="fw-semibold" style="font-size:0.82rem;color:#0F172A;">QRIS Statis Yayasan PP Al-Maliki 2</span>
                        </span>
                        <i class="bi bi-chevron-down text-ft-muted small"></i>
                    </button>
                    <div class="collapse {{ !empty($qrisUrl) ? 'show' : '' }}" id="collapseQris">
                        <div class="px-3 pb-3 pt-1 text-center border-top" style="border-color:#E2E8F0 !important;">
                            @if(!empty($qrisUrl))
                                <a href="{{ $qrisUrl }}" target="_blank" class="d-inline-block bg-white p-2 rounded-3 border my-2" style="border-color:#E2E8F0 !important;">
                                    <img src="{{ $qrisUrl }}" alt="QRIS PP Al-Maliki 2" class="img-fluid" style="max-height:190px;object-fit:contain;">
                                </a>
                                <div>
                                    <a href="{{ $qrisUrl }}" download class="btn btn-ft-secondary btn-sm w-100">
                                        <i class="bi bi-download me-1"></i> Simpan Gambar QRIS ke Galeri
                                    </a>
                                </div>
                            @else
                                <div class="py-2 text-ft-secondary" style="font-size:0.78rem;">
                                    Scan QRIS Resmi Yayasan PP Al-Maliki 2 sesuai nominal tagihan.
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Jalur 3: Tunai --}}
                <div class="px-3 py-2 rounded-3 text-ft-secondary" style="background:#F8FAFC;border:1px solid #F1F5F9;font-size:0.76rem;">
                    <i class="bi bi-cash-coin text-success me-1"></i>
                    <strong>Tunai:</strong> Pembayaran langsung dapat dilakukan di loket Kantor Bendahara Pondok.
                </div>
            </div>

            {{-- Form Unggah Bukti Pembayaran (Nyaman Satu Tangan) --}}
            <form action="{{ route('wali.unggah-bukti', $tagihan->magic_token) }}" method="POST" enctype="multipart/form-data" class="pt-3 border-top" style="border-color:#F1F5F9 !important;">
                @csrf
                <div class="fw-semibold mb-1" style="font-size:0.88rem;color:#0F172A;">Unggah Bukti Pembayaran</div>
                <p class="text-ft-secondary mb-3" style="font-size:0.78rem;">
                    Sudah transfer atau scan QRIS? Unggah foto struk di bawah ini agar segera diverifikasi Bendahara.
                </p>

                <div class="mb-3">
                    <label for="metodeBayarWali" class="form-label">Jalur yang Digunakan</label>
                    <select name="metode_bayar" id="metodeBayarWali" class="form-select" required>
                        <option value="transfer">Transfer Bank (Rekening 0111241767)</option>
                        <option value="qris">QRIS Statis Yayasan PP Al-Maliki 2</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="buktiBayarWali" class="form-label">Foto / PDF Bukti Bayar <span class="text-ft-muted">(maks. 2 MB)</span></label>
                    <input type="file" name="bukti_bayar" id="buktiBayarWali" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>

                <button type="submit" class="btn btn-ft-primary w-100 py-2 fw-semibold">
                    <i class="bi bi-cloud-arrow-up me-1"></i> Unggah Bukti Pembayaran
                </button>
            </form>
        @endif
    </div>
</div>

{{-- =====================================================================
     KARTU RIWAYAT SPP BULAN-BULAN SEBELUMNYA (MOBILE-FRIENDLY LIST)
     ===================================================================== --}}
<div class="ft-receipt-card">
    <div class="px-4 py-3 border-bottom d-flex justify-content-between align-items-center gap-2" style="border-color:#F1F5F9 !important;">
        <div>
            <div class="fw-semibold" style="font-size:0.88rem;color:#0F172A;">Riwayat SPP Santri</div>
            <div class="text-ft-secondary" style="font-size:0.74rem;">Catatan bulan-bulan sebelumnya</div>
        </div>
        <span class="badge-ft badge-ft-neutral">{{ $riwayatSpp->count() }} Bulan</span>
    </div>

    <div class="px-4 py-2">
        @forelse($riwayatSpp as $r)
            @php
                $rBadge = match($r->status) {
                    'lunas' => ['badge-ft-success', 'Lunas'],
                    'menunggu_verifikasi' => ['badge-ft-warning', 'Verifikasi'],
                    'ditolak' => ['badge-ft-danger', 'Ditolak'],
                    default => ['badge-ft-neutral', 'Belum Lunas'],
                };
            @endphp
            <div class="py-3 d-flex justify-content-between align-items-center gap-2 {{ !$loop->last ? 'border-bottom' : '' }}" style="border-color:#F1F5F9 !important;">
                <div class="min-w-0">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="fw-semibold" style="font-size:0.85rem;color:#0F172A;">
                            {{ $daftarBulan[$r->bulan] ?? $r->bulan }} {{ $r->tahun }}
                        </span>
                        @if($r->id === $tagihan->id)
                            <span class="badge-ft badge-ft-info py-0 px-2" style="font-size:0.68rem;">Dibuka</span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center gap-2 mt-1">
                        <span class="text-ft-secondary nominal" style="font-size:0.78rem;">Rp {{ number_format($r->nominal, 0, ',', '.') }}</span>
                        <span class="badge-ft {{ $rBadge[0] }}" style="font-size:0.68rem;padding:2px 8px;">{{ $rBadge[1] }}</span>
                    </div>
                </div>

                <div class="flex-shrink-0">
                    @if($r->status === 'lunas' && !$r->is_void)
                        <a href="{{ route('wali.kuitansi.pdf', $r->magic_token) }}" target="_blank" class="btn btn-ft-secondary btn-sm py-1 px-2">
                            <i class="bi bi-file-earmark-pdf text-success me-1"></i>PDF
                        </a>
                    @elseif($r->id !== $tagihan->id)
                        <a href="{{ route('wali.tagihan', $r->magic_token) }}" class="btn btn-ft-secondary btn-sm py-1 px-2">
                            Buka
                        </a>
                    @else
                        <span class="text-ft-muted" style="font-size:0.75rem;">Aktif</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="py-4 text-center text-ft-secondary" style="font-size:0.8rem;">
                Belum ada riwayat tagihan lainnya.
            </div>
        @endforelse
    </div>

    <div class="p-3 border-top" style="background:#F8FAFC;border-color:#F1F5F9 !important;">
        <a href="{{ route('wali.rekap.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-ft-secondary w-100 py-2 fw-medium">
            <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Rekap Riwayat SPP (PDF)
        </a>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function salinRekening() {
        const rek = document.getElementById('noRekPondok')?.innerText?.trim();
        if (!rek) return;
        navigator.clipboard.writeText(rek).then(() => {
            const el = document.getElementById('txtSalin');
            if (el) {
                el.innerText = 'Tersalin';
                setTimeout(() => { el.innerText = 'Salin'; }, 2000);
            }
        });
    }
</script>
@endpush