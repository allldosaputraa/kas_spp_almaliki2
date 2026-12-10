@extends('layouts.app')

@section('title', 'WhatsApp Gateway')
@section('page_title', 'WhatsApp Gateway Dua Arah')
@section('page_subtitle', 'Status sesi perangkat Fonnte API, penjadwalan pengingat anti-ganda, dan log komunikasi dua arah')

@php
    $isSimulation = (bool) ($statistik['is_simulation'] ?? true);
    $hasToken = (bool) ($statistik['has_token'] ?? filled(config('services.fonnte.token')));
    $pendingCount = (int) ($statistik['pending'] ?? 0);
    $webhookUrl = \App\Services\WhatsappService::publicUrl('/api/webhook/whatsapp');

    if (!$isSimulation && $hasToken) {
        $deviceStateClass = 'connected';
        $deviceBadgeClass = 'badge-ft-success';
        $deviceLabel = 'Connected · Live Fonnte API';
        $deviceDesc = 'Perangkat aktif terhubung ke server REST API Fonnte. Pesan keluar dikirim langsung ke WhatsApp wali santri & Pengasuh.';
    } elseif ($isSimulation) {
        $deviceStateClass = 'simulation';
        $deviceBadgeClass = 'badge-ft-warning';
        $deviceLabel = 'Mode Simulasi Lokal';
        $deviceDesc = 'WA_SIMULATION=true aktif. Seluruh pesan dicatat ke log lokal tanpa memotong kuota Fonnte.';
    } else {
        $deviceStateClass = 'disconnected';
        $deviceBadgeClass = 'badge-ft-danger';
        $deviceLabel = 'Disconnected · Token Belum Diisi';
        $deviceDesc = 'Mode live aktif tetapi FONNTE_TOKEN masih kosong di file .env. Lengkapi token perangkat Fonnte Anda.';
    }
@endphp

@section('topbar_actions')
    <a href="{{ route('whatsapp.index') }}" class="btn btn-ft-secondary btn-sm d-none d-sm-inline-flex align-items-center gap-1" title="Muat Ulang Status & Log">
        <i class="bi bi-arrow-clockwise"></i>
        <span>Segarkan</span>
    </a>
@endsection

@section('content')
{{-- =====================================================================
     BAGIAN 1: KARTU STATUS KONEKSI PERANGKAT / SESI GATEWAY
     ===================================================================== --}}
<div class="ft-card mb-4">
    <div class="ft-card-body">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-7">
                <div class="d-flex align-items-start gap-3">
                    <div class="ft-kpi-icon {{ $deviceStateClass === 'connected' ? 'emerald' : ($deviceStateClass === 'simulation' ? 'warning' : 'danger') }}" style="width:42px;height:42px;font-size:1.25rem;">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                            <h2 class="ft-section-title">Status Sesi Perangkat Gateway</h2>
                            <span class="badge-ft {{ $deviceBadgeClass }}">
                                <span class="ft-status-dot {{ $deviceStateClass }}"></span>
                                {{ $deviceLabel }}
                            </span>
                        </div>
                        <p class="text-ft-secondary mb-0" style="font-size:0.82rem;">{{ $deviceDesc }}</p>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="p-3 rounded-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-ft-secondary fw-medium" style="font-size:0.74rem;">Endpoint Inbound Webhook (POST)</span>
                        <button type="button" class="btn btn-ft-secondary btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="salinWebhook()">
                            <i class="bi bi-clipboard me-1"></i><span id="txtSalinWebhook">Salin</span>
                        </button>
                    </div>
                    <div class="font-monospace text-truncate text-dark" id="webhookEndpointUrl" style="font-size:0.76rem;" title="{{ $webhookUrl }}">
                        {{ $webhookUrl }}
                    </div>
                    <div class="d-flex justify-content-between text-ft-muted mt-2 pt-2 border-top" style="font-size:0.72rem;border-color:#E2E8F0 !important;">
                        <span>Queue Driver: <strong class="text-dark">{{ config('queue.default') }}</strong></span>
                        <span>Cron Pengingat: <strong class="text-dark">Tgl 10, 15, 20</strong></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BAGIAN 2: 4 KARTU KPI LALU LINTAS PESAN
     ===================================================================== --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Pesan Terkirim</span>
                <span class="ft-kpi-icon emerald"><i class="bi bi-check2-all"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#047857;">{{ number_format($statistik['terkirim'], 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">Tagihan, pengingat &amp; e-kuitansi</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Dalam Antrean</span>
                <span class="ft-kpi-icon warning"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:{{ $pendingCount > 0 ? '#B45309' : '#0F172A' }};">{{ number_format($pendingCount, 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">Diproses worker jeda 5–10 detik</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Pesan Masuk (Inbound)</span>
                <span class="ft-kpi-icon info"><i class="bi bi-reply-all"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#1D4ED8;">{{ number_format($statistik['inbound'], 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">Auto-reply CEK SPP &amp; RIWAYAT</div>
            </div>
        </div>
    </div>

    <div class="col-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Pengiriman Gagal</span>
                <span class="ft-kpi-icon danger"><i class="bi bi-exclamation-octagon"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:{{ $statistik['gagal'] > 0 ? '#B91C1C' : '#0F172A' }};">{{ number_format($statistik['gagal'], 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">Periksa respons JSON pada tabel log</div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BAGIAN 3: PANEL AKSI & TES PENGIRIMAN (KHUSUS BENDAHARA)
     ===================================================================== --}}
