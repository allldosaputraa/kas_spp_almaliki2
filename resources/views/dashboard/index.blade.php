@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', auth()->user()->isPengasuh() ? 'Dashboard Eksekutif Pengasuh' : 'Dashboard Keuangan Bendahara')
@section('page_subtitle', 'Ringkasan arus kas operasional, SPP, rekonsiliasi, dan WhatsApp Gateway — ' . $labelBulanIni)

@section('topbar_actions')
    @if(auth()->user()->isBendahara())
        <a href="{{ route('spp.index') }}" class="btn btn-ft-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-receipt"></i>
            <span>Kelola SPP</span>
        </a>
    @else
        <a href="{{ route('audit.index') }}" class="btn btn-ft-primary btn-sm d-none d-sm-inline-flex align-items-center gap-1">
            <i class="bi bi-shield-check"></i>
            <span>Rekonsiliasi</span>
        </a>
    @endif
@endsection

@section('content')
{{-- =====================================================================
     BARIS 1: BENTO KPI CARDS (4 KARTU MODULAR)
     ===================================================================== --}}
<div class="row g-3 mb-4">
    {{-- KPI 1: Saldo Kas Operasional --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Saldo Kas Operasional</span>
                <span class="ft-kpi-icon emerald"><i class="bi bi-wallet2"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#047857;">
                    Rp {{ number_format($saldoKas, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta d-flex justify-content-between align-items-center gap-2">
                    <span class="nominal">Masuk: Rp {{ number_format($totalKasMasuk, 0, ',', '.') }}</span>
                    <a href="{{ route('kas.index') }}" class="text-decoration-none fw-medium" style="color:#059669;">Buku Kas &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI 2: Pemasukan SPP Bulan Ini --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Pemasukan SPP ({{ $labelBulanIni }})</span>
                <span class="ft-kpi-icon info"><i class="bi bi-cash-stack"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal">
                    Rp {{ number_format($pemasukanSppBulanIni, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta">
                    {{ $jumlahSppLunasBulanIni }} santri lunas &middot; {{ $totalSantriAktif }} santri aktif
                </div>
            </div>
        </div>
    </div>

    {{-- KPI 3: Total Tunggakan Aktif --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Total Tunggakan Aktif</span>
                <span class="ft-kpi-icon danger"><i class="bi bi-exclamation-circle"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:{{ $nominalTunggakanAktif > 0 ? '#B91C1C' : '#0F172A' }};">
                    Rp {{ number_format($nominalTunggakanAktif, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta d-flex justify-content-between align-items-center gap-2">
                    <span>{{ $tunggakanSpp }} tagihan belum lunas</span>
                    <a href="{{ route('spp.index', ['status' => 'belum_lunas']) }}" class="text-decoration-none fw-medium text-ft-secondary">Detail &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    {{-- KPI 4: Antrean Verifikasi Maker-Checker --}}
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Antrean Verifikasi Maker-Checker</span>
                <span class="ft-kpi-icon warning"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal">
                    {{ $menungguVerifikasi }} <span class="fw-medium text-ft-secondary" style="font-size:0.9rem;">Tagihan</span>
                </div>
                <div class="ft-kpi-meta d-flex justify-content-between align-items-center gap-2">
                    <span class="nominal">Rp {{ number_format($nominalMenungguVerifikasi, 0, ',', '.') }}</span>
                    <a href="{{ route('spp.index', ['status' => 'menunggu_verifikasi']) }}" class="text-decoration-none fw-medium" style="color:#B45309;">Periksa &rarr;</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BARIS 2: BENTO TENGAH (GRID 8:4)
     Kiri: Chart.js Arus Kas | Kanan: Status Tutup Buku & Ringkasan WA Gateway
     ===================================================================== --}}
<div class="row g-3 mb-4">
    {{-- Kiri (8 Kolom): Grafik Arus Kas Masuk vs Keluar --}}
    <div class="col-12 col-lg-8">
        <div class="ft-card h-100 d-flex flex-column">
            <div class="ft-card-header">
                <div>
                    <h2 class="ft-section-title">Arus Kas Masuk vs. Kas Keluar</h2>
                    <div class="text-ft-secondary" style="font-size:0.78rem;">Perbandingan 6 bulan terakhir (sinkron otomatis SPP &amp; kas operasional)</div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('laporan.index') }}" class="btn btn-ft-secondary btn-sm">
                        <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan
                    </a>
                </div>
            </div>
            <div class="ft-card-body flex-grow-1 d-flex flex-column justify-content-between">
                <div style="position: relative; height: 270px; width: 100%;">
                    <canvas id="chartArusKas"></canvas>
                </div>
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 pt-3 mt-3 border-top" style="border-color:#F1F5F9 !important;font-size:0.78rem;">
                    <span class="text-ft-secondary">
                        Total Kas Keluar Akumulatif: <strong class="text-dark nominal">Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}</strong>
                    </span>
                    <span class="text-ft-muted">
                        Rekening Resmi Pondok: <span class="font-monospace text-dark">0111241767</span>
                    </span>
                </div>
            </div>
        </div>
    </div>

    {{-- Kanan (4 Kolom): Status Tutup Buku & Ringkasan WhatsApp Gateway --}}
    <div class="col-12 col-lg-4 d-flex flex-column gap-3">
        {{-- Kartu 1: Status Tutup Buku / Rekonsiliasi --}}
        @php
            $rekonData = is_array($rekonsiliasiTerakhir?->nilai_baru) ? $rekonsiliasiTerakhir->nilai_baru : [];
            $selisihRekon = $rekonData['selisih_variance'] ?? null;
            $periodeRekon = $rekonData['periode'] ?? null;
        @endphp
        <div class="ft-card">
            <div class="ft-card-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="ft-kpi-icon neutral" style="width:28px;height:28px;font-size:0.85rem;">
                        <i class="bi bi-lock"></i>
                    </span>
                    <h2 class="ft-section-title" style="font-size:0.88rem;">Status Tutup Buku</h2>
                </div>
                @if($rekonsiliasiTerakhir)
                    <span class="badge-ft {{ $selisihRekon === 0 ? 'badge-ft-neutral' : 'badge-ft-warning' }}">
                        <i class="bi bi-lock-fill"></i> {{ $selisihRekon === 0 ? 'Terkunci' : 'Ada Selisih' }}
                    </span>
                @else
                    <span class="badge-ft badge-ft-warning">Belum Tutup Buku</span>
                @endif
            </div>
            <div class="ft-card-body py-3">
                @if($rekonsiliasiTerakhir)
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="text-ft-secondary" style="font-size:0.78rem;">Periode Terakhir</span>
                        <span class="fw-semibold" style="font-size:0.82rem;">{{ $periodeRekon ?: $rekonsiliasiTerakhir->created_at->format('d/m/Y') }}</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline mb-1">
                        <span class="text-ft-secondary" style="font-size:0.78rem;">Selisih (Variance)</span>
                        <span class="fw-semibold nominal {{ $selisihRekon === 0 ? 'text-success' : 'text-danger' }}" style="font-size:0.84rem;">
                            Rp {{ number_format((int) ($selisihRekon ?? 0), 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between align-items-baseline mb-3">
                        <span class="text-ft-secondary" style="font-size:0.78rem;">Disahkan Oleh</span>
                        <span class="text-truncate ms-2" style="font-size:0.78rem;max-width:170px;">{{ $auditorRekonsiliasi->name ?? 'Pengasuh' }}</span>
                    </div>
                @else
                    <p class="text-ft-secondary mb-3" style="font-size:0.8rem;">
                        Belum ada berita acara rekonsiliasi tutup buku. Pengasuh dapat melakukan pencocokan kas fisik, bank, dan QRIS pada menu Audit.
                    </p>
                @endif
                <a href="{{ route('audit.index') }}" class="btn btn-ft-secondary btn-sm w-100">
                    Buka Audit &amp; Rekonsiliasi
                </a>
            </div>
        </div>

        {{-- Kartu 2: Ringkasan Pengiriman WhatsApp Gateway --}}
        <div class="ft-card flex-grow-1 d-flex flex-column justify-content-between">
            <div class="ft-card-header py-3">
                <div class="d-flex align-items-center gap-2">
                    <span class="ft-kpi-icon emerald" style="width:28px;height:28px;font-size:0.85rem;">
                        <i class="bi bi-whatsapp"></i>
                    </span>
                    <h2 class="ft-section-title" style="font-size:0.88rem;">WhatsApp Gateway</h2>
                </div>
                @if(!$waRingkasan['is_simulation'] && $waRingkasan['has_token'])
                    <span class="badge-ft badge-ft-success">Live API</span>
                @elseif($waRingkasan['is_simulation'])
                    <span class="badge-ft badge-ft-warning">Simulasi</span>
                @else
                    <span class="badge-ft badge-ft-danger">Disconnected</span>
                @endif
            </div>
            <div class="ft-card-body py-3">
                <div class="row g-2 text-center mb-3">
                    <div class="col-4">
                        <div class="p-2 rounded-2" style="background:#F8FAFC;border:1px solid #F1F5F9;">
                            <div class="fw-bold nominal" style="font-size:1.05rem;color:#047857;">{{ $waRingkasan['terkirim'] }}</div>
                            <div class="text-ft-secondary" style="font-size:0.7rem;">Terkirim</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-2" style="background:#F8FAFC;border:1px solid #F1F5F9;">
                            <div class="fw-bold nominal" style="font-size:1.05rem;color:#1D4ED8;">{{ $waRingkasan['inbound'] }}</div>
                            <div class="text-ft-secondary" style="font-size:0.7rem;">Inbound</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="p-2 rounded-2" style="background:#F8FAFC;border:1px solid #F1F5F9;">
                            <div class="fw-bold nominal" style="font-size:1.05rem;color:{{ $waRingkasan['gagal'] > 0 ? '#B91C1C' : '#64748B' }};">{{ $waRingkasan['gagal'] }}</div>
                            <div class="text-ft-secondary" style="font-size:0.7rem;">Gagal</div>
                        </div>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-2" style="font-size:0.75rem;color:#64748B;">
                    <span>Aktivitas terakhir</span>
                    <span class="nominal">{{ $waRingkasan['terakhir'] ? ($waRingkasan['terakhir']->sent_at ?? $waRingkasan['terakhir']->created_at)->format('d/m H:i') : 'Belum ada' }}</span>
                </div>
                <a href="{{ route('whatsapp.index') }}" class="btn btn-ft-secondary btn-sm w-100">
                    Kelola Log &amp; Pengingat WA
                </a>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BARIS 3: TABEL RINGKAS 5 TRANSAKSI SPP TERBARU + OFFCANVAS PERIKSA
     ===================================================================== --}}
<div class="ft-card">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">5 Transaksi SPP Terbaru</h2>
            <div class="text-ft-secondary" style="font-size:0.78rem;">Antrean verifikasi Maker-Checker diprioritaskan paling atas untuk pemeriksaan cepat</div>
        </div>
        <a href="{{ route('spp.index') }}" class="btn btn-ft-secondary btn-sm">
            Lihat Semua SPP <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Santri &amp; Kuitansi</th>
                    <th>Periode</th>
                    <th>Jalur</th>
                    <th>Status</th>
                    <th class="text-end">Nominal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sppTerbaru as $spp)
                    @php
                        $isDuplicate = $spp->file_hash && in_array($spp->file_hash, $duplicateHashes, true);
                        $statusBadge = match($spp->status) {
                            'lunas' => ['badge-ft-success', 'Lunas'],
                            'menunggu_verifikasi' => ['badge-ft-warning', 'Menunggu Checker'],
                            'ditolak' => ['badge-ft-danger', 'Ditolak'],
                            default => ['badge-ft-neutral', 'Belum Lunas'],
                        };
                    @endphp
                    <tr class="{{ $isDuplicate ? 'row-duplicate-alert' : '' }}">
                        <td>
                            <div class="fw-semibold">{{ $spp->santri->nama_santri }}</div>
                            <div class="text-ft-secondary font-monospace" style="font-size:0.75rem;">
                                {{ $spp->santri->nis }} &middot; {{ $spp->kode_kuitansi }}
                            </div>
                        </td>
                        <td class="text-nowrap">
                            {{ $daftarBulan[$spp->bulan] ?? $spp->bulan }} {{ $spp->tahun }}
                        </td>
                        <td>
                            @if($spp->metode_bayar)
                                <span class="badge-ft badge-ft-info text-uppercase">{{ $spp->metode_bayar }}</span>
                            @else
                                <span class="text-ft-muted">&mdash;</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-wrap align-items-center gap-1">
                                <span class="badge-ft {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                                @if($isDuplicate)
                                    <span class="badge-ft badge-ft-danger">
                                        <i class="bi bi-exclamation-triangle-fill"></i> Duplikasi Bukti
                                    </span>
                                @endif
                            </div>
                        </td>
                        <td class="text-end fw-semibold nominal">
                            Rp {{ number_format($spp->nominal, 0, ',', '.') }}
                        </td>
                        <td class="text-end text-nowrap">
                            <button type="button"
                                    class="btn {{ $spp->status === 'menunggu_verifikasi' ? 'btn-ft-primary' : 'btn-ft-secondary' }} btn-sm"
                                    data-bs-toggle="offcanvas"
                                    data-bs-target="#drawerSppDash{{ $spp->id }}"
                                    aria-controls="drawerSppDash{{ $spp->id }}">
                                <i class="bi bi-search me-1"></i> Periksa
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-ft-secondary">
                            <i class="bi bi-receipt fs-3 d-block mb-2 text-ft-muted"></i>
                            <div class="fw-medium text-dark mb-1">Belum ada transaksi SPP tercatat</div>
                            <div style="font-size:0.8rem;">Mulai dengan mengisi Data Master lalu klik <strong>Generate Tagihan Bulanan</strong> pada menu Pembayaran SPP.</div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- =====================================================================
     OFFCANVAS DRAWER PERIKSA SPP (460px — DI LUAR TABEL, VALID HTML5)
     ===================================================================== --}}
@foreach($sppTerbaru as $spp)
    @php
        $isDuplicate = $spp->file_hash && in_array($spp->file_hash, $duplicateHashes, true);
        $statusBadge = match($spp->status) {
            'lunas' => ['badge-ft-success', 'Lunas / Terverifikasi'],
            'menunggu_verifikasi' => ['badge-ft-warning', 'Menunggu Checker'],
            'ditolak' => ['badge-ft-danger', 'Ditolak'],
            default => ['badge-ft-neutral', 'Belum Lunas'],
        };
    @endphp
    <div class="offcanvas offcanvas-end offcanvas-ft" tabindex="-1" id="drawerSppDash{{ $spp->id }}" aria-labelledby="drawerLabel{{ $spp->id }}">
        <div class="offcanvas-header">
            <div>
                <div class="text-ft-secondary font-monospace" style="font-size:0.74rem;">{{ $spp->kode_kuitansi }}</div>
                <h5 class="offcanvas-title fw-semibold mb-0" id="drawerLabel{{ $spp->id }}" style="font-size:1rem;">
                    Pemeriksaan Transaksi SPP
                </h5>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
        </div>

        <div class="offcanvas-body d-flex flex-column gap-3">
            {{-- Ringkasan Nominal & Status --}}
            <div class="p-3 rounded-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-ft-secondary" style="font-size:0.78rem;">Nominal Tagihan SPP</span>
                    <span class="badge-ft {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                </div>
                <div class="fw-bold nominal" style="font-size:1.5rem;letter-spacing:-0.025em;color:#0F172A;">
                    Rp {{ number_format($spp->nominal, 0, ',', '.') }}
                </div>
                <div class="text-ft-secondary mt-1" style="font-size:0.78rem;">
                    Periode {{ $daftarBulan[$spp->bulan] ?? $spp->bulan }} {{ $spp->tahun }}
                    @if($spp->metode_bayar)
                        &middot; Jalur <strong class="text-uppercase text-dark">{{ $spp->metode_bayar }}</strong>
                    @endif
                </div>
            </div>

            {{-- Peringatan Jika Duplikasi Hash Bukti --}}
            @if($isDuplicate)
                <div class="alert alert-danger mb-0 d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                    <div>
                        <div class="fw-semibold">Indikasi Duplikasi Bukti Pembayaran</div>
                        <div style="font-size:0.78rem;">Hash berkas SHA-256 cocok dengan transaksi lain. Periksa mutasi Rekening 0111241767 secara ketat sebelum menyetujui.</div>
                    </div>
                </div>
            @endif

            {{-- Rincian Santri & Transaksi --}}
            <div class="ft-card p-3">
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Nama Santri</span>
                    <span class="ft-receipt-value fw-semibold">{{ $spp->santri->nama_santri }}</span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">NIS / Kamar</span>
                    <span class="ft-receipt-value"><span class="font-monospace">{{ $spp->santri->nis }}</span> &middot; {{ $spp->santri->kamar_asrama }}</span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">Wali Santri</span>
                    <span class="ft-receipt-value">{{ $spp->santri->nama_wali }}</span>
                </div>
                <div class="ft-receipt-row">
                    <span class="ft-receipt-label">No. WhatsApp</span>
                    <span class="ft-receipt-value font-monospace">{{ $spp->santri->no_wa_wali }}</span>
                </div>
                @if($spp->uploaded_at)
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Diunggah (Maker)</span>
                        <span class="ft-receipt-value nominal">{{ $spp->uploaded_at->format('d/m/Y H:i') }} WIB</span>
                    </div>
                @endif
                @if($spp->tanggal_bayar)
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Waktu Lunas</span>
                        <span class="ft-receipt-value nominal">{{ $spp->tanggal_bayar->format('d/m/Y H:i') }} WIB</span>
                    </div>
                @endif
            </div>

            {{-- Pratinjau Bukti Pembayaran --}}
            @if($spp->bukti_bayar_path)
                <div class="ft-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold" style="font-size:0.82rem;">Pratinjau Bukti Transfer / QRIS</span>
                        <a href="{{ asset('storage/' . $spp->bukti_bayar_path) }}" target="_blank" class="small text-decoration-none fw-medium" style="color:#059669;">
                            Perbesar <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                    </div>
                    @if(Str::endsWith(strtolower($spp->bukti_bayar_path), '.pdf'))
                        <a href="{{ asset('storage/' . $spp->bukti_bayar_path) }}" target="_blank" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Buka Lampiran Bukti (PDF)
                        </a>
                    @else
                        <a href="{{ asset('storage/' . $spp->bukti_bayar_path) }}" target="_blank" class="d-block text-center">
                            <img src="{{ asset('storage/' . $spp->bukti_bayar_path) }}" alt="Bukti Pembayaran" class="img-fluid rounded-2 border" style="max-height:240px;object-fit:contain;">
                        </a>
                    @endif
                    @if($spp->file_hash)
                        <div class="text-ft-muted font-monospace mt-2 text-truncate" style="font-size:0.72rem;" title="{{ $spp->file_hash }}">
                            SHA-256: {{ $spp->file_hash }}
                        </div>
                    @endif
                </div>
            @endif

            {{-- Aksi Kontekstual Berdasarkan Status & Peran --}}
            @if(auth()->user()->isBendahara() && $spp->status === 'menunggu_verifikasi')
                <form action="{{ route('spp.verifikasi', $spp) }}" method="POST" class="ft-card p-3" id="formVerifDash{{ $spp->id }}">
                    @csrf
                    <div class="fw-semibold mb-2" style="font-size:0.84rem;">Keputusan Verifikasi Maker-Checker</div>
                    <div class="mb-3">
                        <label for="catatanDash{{ $spp->id }}" class="form-label">Catatan / Alasan Penolakan <span class="text-ft-muted">(wajib jika ditolak)</span></label>
                        <textarea name="catatan_verifikasi" id="catatanDash{{ $spp->id }}" class="form-control" rows="2" placeholder="Cocok dengan mutasi Rek. 0111241767 / alasan penolakan..."></textarea>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" name="keputusan" value="setujui" class="btn btn-ft-primary fw-semibold">
                            <i class="bi bi-check-circle me-1"></i> Setujui &amp; Sinkron ke Buku Kas
                        </button>
                        <button type="submit" name="keputusan" value="tolak" class="btn btn-outline-danger fw-semibold" onclick="return validasiTolakDash('catatanDash{{ $spp->id }}')">
                            <i class="bi bi-x-circle me-1"></i> Tolak Pembayaran
                        </button>
                    </div>
                </form>
            @elseif($spp->status === 'lunas')
                <div class="d-grid gap-2">
                    <a href="{{ route('spp.kuitansi.pdf', $spp) }}" target="_blank" class="btn btn-ft-primary">
                        <i class="bi bi-file-earmark-pdf me-1"></i> Unduh E-Kuitansi PDF
                    </a>
                    @if($spp->qr_hash)
                        <a href="{{ route('verifikasi.kuitansi', $spp->qr_hash) }}" target="_blank" class="btn btn-ft-secondary">
                            <i class="bi bi-qr-code-scan me-1"></i> Cek Halaman Verifikasi QR
                        </a>
                    @endif
                    @if(auth()->user()->isBendahara())
                        <form action="{{ route('whatsapp.kirim-satuan', $spp) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-success w-100">
                                <i class="bi bi-whatsapp me-1"></i> Kirim Ulang E-Kuitansi via WA
                            </button>
                        </form>
                    @endif
                </div>
            @else
                <div class="d-grid gap-2">
                    <a href="{{ route('wali.tagihan', $spp->magic_token) }}" target="_blank" class="btn btn-ft-secondary">
                        <i class="bi bi-link-45deg me-1"></i> Buka Portal Magic-Link Wali
                    </a>
                    @if(auth()->user()->isBendahara())
                        <form action="{{ route('whatsapp.kirim-satuan', $spp) }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-outline-success w-100">
                                <i class="bi bi-whatsapp me-1"></i> Kirim Pengingat Tagihan via WA
                            </button>
                        </form>
                        <a href="{{ route('spp.index', ['bulan' => $spp->bulan, 'tahun' => $spp->tahun, 'search' => $spp->santri->nis]) }}" class="btn btn-ft-primary">
                            <i class="bi bi-cash-coin me-1"></i> Proses Pelunasan di Menu SPP
                        </a>
                    @endif
                </div>
            @endif
        </div>
    </div>
@endforeach
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    function validasiTolakDash(textareaId) {
        const el = document.getElementById(textareaId);
        if (el && el.value.trim().length < 3) {
            el.focus();
            el.classList.add('is-invalid');
            return false;
        }
        return true;
    }

    const ctx = document.getElementById('chartArusKas');
    if (ctx) {
        const dataMasuk = @json($chartMasuk);
        const dataKeluar = @json($chartKeluar);
        const maxVal = Math.max(...dataMasuk, ...dataKeluar, 0);

        const formatCompactRp = (val) => {
            if (val === 0) return 'Rp 0';
            if (val >= 1000000) {
                const jt = val / 1000000;
                return 'Rp ' + (Number.isInteger(jt) ? jt : jt.toFixed(1).replace('.', ',')) + ' jt';
            }
            if (val >= 1000) {
                return 'Rp ' + Math.round(val / 1000) + ' rb';
            }
            return 'Rp ' + val;
        };

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Kas Masuk',
                        data: dataMasuk,
                        backgroundColor: '#059669',
                        hoverBackgroundColor: '#047857',
                        borderRadius: 6,
                        borderSkipped: false,
                        barPercentage: 0.7,
                        categoryPercentage: 0.62
                    },
                    {
                        label: 'Kas Keluar',
                        data: dataKeluar,
                        backgroundColor: '#CBD5E1',
                        hoverBackgroundColor: '#94A3B8',
                        borderRadius: 6,
                        borderSkipped: false,
                        barPercentage: 0.7,
                        categoryPercentage: 0.62
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: { left: 8, right: 8, top: 8, bottom: 0 }
                },
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        align: 'start',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            boxWidth: 8,
                            boxHeight: 8,
                            padding: 16,
                            color: '#64748B',
                            font: { family: 'Inter', size: 12, weight: '500' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0F172A',
                        padding: 12,
                        cornerRadius: 8,
                        titleFont: { family: 'Inter', size: 12, weight: '600' },
                        bodyFont: { family: 'Inter', size: 12 },
                        callbacks: {
                            label: (c) => ` ${c.dataset.label}: Rp ${new Intl.NumberFormat('id-ID').format(c.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: {
                            color: '#64748B',
                            font: { family: 'Inter', size: 11 }
                        }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxVal === 0 ? 1000000 : undefined,
                        border: { display: false },
                        grid: {
                            color: '#F1F5F9',
                            drawTicks: false
                        },
                        ticks: {
                            maxTicksLimit: 6,
                            padding: 10,
                            color: '#94A3B8',
                            font: { family: 'Inter', size: 11 },
                            callback: (value) => formatCompactRp(value)
                        }
                    }
                }
            }
        });
    }
</script>
@endpush