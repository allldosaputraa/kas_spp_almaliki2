@extends('layouts.app')

@section('title', 'Dashboard')
@section('page_title', auth()->user()->isPengasuh() ? 'Dashboard Eksekutif Pengasuh' : 'Dashboard Bendahara')

@section('content')
{{-- 4 Kartu Ringkasan Utama --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-success">
            <div class="text-muted small">Saldo Kas Operasional</div>
            <h4 class="fw-bold text-success mt-1 mb-0">Rp {{ number_format($saldoKas, 0, ',', '.') }}</h4>
            <small class="text-muted mt-1">Total Masuk: Rp {{ number_format($totalKasMasuk, 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 h-100 border-start border-4 border-danger">
            <div class="text-muted small">Total Kas Keluar</div>
            <h4 class="fw-bold text-danger mt-1 mb-0">Rp {{ number_format($totalKasKeluar, 0, ',', '.') }}</h4>
            <small class="text-muted mt-1">Seluruhnya tervalidasi nota fisik</small>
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
            <small class="text-muted mt-1">Belum lunas / ditolak: {{ $tunggakanSpp }} tagihan</small>
        </div>
    </div>
</div>

{{-- Grafik Arus Kas & Pintasan Cepat --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-lg-8">
        <div class="card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-bar-chart-line text-success me-1"></i> Grafik Arus Kas Operasional (6 Bulan Terakhir)</h6>
                    <small class="text-muted">Perbandingan real-time Kas Masuk (SPP & Donasi) vs. Kas Keluar Operasional</small>
                </div>
                <a href="{{ route('laporan.index') }}" class="btn btn-outline-success btn-sm">Lihat Laporan</a>
            </div>
            <div style="height: 250px;">
                <canvas id="chartArusKas"></canvas>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-4">
        <div class="card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
            <div>
                <h6 class="fw-bold mb-2">Panel Kendali {{ auth()->user()->isPengasuh() ? 'Pengasuh' : 'Bendahara' }}</h6>
                @if(auth()->user()->isBendahara())
                    <p class="small text-muted mb-3">Kelola penagihan SPP bulanan, verifikasi mutasi Rekening <strong>0111241767</strong> / QRIS, dan pencatatan kas harian pondok.</p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('spp.index') }}" class="btn btn-success btn-sm text-start">
                            <i class="bi bi-receipt me-2"></i> Kelola Tagihan & Verifikasi SPP
                        </a>
                        <a href="{{ route('kas.index') }}" class="btn btn-outline-success btn-sm text-start">
                            <i class="bi bi-journal-plus me-2"></i> Catat Kas Masuk / Kas Keluar
                        </a>
                        <a href="{{ route('whatsapp.index') }}" class="btn btn-outline-primary btn-sm text-start">
                            <i class="bi bi-whatsapp me-2"></i> Kirim Pengingat & Log Gateway
                        </a>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-dark btn-sm text-start">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Cetak Buku Besar & Rekap SPP
                        </a>
                    </div>
                @else
                    <p class="small text-muted mb-3">Pantau posisi saldo kas, bukti nota pengeluaran, riwayat <em>immutable audit trail</em>, dan lakukan pengesahan rekonsiliasi tutup buku bulanan.</p>
                    <div class="d-grid gap-2">
                        <a href="{{ route('audit.index') }}" class="btn btn-primary btn-sm text-start">
                            <i class="bi bi-clipboard-check me-2"></i> Rekonsiliasi Tutup Buku & Audit Log
                        </a>
                        <a href="{{ route('kas.index') }}" class="btn btn-outline-primary btn-sm text-start">
                            <i class="bi bi-journal-text me-2"></i> Periksa Buku Kas & Bukti Nota
                        </a>
                        <a href="{{ route('spp.index') }}" class="btn btn-outline-success btn-sm text-start">
                            <i class="bi bi-receipt me-2"></i> Pantau Status Pembayaran SPP
                        </a>
                        <a href="{{ route('laporan.index') }}" class="btn btn-outline-dark btn-sm text-start">
                            <i class="bi bi-file-earmark-pdf me-2"></i> Unduh Laporan Keuangan (PDF/Excel)
                        </a>
                    </div>
                @endif
            </div>
            <div class="border-top pt-2 mt-3 small text-muted">
                <i class="bi bi-shield-check text-success"></i> Audit Trail & No Hard Delete Aktif
            </div>
        </div>
    </div>
</div>

{{-- Tabel Transaksi Kas Terbaru & Antrean Verifikasi SPP --}}
<div class="row g-3">
    <div class="col-12 col-lg-7">
        <div class="card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-success me-1"></i> 5 Mutasi Buku Kas Terbaru</h6>
                <a href="{{ route('kas.index') }}" class="small text-decoration-none">Semua Kas &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tanggal</th>
                            <th>Uraian</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksiTerbaru as $trx)
                        <tr>
                            <td class="small text-nowrap">{{ $trx->tanggal_transaksi->format('d/m/Y') }}</td>
                            <td class="small">
                                <span class="badge {{ $trx->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $trx->kategoriKas->kode_kategori }}</span>
                                {{ Str::limit($trx->uraian, 48) }}
                            </td>
                            <td class="text-end small fw-bold text-nowrap {{ $trx->jenis === 'masuk' ? 'text-success' : 'text-danger' }}">
                                {{ $trx->jenis === 'masuk' ? '+' : '-' }} Rp {{ number_format($trx->nominal, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3 small">Belum ada transaksi kas.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card p-3 p-md-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-hourglass-split text-warning me-1"></i> Antrean Verifikasi Bukti SPP</h6>
                <a href="{{ route('spp.index', ['status' => 'menunggu_verifikasi']) }}" class="small text-decoration-none">Buka SPP &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Santri</th>
                            <th>Periode</th>
                            <th class="text-end">Nominal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($antreanSpp as $antre)
                        <tr>
                            <td class="small">
                                <div class="fw-semibold">{{ $antre->santri->nama_santri }}</div>
                                <small class="text-muted text-uppercase">{{ $antre->metode_bayar }}</small>
                            </td>
                            <td class="small">{{ $daftarBulan[$antre->bulan] ?? $antre->bulan }} {{ $antre->tahun }}</td>
                            <td class="text-end small fw-bold text-warning">Rp {{ number_format($antre->nominal, 0, ',', '.') }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="3" class="text-center text-muted py-3 small">Tidak ada bukti bayar yang menunggu verifikasi.</td></tr>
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
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: @json($chartLabels),
                datasets: [
                    {
                        label: 'Kas Masuk (Rp)',
                        data: @json($chartMasuk),
                        backgroundColor: 'rgba(25, 135, 84, 0.85)',
                        borderRadius: 6
                    },
                    {
                        label: 'Kas Keluar (Rp)',
                        data: @json($chartKeluar),
                        backgroundColor: 'rgba(220, 53, 69, 0.85)',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: value => 'Rp ' + new Intl.NumberFormat('id-ID').format(value)
                        }
                    }
                }
            }
        });
    }
</script>
@endpush