@if(auth()->user()->isBendahara())
<div class="row g-3 mb-4">
    {{-- 1. Pengingat Tunggakan Massal Anti-Ganda --}}
    <div class="col-12 col-lg-4">
        <div class="ft-card h-100 d-flex flex-column">
            <div class="ft-card-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="ft-kpi-icon emerald" style="width:28px;height:28px;font-size:0.85rem;"><i class="bi bi-alarm"></i></span>
                    <h2 class="ft-section-title" style="font-size:0.88rem;">Pengingat Massal Anti-Ganda</h2>
                </div>
            </div>
            <div class="ft-card-body d-flex flex-column flex-grow-1">
                <p class="text-ft-secondary mb-3" style="font-size:0.8rem;">
                    Hanya mengirim ke status <code>belum_lunas</code> (otomatis melewati <code>menunggu_verifikasi</code> &amp; <code>lunas</code>) dengan jeda antrean 5–10 detik.
                </p>
                <form action="{{ route('whatsapp.pengingat-massal') }}" method="POST" class="mt-auto">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <select name="bulan" class="form-select form-select-sm" aria-label="Pilih Bulan">
                                @foreach(\App\Http\Controllers\PembayaranSppController::$daftarBulan as $num => $nama)
                                    <option value="{{ $num }}" {{ (int)date('n') === $num ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <input type="number" name="tahun" class="form-control form-control-sm nominal" value="{{ date('Y') }}" aria-label="Tahun">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-ft-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-send-check me-1"></i> Jalankan Antrean Pengingat
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- 2. Tes Kirim & Ringkasan Kas ke WA Pengasuh --}}
    <div class="col-12 col-lg-4">
        <div class="ft-card h-100 d-flex flex-column">
            <div class="ft-card-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="ft-kpi-icon info" style="width:28px;height:28px;font-size:0.85rem;"><i class="bi bi-person-badge"></i></span>
                    <h2 class="ft-section-title" style="font-size:0.88rem;">Tes Kirim &amp; Ringkasan Pengasuh</h2>
                </div>
            </div>
            <div class="ft-card-body d-flex flex-column flex-grow-1">
                <p class="text-ft-secondary mb-3" style="font-size:0.8rem;">
                    Kirim laporan ringkas saldo kas masuk, kas keluar, saldo akhir, dan tunggakan SPP ke WhatsApp Pengasuh sekaligus menguji koneksi outbound.
                </p>
                <form action="{{ route('whatsapp.ringkasan-pengasuh') }}" method="POST" class="mt-auto">
                    @csrf
                    <div class="mb-3">
                        <input type="text" name="no_wa" class="form-control form-control-sm font-monospace" value="{{ $pengasuhList->first()->no_wa ?? '' }}" placeholder="6281234567890" required>
                    </div>
                    <button type="submit" class="btn btn-outline-success btn-sm w-100 fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Kirim Ringkasan Kas Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- 3. Simulator Inbound Webhook --}}
    <div class="col-12 col-lg-4">
        <div class="ft-card h-100 d-flex flex-column">
            <div class="ft-card-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="ft-kpi-icon neutral" style="width:28px;height:28px;font-size:0.85rem;"><i class="bi bi-terminal"></i></span>
                    <h2 class="ft-section-title" style="font-size:0.88rem;">Simulator Inbound Webhook</h2>
                </div>
            </div>
            <div class="ft-card-body d-flex flex-column flex-grow-1">
                <p class="text-ft-secondary mb-3" style="font-size:0.8rem;">
                    Uji balasan otomatis sistem saat wali santri mengetik kata kunci <code>CEK SPP</code> atau <code>RIWAYAT</code> ke nomor bot pondok.
                </p>
                <form action="{{ route('whatsapp.simulasi-webhook') }}" method="POST" class="mt-auto">
                    @csrf
                    <div class="row g-2 mb-3">
                        <div class="col-7">
                            <input type="text" name="sender" class="form-control form-control-sm font-monospace" value="{{ $contohWaWali ?? '6281200000001' }}" placeholder="628..." required>
                        </div>
                        <div class="col-5">
                            <select name="message" class="form-select form-select-sm" aria-label="Kata Kunci">
                                <option value="CEK SPP">CEK SPP</option>
                                <option value="RIWAYAT">RIWAYAT</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                        <i class="bi bi-play-circle me-1"></i> Tes Auto-Reply Webhook
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

