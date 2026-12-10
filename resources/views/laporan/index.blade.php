@extends('layouts.app')

@section('title', 'Laporan & Ekspor')
@section('page_title', 'Laporan Keuangan & Ekspor PDF / Excel')
@section('page_subtitle', 'Buku Besar Kas Operasional ber-saldo berjalan dan Rekapitulasi Tunggakan SPP siap cetak')

@section('content')
{{-- =====================================================================
     BAGIAN 1: LAPORAN BUKU BESAR KAS OPERASIONAL
     ===================================================================== --}}
<div class="ft-card mb-4">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">1. Buku Besar Kas Operasional</h2>
            <div class="text-ft-secondary" style="font-size:0.78rem;">Menghitung otomatis Saldo Awal, Debit, Kredit, dan Saldo Berjalan dari seluruh transaksi sah (non-VOID)</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.buku-besar.pdf', ['tanggal_mulai' => $bukuBesar['tanggal_mulai'], 'tanggal_selesai' => $bukuBesar['tanggal_selesai']]) }}"
               target="_blank" class="btn btn-outline-danger btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.buku-besar.excel', ['tanggal_mulai' => $bukuBesar['tanggal_mulai'], 'tanggal_selesai' => $bukuBesar['tanggal_selesai']]) }}"
               class="btn btn-ft-primary btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
            </a>
        </div>
    </div>

    {{-- Filter Tanggal Buku Besar --}}
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="spp_bulan" value="{{ request('spp_bulan', $rekapSpp['bulan']) }}">
            <input type="hidden" name="spp_tahun" value="{{ request('spp_tahun', $rekapSpp['tahun']) }}">
            <input type="hidden" name="spp_status" value="{{ request('spp_status', $rekapSpp['status_filter']) }}">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label mb-1">Tanggal Mulai</label>
                <input type="date" name="tanggal_mulai" value="{{ $bukuBesar['tanggal_mulai'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label mb-1">Tanggal Selesai</label>
                <input type="date" name="tanggal_selesai" value="{{ $bukuBesar['tanggal_selesai'] }}" class="form-control form-control-sm">
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-ft-secondary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Tampilkan Periode
                </button>
            </div>
        </form>
    </div>

    {{-- 4 Ringkasan KPI Buku Besar --}}
    <div class="p-3 p-md-4 border-bottom" style="border-color:#EDF2F7 !important;background:#FCFDFE;">
        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 bg-white border" style="border-color:#DDE5EE !important;">
                    <div class="ft-kpi-label">Saldo Awal Periode</div>
                    <div class="fw-bold nominal mt-1" style="font-size:1.15rem;">
                        Rp {{ number_format($bukuBesar['saldo_awal'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 bg-white border" style="border-color:#DDE5EE !important;">
                    <div class="ft-kpi-label">Total Debit (Masuk)</div>
                    <div class="fw-bold nominal mt-1" style="font-size:1.15rem;color:#047857;">
                        Rp {{ number_format($bukuBesar['total_masuk'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 bg-white border" style="border-color:#DDE5EE !important;">
                    <div class="ft-kpi-label">Total Kredit (Keluar)</div>
                    <div class="fw-bold nominal mt-1" style="font-size:1.15rem;color:#B91C1C;">
                        Rp {{ number_format($bukuBesar['total_keluar'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="p-3 rounded-3 border" style="background:#ECFDF5;border-color:#A7F3D0 !important;">
                    <div class="ft-kpi-label" style="color:#047857;">Saldo Akhir Periode</div>
                    <div class="fw-bold nominal mt-1" style="font-size:1.15rem;color:#047857;">
                        Rp {{ number_format($bukuBesar['saldo_akhir'], 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Mutasi Buku Besar --}}
    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Kategori &amp; Uraian</th>
                    <th class="text-end">Debit (Masuk)</th>
                    <th class="text-end">Kredit (Keluar)</th>
                    <th class="text-end">Saldo Berjalan</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bukuBesar['baris'] as $item)
                    @php $row = $item['model']; @endphp
                    <tr>
                        <td class="text-nowrap text-ft-secondary nominal">{{ $row->tanggal_transaksi->format('d/m/Y') }}</td>
                        <td class="font-monospace text-nowrap" style="font-size:0.78rem;">{{ $row->kode_transaksi }}</td>
                        <td>
                            <span class="badge-ft {{ $row->jenis === 'masuk' ? 'badge-ft-success' : 'badge-ft-danger' }} me-1">
                                {{ $row->kategoriKas->kode_kategori }}
                            </span>
                            <span>{{ $row->uraian }}</span>
                        </td>
                        <td class="text-end nominal" style="color:{{ $row->jenis === 'masuk' ? '#047857' : '#8492A6' }};">
                            {{ $row->jenis === 'masuk' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '—' }}
                        </td>
                        <td class="text-end nominal" style="color:{{ $row->jenis === 'keluar' ? '#B91C1C' : '#8492A6' }};">
                            {{ $row->jenis === 'keluar' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '—' }}
                        </td>
                        <td class="text-end fw-semibold nominal">
                            Rp {{ number_format($item['saldo_berjalan'], 0, ',', '.') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-ft-secondary">
                            Tidak ada transaksi kas sah pada rentang tanggal {{ $bukuBesar['tanggal_mulai'] }} s.d. {{ $bukuBesar['tanggal_selesai'] }}.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- =====================================================================
     BAGIAN 2: LAPORAN REKAPITULASI & TUNGGAKAN SPP SANTRI
     ===================================================================== --}}
<div class="ft-card">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">2. Rekapitulasi &amp; Tunggakan SPP Santri</h2>
            <div class="text-ft-secondary" style="font-size:0.78rem;">Siap dicetak untuk laporan bulanan Bendahara maupun evaluasi tunggakan Pengasuh</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('laporan.spp.pdf', ['spp_bulan' => $rekapSpp['bulan'], 'spp_tahun' => $rekapSpp['tahun'], 'spp_status' => $rekapSpp['status_filter']]) }}"
               target="_blank" class="btn btn-outline-danger btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i> Cetak PDF
            </a>
            <a href="{{ route('laporan.spp.excel', ['spp_bulan' => $rekapSpp['bulan'], 'spp_tahun' => $rekapSpp['tahun'], 'spp_status' => $rekapSpp['status_filter']]) }}"
               class="btn btn-ft-primary btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Ekspor Excel (CSV)
            </a>
        </div>
    </div>

    {{-- Filter Rekap SPP --}}
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('laporan.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tanggal_mulai" value="{{ $bukuBesar['tanggal_mulai'] }}">
            <input type="hidden" name="tanggal_selesai" value="{{ $bukuBesar['tanggal_selesai'] }}">
            <div class="col-6 col-md-3 col-lg-2">
                <label class="form-label mb-1">Bulan</label>
                <select name="spp_bulan" class="form-select form-select-sm">
                    <option value="">Semua Bulan</option>
                    @foreach($daftarBulan as $num => $nama)
                        <option value="{{ $num }}" {{ (string)$rekapSpp['bulan'] === (string)$num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2 col-lg-2">
                <label class="form-label mb-1">Tahun</label>
                <input type="number" name="spp_tahun" value="{{ $rekapSpp['tahun'] }}" class="form-control form-control-sm nominal">
            </div>
            <div class="col-12 col-md-4 col-lg-3">
                <label class="form-label mb-1">Filter Status</label>
                <select name="spp_status" class="form-select form-select-sm">
                    <option value="tunggakan" {{ $rekapSpp['status_filter'] === 'tunggakan' ? 'selected' : '' }}>Khusus Tunggakan (Belum Lunas / Ditolak)</option>
                    <option value="semua" {{ $rekapSpp['status_filter'] === 'semua' ? 'selected' : '' }}>Semua Status SPP</option>
                    <option value="lunas" {{ $rekapSpp['status_filter'] === 'lunas' ? 'selected' : '' }}>Khusus Lunas</option>
                    <option value="menunggu_verifikasi" {{ $rekapSpp['status_filter'] === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                </select>
            </div>
            <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-ft-secondary btn-sm">
                    <i class="bi bi-funnel me-1"></i> Tampilkan Rekap
                </button>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th style="width:52px;">No</th>
                    <th>Santri &amp; Kuitansi</th>
                    <th>Kamar &amp; WA Wali</th>
                    <th>Periode</th>
                    <th class="text-end">Nominal</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rekapSpp['data'] as $row)
                @php
                    $statusBadge = match($row->status) {
                        'lunas' => ['badge-ft-success', 'Lunas'],
                        'menunggu_verifikasi' => ['badge-ft-warning', 'Menunggu Checker'],
                        'ditolak' => ['badge-ft-danger', 'Ditolak'],
                        default => ['badge-ft-neutral', 'Belum Lunas'],
                    };
                @endphp
                <tr>
                    <td class="text-ft-muted nominal">{{ $loop->iteration }}</td>
                    <td>
                        <div class="fw-semibold">{{ $row->santri->nama_santri }}</div>
                        <div class="text-ft-muted font-monospace" style="font-size:0.75rem;">{{ $row->santri->nis }} &middot; {{ $row->kode_kuitansi }}</div>
                    </td>
                    <td>
                        <div>{{ $row->santri->kamar_asrama }}</div>
                        <div class="text-ft-secondary font-monospace" style="font-size:0.75rem;">{{ $row->santri->no_wa_wali }}</div>
                    </td>
                    <td class="text-nowrap">{{ $daftarBulan[$row->bulan] ?? $row->bulan }} {{ $row->tahun }}</td>
                    <td class="text-end fw-semibold nominal">Rp {{ number_format($row->nominal, 0, ',', '.') }}</td>
                    <td>
                        <span class="badge-ft {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-ft-secondary">
                        Tidak ada data tagihan SPP pada filter ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
            @if($rekapSpp['data']->isNotEmpty())
            <tfoot>
                <tr style="background:#F4F7FA;border-top:1px solid #DDE5EE;">
                    <td colspan="4" class="text-end fw-semibold text-ft-secondary py-3 px-3">TOTAL NOMINAL PADA FILTER INI:</td>
                    <td class="text-end fw-bold nominal py-3 px-3" style="color:#047857;">
                        Rp {{ number_format($rekapSpp['total_tagihan'], 0, ',', '.') }}
                    </td>
                    <td class="fw-semibold text-ft-secondary py-3 px-3">{{ $rekapSpp['data']->count() }} tagihan</td>
                </tr>
            </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection