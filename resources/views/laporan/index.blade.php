@extends('layouts.app')

@section('title', 'Laporan & Ekspor')
@section('page_title', 'Laporan Keuangan & Ekspor PDF / Excel')

@section('content')
{{-- BAGIAN 1: BUKU BESAR KAS OPERASIONAL --}}
<div class="card p-3 p-md-4 mb-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h6 class="fw-bold text-success mb-1"><i class="bi bi-book me-1"></i> 1. Laporan Buku Besar Kas Operasional</h6>
            <small class="text-muted">Menghitung otomatis Saldo Awal, Kas Masuk (termasuk SPP), Kas Keluar, dan Saldo Berjalan (hanya transaksi sah non-VOID).</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.buku-besar.pdf', ['tanggal_mulai' => $bukuBesar['tanggal_mulai'], 'tanggal_selesai' => $bukuBesar['tanggal_selesai']]) }}"
               target="_blank" class="btn btn-danger btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.buku-besar.excel', ['tanggal_mulai' => $bukuBesar['tanggal_mulai'], 'tanggal_selesai' => $bukuBesar['tanggal_selesai']]) }}"
               class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="spp_bulan" value="{{ request('spp_bulan', $rekapSpp['bulan']) }}">
        <input type="hidden" name="spp_tahun" value="{{ request('spp_tahun', $rekapSpp['tahun']) }}">
        <input type="hidden" name="spp_status" value="{{ request('spp_status', $rekapSpp['status_filter']) }}">
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Mulai</label>
            <input type="date" name="tanggal_mulai" value="{{ $bukuBesar['tanggal_mulai'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label small fw-semibold mb-1">Tanggal Selesai</label>
            <input type="date" name="tanggal_selesai" value="{{ $bukuBesar['tanggal_selesai'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-auto">
            <button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-funnel me-1"></i> Tampilkan Periode</button>
        </div>
    </form>

    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3">
            <div class="bg-light border rounded p-2">
                <div class="small text-muted">Saldo Awal</div>
                <div class="fw-bold">Rp {{ number_format($bukuBesar['saldo_awal'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-light border rounded p-2">
                <div class="small text-muted">Total Masuk</div>
                <div class="fw-bold text-success">Rp {{ number_format($bukuBesar['total_masuk'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-light border rounded p-2">
                <div class="small text-muted">Total Keluar</div>
                <div class="fw-bold text-danger">Rp {{ number_format($bukuBesar['total_keluar'], 0, ',', '.') }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bg-success bg-opacity-10 border border-success border-opacity-25 rounded p-2">
                <div class="small text-success fw-semibold">Saldo Akhir</div>
                <div class="fw-bold text-success">Rp {{ number_format($bukuBesar['saldo_akhir'], 0, ',', '.') }}</div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Tanggal</th>
                    <th>Kode</th>
                    <th>Kategori & Uraian</th>
                    <th class="text-end">Debit (Masuk)</th>
                    <th class="text-end">Kredit (Keluar)</th>
                    <th class="text-end">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bukuBesar['baris'] as $item)
                    @php $row = $item['model']; @endphp
                    <tr>
                        <td class="text-nowrap small">{{ $row->tanggal_transaksi->format('d/m/Y') }}</td>
                        <td class="font-monospace small">{{ $row->kode_transaksi }}</td>
                        <td class="small">
                            <span class="badge {{ $row->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $row->kategoriKas->kode_kategori }}</span>
                            {{ $row->uraian }}
                        </td>
                        <td class="text-end text-success small text-nowrap">{{ $row->jenis === 'masuk' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '-' }}</td>
                        <td class="text-end text-danger small text-nowrap">{{ $row->jenis === 'keluar' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '-' }}</td>
                        <td class="text-end fw-semibold small text-nowrap">Rp {{ number_format($item['saldo_berjalan'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3 small">Tidak ada transaksi kas sah pada rentang tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- BAGIAN 2: REKAPITULASI & TUNGGAKAN SPP --}}
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
        <div>
            <h6 class="fw-bold text-primary mb-1"><i class="bi bi-card-checklist me-1"></i> 2. Laporan Rekapitulasi & Tunggakan SPP Santri</h6>
            <small class="text-muted">Siap dicetak untuk laporan bulanan Bendahara maupun evaluasi tunggakan Pengasuh.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.spp.pdf', ['spp_bulan' => $rekapSpp['bulan'], 'spp_tahun' => $rekapSpp['tahun'], 'spp_status' => $rekapSpp['status_filter']]) }}"
               target="_blank" class="btn btn-danger btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.spp.excel', ['spp_bulan' => $rekapSpp['bulan'], 'spp_tahun' => $rekapSpp['tahun'], 'spp_status' => $rekapSpp['status_filter']]) }}"
               class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end mb-3">
        <input type="hidden" name="tanggal_mulai" value="{{ $bukuBesar['tanggal_mulai'] }}">
        <input type="hidden" name="tanggal_selesai" value="{{ $bukuBesar['tanggal_selesai'] }}">
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Bulan</label>
            <select name="spp_bulan" class="form-select form-select-sm">
                <option value="">Semua Bulan</option>
                @foreach($daftarBulan as $num => $nama)
                    <option value="{{ $num }}" {{ (string)$rekapSpp['bulan'] === (string)$num ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small fw-semibold mb-1">Tahun</label>
            <input type="number" name="spp_tahun" value="{{ $rekapSpp['tahun'] }}" class="form-control form-control-sm">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label small fw-semibold mb-1">Filter Status</label>
            <select name="spp_status" class="form-select form-select-sm">
                <option value="tunggakan" {{ $rekapSpp['status_filter'] === 'tunggakan' ? 'selected' : '' }}>Khusus Tunggakan (Belum Lunas / Ditolak)</option>
                <option value="semua" {{ $rekapSpp['status_filter'] === 'semua' ? 'selected' : '' }}>Semua Status SPP</option>
                <option value="lunas" {{ $rekapSpp['status_filter'] === 'lunas' ? 'selected' : '' }}>Khusus Lunas</option>
                <option value="menunggu_verifikasi" {{ $rekapSpp['status_filter'] === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
            </select>
        </div>
        <div class="col-12 col-md-auto">
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="bi bi-funnel me-1"></i> Tampilkan Rekap</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>NIS & Santri</th>
                    <th>Kamar & No. WA Wali</th>
                    <th>Periode</th>
                    <th class="text-end">Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapSpp['data'] as $row)
                <tr>
                    <td class="small">{{ $loop->iteration }}</td>
                    <td class="small">
                        <div class="fw-semibold">{{ $row->santri->nama_santri }}</div>
                        <small class="text-muted">{{ $row->santri->nis }} • {{ $row->kode_kuitansi }}</small>
                    </td>
                    <td class="small">
                        <div>{{ $row->santri->kamar_asrama }}</div>
                        <small class="text-muted">{{ $row->santri->no_wa_wali }}</small>
                    </td>
                    <td class="small">{{ $daftarBulan[$row->bulan] ?? $row->bulan }} {{ $row->tahun }}</td>
                    <td class="text-end fw-semibold small text-nowrap">Rp {{ number_format($row->nominal, 0, ',', '.') }}</td>
                    <td>
                        @php
                            $w = match($row->status) {
                                'lunas' => 'success',
                                'menunggu_verifikasi' => 'warning',
                                'ditolak' => 'danger',
                                default => 'secondary',
                            };
                        @endphp
                        <span class="badge text-bg-{{ $w }} text-uppercase">{{ str_replace('_', ' ', $row->status) }}</span>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center text-muted py-3 small">Tidak ada data tagihan pada filter ini.</td></tr>
                @endforelse
            </tbody>
            @if($rekapSpp['data']->isNotEmpty())
            <tfoot class="table-light fw-bold small">
                <tr>
                    <td colspan="4" class="text-end">TOTAL NOMINAL PADA FILTER INI:</td>
                    <td class="text-end text-primary">Rp {{ number_format($rekapSpp['total_tagihan'], 0, ',', '.') }}</td>
                    <td>{{ $rekapSpp['data']->count() }} tagihan</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection