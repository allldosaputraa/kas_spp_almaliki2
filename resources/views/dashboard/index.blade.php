@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', auth()->user()->isPengasuh() ? 'Ringkasan Eksekutif Pengasuh' : 'Ringkasan Keuangan Pondok')

@section('content')
{{-- 4 Kartu Metrik Fintech --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="ft-kpi-label">Saldo Kas Operasional</span>
                <span class="ft-kpi-icon emerald"><i class="bi bi-wallet2"></i></span>
            </div>
            <div class="ft-kpi-value num-tabular" style="color:#047857;">Rp {{ number_format($saldoKas, 0, ',', '.') }}</div>
            <div class="ft-kpi-meta num-tabular">Total Masuk: Rp {{ number_format($totalKasMasuk, 0, ',', '.') }}</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="ft-kpi-label">Total Kas Keluar</span>
                <span class="ft-kpi-icon rose"><i class="bi bi-arrow-up-right"></i></span>
            </div>
            <div class="ft-kpi-value num-tabular">Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}</div>
            <div class="ft-kpi-meta">Tervalidasi nota fisik (vouching)</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="ft-kpi-label">Santri Aktif</span>
                <span class="ft-kpi-icon sky"><i class="bi bi-people"></i></span>
            </div>
            <div class="ft-kpi-value num-tabular">{{ $totalSantriAktif }} <span class="fs-6 fw-medium text-muted">Santri</span></div>
            <div class="ft-kpi-meta">{{ $totalGolonganAktif }} golongan tarif SPP aktif</div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card">
            <div class="d-flex justify-content-between align-items-center">
                <span class="ft-kpi-label">Antrean Verifikasi SPP</span>
                <span class="ft-kpi-icon amber"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <div class="ft-kpi-value num-tabular">{{ $menungguVerifikasi }} <span class="fs-6 fw-medium text-muted">Tagihan</span></div>
            <div class="ft-kpi-meta">Belum lunas / ditolak: {{ $tunggakanSpp }} tagihan</div>
        </div>
    </div>
</div>

{{-- Grafik Arus Kas & Aksi Cepat --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-4">
                <div>
                    <h6 class="fw-bold mb-1" style="letter-spacing:-0.015em;">Arus Kas Operasional (6 Bulan Terakhir)</h6>
                    <div class="small text-muted">Perbandingan real-time Kas Masuk (SPP & Donasi) terhadap Kas Keluar</div>
                </div>
                <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-file-earmark-bar-graph me-1"></i> Laporan Lengkap
                </a>
            </div>
            <div style="height: 265px;">
                <canvas id="chartArusKas"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card p-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h6 class="fw-bold mb-1" style="letter-spacing:-0.015em;">
                    Aksi Cepat {{ auth()->user()->isPengasuh() ? 'Pengasuh' : 'Bendahara' }}
                </h6>
                <p class="small text-muted mb-3">
                    @if(auth()->user()->isBendahara())
                        Rekening Resmi Pondok: <span class="font-monospace fw-semibold text-dark">0111241767</span>
                    @else
                        Pemantauan arus kas, jejak audit permanen, dan rekonsiliasi tutup buku bulanan.
                    @endif
                </p>

                <div class="d-grid gap-2">
                    @if(auth()->user()->isBendahara())
                        <a href="{{ route('spp.index') }}" class="btn btn-success d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-receipt-cutoff me-2"></i> Kelola Tagihan & Verifikasi SPP</span>
                            <i class="bi bi-arrow-right-short fs-5"></i>
                        </a>
                        <a href="{{ route('kas.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-journal-plus me-2 text-success"></i> Catat Kas Masuk / Keluar</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('whatsapp.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-whatsapp me-2 text-success"></i> Pengingat & Log Gateway</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-download me-2 text-dark"></i> Ekspor Buku Besar & SPP</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                    @else
                        <a href="{{ route('audit.index') }}" class="btn btn-primary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-shield-check me-2"></i> Audit & Rekonsiliasi Kas</span>
                            <i class="bi bi-arrow-right-short fs-5"></i>
                        </a>
                        <a href="{{ route('kas.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-journal-bookmark me-2"></i> Buku Kas & Bukti Nota</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('spp.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-receipt-cutoff me-2"></i> Status Pembayaran SPP</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-secondary d-flex align-items-center justify-content-between">
                            <span><i class="bi bi-file-earmark-pdf me-2"></i> Unduh Laporan Keuangan</span>
                            <i class="bi bi-chevron-right small text-muted"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="mt-4 pt-3 border-top d-flex align-items-center gap-2 small" style="color:#64748b;">
                <i class="bi bi-patch-check-fill text-success"></i>
                <span>Immutable Audit Trail & No Hard Delete Aktif</span>
            </div>
        </div>
    </div>
</div>

{{-- Ledger Terbaru & Antrean Verifikasi --}}
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="letter-spacing:-0.015em;">5 Mutasi Buku Kas Terbaru</h6>
                <a href="{{ route('kas.index') }}" class="small fw-semibold text-decoration-none" style="color:#059669;">
                    Lihat semua <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Transaksi</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $trx)
                        <tr>
                            <td class="text-nowrap text-muted">{{ $trx->tanggal_transaksi->format('d/m/Y') }}</td>
                            <td>
                                <span class="badge {{ $trx->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }} me-1">
                                    {{ $trx->kategoriKas->kode_kategori }}
                                </span>
                                <span class="fw-medium">{{ Str::limit($trx->uraian, 46) }}</span>
                            </td>
                            <td class="text-end fw-semibold text-nowrap num-tabular {{ $trx->jenis === 'masuk' ? 'text-success' : 'text-danger' }}">
                                {{ $trx->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($trx->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="bi bi-inbox fs-4 d-block mb-1 opacity-50"></i>
                                Belum ada mutasi buku kas.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0" style="letter-spacing:-0.015em;">Antrean Verifikasi Bukti SPP</h6>
                <a href="{{ route('spp.index', ['status' => 'menunggu_verifikasi']) }}" class="small fw-semibold text-decoration-none" style="color:#059669;">
                    Buka antrean <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Santri</th>
                            <th>Periode</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($antreanSpp as $antre)
                        <tr>
                            <td>
                                <div class="fw-semibold">{{ $antre->santri->nama_santri }}</div>
                                <span class="badge text-bg-secondary mt-1">{{ strtoupper($antre->metode_bayar) }}</span>
                            </td>
                            <td class="text-muted">{{ $daftarBulan[$antre->bulan] ?? $antre->bulan }} {{ $antre->tahun }}</td>
                            <td class="text-end fw-semibold num-tabular" style="color:#b45309;">
                                Rp {{ number_format($antre->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                <i class="bi bi-check2-circle fs-4 d-block mb-1 opacity-50 text-success"></i>
                                Tidak ada bukti bayar yang menunggu verifikasi.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
    const ctx = document.getElementById('chartArusKas');
    if (ctx) {
        const dataMasuk = @json($chartMasuk);
        const dataKeluar = @json($chartKeluar);
        const maxVal = Math.max(...dataMasuk, ...dataKeluar, 0);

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
                        barPercentage: 0.72,
                        categoryPercentage: 0.65
                    },
                    {
                        label: 'Kas Keluar',
                        data: dataKeluar,
                        backgroundColor: '#e11d48',
                        hoverBackgroundColor: '#be123c',
                        borderRadius: 6,
                        borderSkipped: false,
                        barPercentage: 0.72,
                        categoryPercentage: 0.65
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            usePointStyle: true,
                            pointStyle: 'circle',
                            padding: 18,
                            color: '#475569',
                            font: { family: 'Plus Jakarta Sans', size: 12, weight: '600' }
                        }
                    },
                    tooltip: {
                        backgroundColor: '#0f172a',
                        padding: 12,
                        cornerRadius: 10,
                        titleFont: { family: 'Plus Jakarta Sans', size: 12 },
                        bodyFont: { family: 'Plus Jakarta Sans', size: 12 },
                        callbacks: {
                            label: ctx => ` ${ctx.dataset.label}: Rp ${new Intl.NumberFormat('id-ID').format(ctx.parsed.y)}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { color: '#64748b', font: { family: 'Plus Jakarta Sans', size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMax: maxVal === 0 ? 1000000 : undefined,
                        border: { display: false, dash: [4, 4] },
                        grid: { color: '#f1f5f9' },
                        ticks: {
                            precision: 0,
                            color: '#64748b',
                            font: { family: 'Plus Jakarta Sans', size: 11 },
                            callback: value => 'Rp ' + new Intl.NumberFormat('id-ID').format(value)
                        }
                    }
                }
            }
        });
    }
</script>
@endpush