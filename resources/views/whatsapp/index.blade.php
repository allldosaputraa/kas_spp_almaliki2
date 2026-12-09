@extends('layouts.app')

@section('title', 'Log WhatsApp Gateway')
@section('page_title', 'Integrasi WhatsApp Gateway Dua Arah')

@section('content')
{{-- Status Mode Gateway & Statistik --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 border-start border-4 {{ $statistik['is_simulation'] ? 'border-warning' : 'border-success' }}">
            <div class="text-muted small">Status Koneksi Gateway</div>
            <h5 class="fw-bold mb-0 mt-1 {{ $statistik['is_simulation'] ? 'text-warning' : 'text-success' }}">
                {{ $statistik['is_simulation'] ? 'MODE SIMULASI' : 'LIVE (FONNTE API)' }}
            </h5>
            <small class="text-muted">Atur <code>WA_SIMULATION</code> di file <code>.env</code></small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 border-start border-4 border-success">
            <div class="text-muted small">Pesan Keluar Terkirim</div>
            <h4 class="fw-bold text-success mb-0 mt-1">{{ $statistik['terkirim'] }} Pesan</h4>
            <small class="text-muted">Tagihan, Pengingat & E-Kuitansi</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 border-start border-4 border-primary">
            <div class="text-muted small">Pesan Masuk (Inbound Webhook)</div>
            <h4 class="fw-bold text-primary mb-0 mt-1">{{ $statistik['inbound'] }} Pesan</h4>
            <small class="text-muted">Layanan auto-reply CEK SPP / RIWAYAT</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 border-start border-4 border-danger">
            <div class="text-muted small">Pesan Keluar Gagal</div>
            <h4 class="fw-bold text-danger mb-0 mt-1">{{ $statistik['gagal'] }} Pesan</h4>
            <small class="text-muted">Cek respons API pada tabel log</small>
        </div>
    </div>
</div>

@if(auth()->user()->isBendahara())
{{-- Panel Kontrol Outbound & Simulator Inbound Webhook --}}
<div class="row g-3 mb-4">
    {{-- 1. Pengingat Massal Anti-Pengingat Ganda --}}
    <div class="col-12 col-lg-4">
        <div class="card p-3 h-100">
            <h6 class="fw-bold text-success mb-1"><i class="bi bi-alarm me-1"></i> Pengingat Tunggakan Massal</h6>
            <p class="small text-muted mb-3">Hanya mengirim ke status <code>belum_lunas</code> (otomatis melewati <code>menunggu_verifikasi</code> & <code>lunas</code>) dengan jeda antrean 5–10 detik.</p>
            <form action="{{ route('whatsapp.pengingat-massal') }}" method="POST" class="mt-auto">
                @csrf
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <select name="bulan" class="form-select form-select-sm">
                            @foreach(\App\Http\Controllers\PembayaranSppController::$daftarBulan as $num => $nama)
                                <option value="{{ $num }}" {{ (int)date('n') === $num ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <input type="number" name="tahun" class="form-control form-control-sm" value="{{ date('Y') }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-success btn-sm w-100 fw-semibold">
                    <i class="bi bi-send-check me-1"></i> Jalankan Antrean Pengingat
                </button>
            </form>
        </div>
    </div>

    {{-- 2. Kirim Ringkasan Kas ke WhatsApp Pengasuh --}}
    <div class="col-12 col-lg-4">
        <div class="card p-3 h-100">
            <h6 class="fw-bold text-primary mb-1"><i class="bi bi-person-badge me-1"></i> Laporan Kas ke WA Pengasuh</h6>
            <p class="small text-muted mb-3">Mengirimkan ringkasan saldo masuk, kas keluar, saldo akhir, dan total tunggakan SPP langsung ke WhatsApp Pengasuh.</p>
            <form action="{{ route('whatsapp.ringkasan-pengasuh') }}" method="POST" class="mt-auto">
                @csrf
                <div class="mb-2">
                    <input type="text" name="no_wa" class="form-control form-control-sm" value="{{ $pengasuhList->first()->no_wa ?? '6281234567891' }}" placeholder="62812..." required>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                    <i class="bi bi-whatsapp me-1"></i> Kirim Ringkasan Kas Sekarang
                </button>
            </form>
        </div>
    </div>

    {{-- 3. Simulator Inbound Webhook (CEK SPP / RIWAYAT) --}}
    <div class="col-12 col-lg-4">
        <div class="card p-3 h-100">
            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-reply-all me-1 text-success"></i> Simulator Inbound Webhook</h6>
            <p class="small text-muted mb-3">Uji balasan otomatis saat wali santri mengirim <code>CEK SPP</code> atau <code>RIWAYAT</code> ke nomor bot pondok.</p>
            <form action="{{ route('whatsapp.simulasi-webhook') }}" method="POST" class="mt-auto">
                @csrf
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <input type="text" name="sender" class="form-control form-control-sm" value="6281200000001" placeholder="No WA Wali" required>
                    </div>
                    <div class="col-6">
                        <select name="message" class="form-select form-select-sm">
                            <option value="CEK SPP">CEK SPP</option>
                            <option value="RIWAYAT">RIWAYAT</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-dark btn-sm w-100 fw-semibold">
                    <i class="bi bi-play-circle me-1"></i> Tes Auto-Reply Webhook
                </button>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Tabel Log Lalu Lintas WhatsApp --}}
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <div>
            <h6 class="fw-bold mb-0">Riwayat Lalu Lintas Pesan WhatsApp (<code>log_whatsapp</code>)</h6>
            <small class="text-muted">Endpoint Webhook Publik: <code>POST {{ url('/api/webhook/whatsapp') }}</code></small>
        </div>
        <form method="GET" action="{{ route('whatsapp.index') }}" class="d-flex flex-wrap gap-2">
            <select name="arah" class="form-select form-select-sm" style="width:140px;">
                <option value="">Semua Arah</option>
                <option value="outbound" {{ request('arah') === 'outbound' ? 'selected' : '' }}>Outbound (Keluar)</option>
                <option value="inbound" {{ request('arah') === 'inbound' ? 'selected' : '' }}>Inbound (Masuk)</option>
            </select>
            <select name="status" class="form-select form-select-sm" style="width:140px;">
                <option value="">Semua Status</option>
                <option value="terkirim" {{ request('status') === 'terkirim' ? 'selected' : '' }}>Terkirim</option>
                <option value="diterima" {{ request('status') === 'diterima' ? 'selected' : '' }}>Diterima</option>
                <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="gagal" {{ request('status') === 'gagal' ? 'selected' : '' }}>Gagal</option>
            </select>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari nomor / isi..." style="width:170px;">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Waktu</th>
                    <th>Arah & Tipe</th>
                    <th>Nomor WA</th>
                    <th>Cuplikan Isi Pesan</th>
                    <th>Status</th>
                    <th class="text-end">Detail</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                <tr>
                    <td class="text-nowrap small">{{ ($log->sent_at ?? $log->created_at)?->format('d/m/Y H:i:s') }}</td>
                    <td class="text-nowrap">
                        <span class="badge {{ $log->arah_pesan === 'outbound' ? 'text-bg-success' : 'text-bg-primary' }}">
                            {{ $log->arah_pesan === 'outbound' ? 'OUTBOUND' : 'INBOUND' }}
                        </span>
                        <div class="small text-muted">{{ $log->tipe_pesan }}</div>
                    </td>
                    <td class="font-monospace small">{{ $log->nomor_wa }}</td>
                    <td class="small">{{ Str::limit(str_replace("\n", ' ', $log->isi_pesan), 75) }}</td>
                    <td>
                        @php
                            $stBadge = match($log->status_kirim) {
                                'terkirim', 'diterima' => 'success',
                                'pending' => 'warning',
                                default => 'danger',
                            };
                        @endphp
                        <span class="badge text-bg-{{ $stBadge }} text-uppercase">{{ $log->status_kirim }}</span>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-outline-secondary btn-sm py-0 px-2" data-bs-toggle="modal" data-bs-target="#modalWa{{ $log->id }}">
                            Lihat
                        </button>

                        <div class="modal fade text-start" id="modalWa{{ $log->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h6 class="modal-title fw-bold">Detail Log WhatsApp #{{ $log->id }} ({{ strtoupper($log->arah_pesan) }})</h6>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="small fw-bold text-muted mb-1">Isi Pesan Lengkap:</div>
                                        <pre class="bg-light p-3 rounded border small mb-3" style="white-space:pre-wrap;">{{ $log->isi_pesan }}</pre>
                                        <div class="small fw-bold text-muted mb-1">Respons Gateway / Payload:</div>
                                        <pre class="bg-dark text-light p-2 rounded small mb-0" style="white-space:pre-wrap;">{{ $log->response_gateway ?? '-' }}</pre>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-4">Belum ada lalu lintas pesan WhatsApp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $logs->links() }}</div>
</div>
@endsection