{{-- =====================================================================
     BAGIAN 4: TABEL RIWAYAT LOG PENGIRIMAN & PESAN MASUK
     ===================================================================== --}}
<div class="ft-card">
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('whatsapp.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-ft-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Cari nomor WA, tipe, atau isi pesan...">
                </div>
            </div>
            <div class="col-6 col-lg-2">
                <select name="arah" class="form-select form-select-sm" aria-label="Filter Arah">
                    <option value="">Semua Arah</option>
                    <option value="outbound" {{ request('arah') === 'outbound' ? 'selected' : '' }}>Outbound (Keluar)</option>
                    <option value="inbound" {{ request('arah') === 'inbound' ? 'selected' : '' }}>Inbound (Masuk)</option>
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <select name="status" class="form-select form-select-sm" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="terkirim" {{ request('status') === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
                    <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Antrean (Pending)</option>
                    <option value="gagal" {{ request('status') === 'gagal' ? 'selected' : '' }}>Gagal</option>
                    <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima (Inbound)</option>
                </select>
            </div>
            <div class="col-12 col-lg-4 d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-ft-secondary btn-sm flex-grow-1 flex-lg-grow-0">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'arah', 'status']))
                    <a href="{{ route('whatsapp.index') }}" class="btn btn-ft-secondary btn-sm" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Arah &amp; Tipe</th>
                    <th>Nomor WA</th>
                    <th>Cuplikan Isi Pesan</th>
                    <th>Status</th>
                    <th class="text-end">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    @php
                        $statusMeta = match($log->status_kirim) {
                            'terkirim' => ['badge-ft-success', 'Terkirim'],
                            'diterima' => ['badge-ft-info', 'Diterima'],
                            'pending' => ['badge-ft-warning', 'Antrean'],
                            default => ['badge-ft-danger', 'Gagal'],
                        };
                    @endphp
                    <tr>
                        <td class="text-nowrap text-ft-secondary nominal" style="font-size:0.8rem;">
                            {{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="text-nowrap">
                            <span class="badge-ft {{ $log->arah_pesan === 'outbound' ? 'badge-ft-success' : 'badge-ft-info' }}">
                                <i class="bi {{ $log->arah_pesan === 'outbound' ? 'bi-arrow-up-right' : 'bi-arrow-down-left' }}"></i>
                                {{ $log->arah_pesan === 'outbound' ? 'Outbound' : 'Inbound' }}
                            </span>
                            <div class="text-ft-muted mt-1" style="font-size:0.74rem;">{{ str_replace('_', ' ', $log->tipe_pesan) }}</div>
                        </td>
                        <td class="font-monospace text-nowrap" style="font-size:0.82rem;">
                            {{ $log->nomor_wa }}
                            @if($log->pembayaranSpp?->santri)
                                <div class="font-sans text-ft-muted" style="font-family:Inter,sans-serif;font-size:0.73rem;">
                                    {{ $log->pembayaranSpp->santri->nama_santri }}
                                </div>
                            @endif
                        </td>
                        <td style="font-size:0.82rem;max-width:340px;">
                            <div class="text-truncate" style="max-width:340px;">
                                {{ \Illuminate\Support\Str::limit(str_replace("\n", ' ', $log->isi_pesan), 85) }}
                            </div>
                        </td>
                        <td>
                            <span class="badge-ft {{ $statusMeta[0] }}">{{ $statusMeta[1] }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn btn-ft-secondary btn-sm"
                                    data-bs-toggle="offcanvas"
                                    data-bs-target="#drawerWaLog{{ $log->id }}"
                                    aria-controls="drawerWaLog{{ $log->id }}">
                                <i class="bi bi-eye me-1"></i> Lihat
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-ft-secondary">
                            <i class="bi bi-whatsapp fs-3 d-block mb-2 text-ft-muted"></i>
                            <div class="fw-medium text-dark mb-1">Belum ada lalu lintas pesan WhatsApp</div>
                            <div style="font-size:0.8rem;">Gunakan panel aksi di atas atau kirim tagihan dari menu Pembayaran SPP untuk mulai melihat riwayat log.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color:#F1F5F9 !important;">
            <div class="text-ft-secondary" style="font-size:0.78rem;">
                Menampilkan {{ $logs->firstItem() }}–{{ $logs->lastItem() }} dari {{ $logs->total() }} log pesan
            </div>
            <div>{{ $logs->links() }}</div>
        </div>
    @endif
</div>

{{-- =====================================================================
     OFFCANVAS DRAWER DETAIL PESAN & RESPONS GATEWAY (460px — DI LUAR TABEL)
     ===================================================================== --}}
@foreach($logs as $log)
    @php
        $statusMeta = match($log->status_kirim) {
            'terkirim' => ['badge-ft-success', 'Terkirim'],
            'diterima' => ['badge-ft-info', 'Diterima'],
            'pending' => ['badge-ft-warning', 'Antrean'],
            default => ['badge-ft-danger', 'Gagal'],
        };
    @endphp
    <div class="offcanvas offcanvas-end offcanvas-ft" tabindex="-1" id="drawerWaLog{{ $log->id }}" aria-labelledby="drawerWaLabel{{ $log->id }}">
        <div class="offcanvas-header">
            <div>
                <div class="text-ft-muted font-monospace" style="font-size:0.74rem;">LOG #{{ $log->id }} &middot; {{ strtoupper($log->arah_pesan) }}</div>
                <h5 class="offcanvas-title fw-semibold mb-0" id="drawerWaLabel{{ $log->id }}" style="font-size:1rem;">
                    Detail Pesan WhatsApp
                </h5>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column gap-3">
            {{-- Metadata Pesan --}}
            <div class="ft-card p-3">
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Status</span>
                    <span class="ft-receipt-value"><span class="badge-ft {{ $statusMeta[0] }}">{{ $statusMeta[1] }}</span></span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Nomor Tujuan / Pengirim</span>
                    <span class="ft-receipt-value font-monospace">{{ $log->nomor_wa }}</span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Tipe Pesan</span>
                    <span class="ft-receipt-value text-capitalize">{{ str_replace('_', ' ', $log->tipe_pesan) }}</span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Waktu Tercatat</span>
                    <span class="ft-receipt-value nominal">{{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i:s') }} WIB</span>
                </div>
                @if($log->pembayaranSpp)
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Referensi SPP</span>
                        <span class="ft-receipt-value font-monospace">{{ $log->pembayaranSpp->kode_kuitansi }}</span>
                    </div>
                @endif
            </div>

            {{-- Isi Pesan Lengkap --}}
            <div>
                <div class="form-label fw-semibold">Isi Pesan Lengkap</div>
                <pre class="p-3 rounded-3 mb-0" style="background:#F8FAFC;border:1px solid #E2E8F0;font-family:'Inter',sans-serif;font-size:0.82rem;white-space:pre-wrap;line-height:1.55;color:#0F172A;">{{ $log->isi_pesan }}</pre>
            </div>

            {{-- Respons API Gateway / Payload --}}
            <div>
                <div class="form-label fw-semibold">Respons API Gateway / Payload</div>
                <pre class="p-3 rounded-3 mb-0 font-monospace" style="background:#0F172A;color:#E2E8F0;font-size:0.74rem;white-space:pre-wrap;word-break:break-word;">{{ $log->response_gateway ?: '—' }}</pre>
            </div>
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script>
    function salinWebhook() {
        const url = document.getElementById('webhookEndpointUrl')?.innerText?.trim();
        if (!url) return;
        navigator.clipboard.writeText(url).then(() => {
            const label = document.getElementById('txtSalinWebhook');
            if (label) {
                label.innerText = 'Tersalin';
                setTimeout(() => { label.innerText = 'Salin'; }, 2000);
            }
        });
    }
</script>
@endpush