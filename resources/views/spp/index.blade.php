@extends('layouts.app')

@section('title', 'Pembayaran SPP')
@section('page_title', 'Pembayaran SPP & Verifikasi Maker-Checker')
@section('page_subtitle', 'Periode ' . ($daftarBulan[$bulan] ?? $bulan) . ' ' . $tahun . ' — Sinkronisasi otomatis ke Buku Kas Umum')

@section('topbar_actions')
    @if(auth()->user()->isBendahara())
        <button type="button" class="btn btn-ft-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalGenerate">
            <i class="bi bi-lightning-charge"></i>
            <span class="d-none d-sm-inline">Generate Tagihan</span>
        </button>
    @endif
@endsection

@section('content')
{{-- =====================================================================
     BARIS 1: 3 KARTU KPI PERIODE SPP
     ===================================================================== --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Total Tagihan ({{ $daftarBulan[$bulan] }} {{ $tahun }})</span>
                <span class="ft-kpi-icon info"><i class="bi bi-receipt"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal">Rp {{ number_format($ringkasan['total_tagihan'], 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">Belum lunas / ditolak: {{ $ringkasan['jumlah_belum'] }} santri</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">SPP Terkumpul (Lunas)</span>
                <span class="ft-kpi-icon emerald"><i class="bi bi-check-circle"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#047857;">Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</div>
                <div class="ft-kpi-meta">{{ $ringkasan['jumlah_lunas'] }} santri lunas &middot; otomatis masuk kas (KM-01)</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Antrean Verifikasi Maker-Checker</span>
                <span class="ft-kpi-icon warning"><i class="bi bi-shield-check"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:{{ $ringkasan['jumlah_verifikasi'] > 0 ? '#B45309' : '#0F172A' }};">
                    {{ $ringkasan['jumlah_verifikasi'] }} <span class="fw-medium text-ft-secondary" style="font-size:0.9rem;">Tagihan</span>
                </div>
                <div class="ft-kpi-meta">Cek mutasi Rek. <span class="font-monospace text-dark">0111241767</span> / QRIS</div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BARIS 2: KARTU UTAMA — FILTER BAR SATU BARIS & TABEL FINANSIAL
     ===================================================================== --}}
<div class="ft-card">
    {{-- Filter Bar Satu Baris --}}
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('spp.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-ft-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Cari nama santri atau NIS...">
                </div>
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <select name="bulan" class="form-select form-select-sm" aria-label="Filter Bulan">
                    @foreach($daftarBulan as $num => $nama)
                        <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-2 col-lg-1">
                <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm nominal" aria-label="Filter Tahun">
            </div>
            <div class="col-6 col-sm-4 col-lg-2">
                <select name="status" class="form-select form-select-sm" aria-label="Filter Status">
                    <option value="">Semua Status</option>
                    <option value="menunggu_verifikasi" {{ $status === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Checker</option>
                    <option value="belum_lunas" {{ $status === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                    <option value="lunas" {{ $status === 'lunas' ? 'selected' : '' }}>Lunas</option>
                    <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-lg-2">
                <select name="metode" class="form-select form-select-sm" aria-label="Filter Jalur">
                    <option value="">Semua Jalur</option>
                    <option value="tunai" {{ ($metode ?? '') === 'tunai' ? 'selected' : '' }}>Tunai</option>
                    <option value="transfer" {{ ($metode ?? '') === 'transfer' ? 'selected' : '' }}>Transfer Bank</option>
                    <option value="qris" {{ ($metode ?? '') === 'qris' ? 'selected' : '' }}>QRIS Statis</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2 justify-content-lg-end">
                <button type="submit" class="btn btn-ft-secondary btn-sm flex-grow-1 flex-lg-grow-0">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status', 'metode']))
                    <a href="{{ route('spp.index', ['bulan' => $bulan, 'tahun' => $tahun]) }}" class="btn btn-ft-secondary btn-sm" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Daftar Tagihan & Antrean Verifikasi --}}
    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Santri &amp; Kuitansi</th>
                    <th>Jalur</th>
                    <th>Status</th>
                    <th>Waktu Bayar</th>
                    <th class="text-end">Nominal</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihan as $item)
                    @php
                        $isDuplicate = $item->file_hash && in_array($item->file_hash, $duplicateHashes ?? [], true);
                        $statusBadge = match($item->status) {
                            'lunas' => ['badge-ft-success', 'Lunas'],
                            'menunggu_verifikasi' => ['badge-ft-warning', 'Menunggu Checker'],
                            'ditolak' => ['badge-ft-danger', 'Ditolak'],
                            default => ['badge-ft-neutral', 'Belum Lunas'],
                        };
                    @endphp
                    <tr class="{{ $isDuplicate ? 'row-duplicate-alert' : '' }}">
                        <td>
                            <div class="fw-semibold">{{ $item->santri->nama_santri }}</div>
                            <div class="d-flex flex-wrap align-items-center gap-2 mt-1" style="font-size:0.75rem;">
                                <span class="text-ft-secondary font-monospace">{{ $item->santri->nis }} &middot; {{ $item->kode_kuitansi }}</span>
                                <a href="{{ route('wali.tagihan', $item->magic_token) }}" target="_blank" class="text-decoration-none fw-medium" style="color:#1D4ED8;" title="Buka Portal Magic-Link Wali">
                                    <i class="bi bi-link-45deg"></i>Portal Wali
                                </a>
                                @if($item->qr_hash && $item->status === 'lunas')
                                    <a href="{{ route('verifikasi.kuitansi', $item->qr_hash) }}" target="_blank" class="text-decoration-none fw-medium" style="color:#047857;" title="Cek Keaslian QR">
                                        <i class="bi bi-qr-code-scan"></i> QR
                                    </a>
                                @endif
                            </div>
                        </td>
                        <td>
                            @if($item->metode_bayar)
                                <span class="badge-ft badge-ft-info text-uppercase">{{ $item->metode_bayar }}</span>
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
                            @if($item->catatan_verifikasi)
                                <div class="text-ft-secondary mt-1" style="font-size:0.74rem;max-width:240px;">
                                    {{ Str::limit($item->catatan_verifikasi, 52) }}
                                </div>
                            @endif
                        </td>
                        <td class="text-nowrap text-ft-secondary nominal" style="font-size:0.8rem;">
                            @if($item->tanggal_bayar)
                                {{ $item->tanggal_bayar->format('d/m/Y H:i') }}
                            @elseif($item->uploaded_at)
                                <span title="Waktu unggah bukti">{{ $item->uploaded_at->format('d/m/Y H:i') }}</span>
                            @else
                                &mdash;
                            @endif
                        </td>
                        <td class="text-end fw-semibold nominal">
                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                        </td>
                        <td class="text-end text-nowrap">
                            @if($item->status === 'lunas' && !$item->is_void)
                                <a href="{{ route('spp.kuitansi.pdf', $item) }}" target="_blank" class="btn btn-ft-secondary btn-sm" title="Unduh E-Kuitansi PDF">
                                    <i class="bi bi-file-earmark-pdf text-success me-1"></i>Kuitansi
                                </a>
                                @if(auth()->user()->isBendahara())
                                    <form action="{{ route('whatsapp.kirim-satuan', $item) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success btn-sm" title="Kirim Ulang E-Kuitansi via WhatsApp">
                                            <i class="bi bi-whatsapp"></i>
                                        </button>
                                    </form>
                                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalVoidSpp{{ $item->id }}" title="Void Pelunasan">
                                        <i class="bi bi-arrow-counterclockwise"></i>
                                    </button>
                                @endif
                            @elseif($item->status === 'menunggu_verifikasi' && !$item->is_void)
                                <button type="button"
                                        class="btn btn-ft-primary btn-sm"
                                        data-bs-toggle="offcanvas"
                                        data-bs-target="#drawerVerif{{ $item->id }}"
                                        aria-controls="drawerVerif{{ $item->id }}">
                                    <i class="bi bi-shield-check me-1"></i> Periksa
                                </button>
                            @elseif(auth()->user()->isBendahara() && in_array($item->status, ['belum_lunas', 'ditolak']) && !$item->is_void)
                                <button type="button" class="btn btn-ft-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalTunai{{ $item->id }}">
                                    <i class="bi bi-cash-coin me-1"></i>Tunai
                                </button>
                                <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBukti{{ $item->id }}">
                                    <i class="bi bi-upload me-1"></i>Bukti
                                </button>
                                <form action="{{ route('whatsapp.kirim-satuan', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Kirim Pengingat Tagihan via WhatsApp">
                                        <i class="bi bi-whatsapp"></i>
                                    </button>
                                </form>
                            @else
                                <span class="text-ft-muted small">Pantau</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-ft-secondary">
                            <i class="bi bi-receipt fs-3 d-block mb-2 text-ft-muted"></i>
                            <div class="fw-medium text-dark mb-1">Belum ada tagihan SPP untuk {{ $daftarBulan[$bulan] }} {{ $tahun }}</div>
                            @if(auth()->user()->isBendahara())
                                <div style="font-size:0.8rem;">Klik tombol <strong>Generate Tagihan</strong> di pojok kanan atas untuk membuat tagihan massal santri aktif.</div>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($tagihan->hasPages())
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color:#F1F5F9 !important;">
            <div class="text-ft-secondary" style="font-size:0.78rem;">
                Menampilkan {{ $tagihan->firstItem() }}–{{ $tagihan->lastItem() }} dari {{ $tagihan->total() }} tagihan
            </div>
            <div>{{ $tagihan->links() }}</div>
        </div>
    @endif
</div>

{{-- =====================================================================
     OFFCANVAS DRAWER VERIFIKASI MAKER-CHECKER (460px — DI LUAR TABEL)
     ===================================================================== --}}
@foreach($tagihan as $item)
    @if($item->status === 'menunggu_verifikasi' && !$item->is_void)
        @php
            $isDuplicate = $item->file_hash && in_array($item->file_hash, $duplicateHashes ?? [], true);
        @endphp
        <div class="offcanvas offcanvas-end offcanvas-ft" tabindex="-1" id="drawerVerif{{ $item->id }}" aria-labelledby="drawerVerifLabel{{ $item->id }}">
            <div class="offcanvas-header">
                <div>
                    <div class="text-ft-secondary font-monospace" style="font-size:0.74rem;">{{ $item->kode_kuitansi }}</div>
                    <h5 class="offcanvas-title fw-semibold mb-0" id="drawerVerifLabel{{ $item->id }}" style="font-size:1rem;">
                        Verifikasi Maker-Checker
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
            </div>

            <div class="offcanvas-body d-flex flex-column gap-3">
                {{-- Indikasi Duplikasi Bukti --}}
                @if($isDuplicate)
                    <div class="alert alert-danger mb-0 d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill mt-1 flex-shrink-0"></i>
                        <div>
                            <div class="fw-semibold">Terdeteksi Duplikasi Bukti Pembayaran</div>
                            <div style="font-size:0.78rem;">Sidik jari berkas (SHA-256) identik dengan transaksi lain. Wajib periksa mutasi rekening sebelum menyetujui.</div>
                        </div>
                    </div>
                @endif

                {{-- Perbandingan Nominal Tagihan vs Mutasi --}}
                <div class="p-3 rounded-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-ft-secondary" style="font-size:0.76rem;">Nominal Tagihan SPP</span>
                        <span class="badge-ft badge-ft-info text-uppercase">{{ $item->metode_bayar }}</span>
                    </div>
                    <div class="fw-bold nominal" style="font-size:1.5rem;letter-spacing:-0.025em;color:#0F172A;">
                        Rp {{ number_format($item->nominal, 0, ',', '.') }}
                    </div>
                    <div class="text-ft-secondary mt-1" style="font-size:0.76rem;">
                        Pastikan nominal mutasi masuk pada <strong>Rek. 0111241767 / Settlement QRIS</strong> persis sama dengan angka di atas.
                    </div>
                </div>

                {{-- Foto / PDF Bukti Pembayaran --}}
                <div class="ft-card p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold" style="font-size:0.82rem;">Bukti Transfer / QRIS</span>
                        @if($item->bukti_bayar_path)
                            <a href="{{ asset('storage/' . $item->bukti_bayar_path) }}" target="_blank" class="small text-decoration-none fw-medium" style="color:#059669;">
                                Perbesar <i class="bi bi-box-arrow-up-right"></i>
                            </a>
                        @endif
                    </div>

                    @if($item->bukti_bayar_path && Str::endsWith(strtolower($item->bukti_bayar_path), '.pdf'))
                        <a href="{{ asset('storage/' . $item->bukti_bayar_path) }}" target="_blank" class="btn btn-outline-danger btn-sm w-100">
                            <i class="bi bi-file-earmark-pdf me-1"></i> Buka Lampiran Bukti (PDF)
                        </a>
                    @elseif($item->bukti_bayar_path)
                        <a href="{{ asset('storage/' . $item->bukti_bayar_path) }}" target="_blank" class="d-block text-center">
                            <img src="{{ asset('storage/' . $item->bukti_bayar_path) }}" alt="Bukti Bayar {{ $item->kode_kuitansi }}" class="img-fluid rounded-2 border" style="max-height:250px;object-fit:contain;">
                        </a>
                    @else
                        <div class="p-3 text-center rounded-2 text-ft-muted small" style="background:#F8FAFC;border:1px dashed #CBD5E1;">
                            Tidak ada berkas pratinjau bukti.
                        </div>
                    @endif

                    @if($item->file_hash)
                        <div class="text-ft-muted font-monospace mt-2 text-truncate" style="font-size:0.72rem;" title="{{ $item->file_hash }}">
                            SHA-256: {{ $item->file_hash }}
                        </div>
                    @endif
                </div>

                {{-- Informasi Santri & Maker Penginput --}}
                <div class="ft-card p-3">
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Santri</span>
                        <span class="ft-receipt-value fw-semibold">{{ $item->santri->nama_santri }}</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">NIS / Kamar</span>
                        <span class="ft-receipt-value"><span class="font-monospace">{{ $item->santri->nis }}</span> &middot; {{ $item->santri->kamar_asrama }}</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Periode</span>
                        <span class="ft-receipt-value">{{ $daftarBulan[$item->bulan] }} {{ $item->tahun }}</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">Waktu Unggah (Maker)</span>
                        <span class="ft-receipt-value nominal">{{ $item->uploaded_at?->format('d/m/Y H:i') ?? '-' }} WIB</span>
                    </div>
                    <div class="ft-receipt-row">
                        <span class="ft-receipt-label">IP Pengunggah</span>
                        <span class="ft-receipt-value font-monospace">{{ $item->upload_ip ?? '-' }}</span>
                    </div>
                </div>

                {{-- Form Keputusan Checker (Khusus Bendahara) --}}
                @if(auth()->user()->isBendahara())
                    <form action="{{ route('spp.verifikasi', $item) }}" method="POST" class="ft-card p-3">
                        @csrf
                        <div class="mb-3">
                            <label for="catatanVerif{{ $item->id }}" class="form-label">
                                Catatan Verifikasi / Alasan Penolakan <span class="text-ft-muted">(wajib jika ditolak)</span>
                            </label>
                            <textarea name="catatan_verifikasi" id="catatanVerif{{ $item->id }}" class="form-control" rows="2" placeholder="Contoh: Mutasi masuk sesuai / Nominal tidak ditemukan di rekening"></textarea>
                        </div>
                        <div class="d-grid gap-2">
                            <button type="submit" name="keputusan" value="setujui" class="btn btn-ft-primary fw-semibold">
                                <i class="bi bi-check-circle me-1"></i> Setujui &amp; Sinkron ke Buku Kas
                            </button>
                            <button type="submit" name="keputusan" value="tolak" class="btn btn-outline-danger fw-semibold" onclick="return validasiTolakSpp('catatanVerif{{ $item->id }}')">
                                <i class="bi bi-x-circle me-1"></i> Tolak Pembayaran
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
@endforeach

{{-- =====================================================================
     MODAL AKSI BENDAHARA (TUNAI, UNGGAH BUKTI, VOID, GENERATE — DI LUAR TABEL)
     ===================================================================== --}}
@if(auth()->user()->isBendahara())
    @foreach($tagihan as $item)
        @if(in_array($item->status, ['belum_lunas', 'ditolak']) && !$item->is_void)
            {{-- Modal Bayar Tunai --}}
            <div class="modal fade" id="modalTunai{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('spp.bayar-tunai', $item) }}" method="POST" class="modal-content">
                        @csrf
                        <div class="modal-header">
                            <h6 class="modal-title fw-semibold">Konfirmasi Pembayaran Tunai</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="p-3 rounded-3 mb-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                                <div class="ft-receipt-row py-1">
                                    <span class="ft-receipt-label">Santri</span>
                                    <span class="ft-receipt-value fw-semibold">{{ $item->santri->nama_santri }} ({{ $item->santri->nis }})</span>
                                </div>
                                <div class="ft-receipt-row py-1">
                                    <span class="ft-receipt-label">Periode</span>
                                    <span class="ft-receipt-value">{{ $daftarBulan[$item->bulan] }} {{ $item->tahun }}</span>
                                </div>
                                <div class="ft-receipt-row py-1">
                                    <span class="ft-receipt-label">Nominal</span>
                                    <span class="ft-receipt-value fw-bold nominal text-success">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Catatan (Opsional)</label>
                                <input type="text" name="catatan_verifikasi" class="form-control" placeholder="Diterima tunai di loket kantor bendahara">
                            </div>
                            <div class="text-ft-secondary" style="font-size:0.76rem;">
                                <i class="bi bi-info-circle me-1"></i>Pelunasan otomatis masuk Buku Kas Umum (KM-01), menerbitkan QR Hash SHA-256, dan mengirim E-Kuitansi ke WhatsApp Wali.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-ft-primary btn-sm">Sah &amp; Lunaskan</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Unggah Bukti Transfer / QRIS --}}
            <div class="modal fade" id="modalBukti{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('spp.unggah-bukti', $item) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                        @csrf
                        <div class="modal-header">
                            <h6 class="modal-title fw-semibold">Unggah Bukti Transfer / QRIS</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Jalur Pembayaran</label>
                                <select name="metode_bayar" class="form-select" required>
                                    <option value="transfer">Transfer Bank (Rek. Pondok: 0111241767)</option>
                                    <option value="qris">QRIS Statis Yayasan PP Al-Maliki 2</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Foto / PDF Struk Pembayaran (Maks. 2 MB)</label>
                                <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                            </div>
                            <div class="text-ft-secondary" style="font-size:0.76rem;">
                                <i class="bi bi-shield-lock me-1"></i>Sistem otomatis menghitung <strong>File Hash SHA-256</strong> untuk menolak penggunaan ulang struk lama.
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-ft-primary btn-sm">Unggah Bukti</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        @if($item->status === 'lunas' && !$item->is_void)
            {{-- Modal Void Pelunasan SPP --}}
            <div class="modal fade" id="modalVoidSpp{{ $item->id }}" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <form action="{{ route('spp.void', $item) }}" method="POST" class="modal-content">
                        @csrf
                        <div class="modal-header">
                            <h6 class="modal-title fw-semibold text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Void Pelunasan SPP</h6>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="alert alert-warning mb-3" style="font-size:0.8rem;">
                                <strong>Mekanisme Audit (No Hard Delete):</strong><br>
                                1. Entri Kas Masuk SPP di Buku Kas Umum otomatis ditandai <strong>VOID</strong>.<br>
                                2. Kode QR Kuitansi lama langsung <strong>dihanguskan</strong>.<br>
                                3. Status kembali ke <strong>Belum Lunas</strong> dan terekam di <code>audit_logs</code>.
                            </div>
                            <div class="mb-3" style="font-size:0.84rem;">
                                Tagihan: <strong class="font-monospace">{{ $item->kode_kuitansi }}</strong> &mdash; {{ $item->santri->nama_santri }} (<span class="nominal fw-semibold">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>)
                            </div>
                            <div class="mb-2">
                                <label class="form-label">Alasan Pembatalan <span class="text-danger">*</span></label>
                                <textarea name="void_reason" class="form-control" rows="3" placeholder="Contoh: Salah pilih nama santri saat pelunasan tunai" required></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">Konfirmasi Void</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach

    {{-- Modal Generate Tagihan Massal --}}
    <div class="modal fade" id="modalGenerate" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('spp.generate') }}" method="POST" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">Generate Tagihan SPP Massal</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-ft-secondary mb-3" style="font-size:0.82rem;">
                        Sistem membuat tagihan bulanan untuk seluruh santri berstatus <strong>Aktif</strong> sesuai golongan tarif masing-masing. Santri yang sudah memiliki tagihan pada periode sama otomatis dilewati.
                    </p>
                    <div class="row g-3 mb-3">
                        <div class="col-7">
                            <label class="form-label">Bulan</label>
                            <select name="bulan" class="form-select" required>
                                @foreach($daftarBulan as $num => $nama)
                                    <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-5">
                            <label class="form-label">Tahun</label>
                            <input type="number" name="tahun" class="form-control nominal" value="{{ $tahun }}" required>
                        </div>
                    </div>
                    <div class="p-3 rounded-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="kirim_wa" value="1" id="checkKirimWa" checked>
                            <label class="form-check-label" style="font-size:0.82rem;" for="checkKirimWa">
                                <i class="bi bi-whatsapp text-success me-1"></i> Jadwalkan kirim notifikasi tagihan + Magic Link ke WhatsApp Wali Santri (jeda antrean 5–10 detik)
                            </label>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-ft-primary btn-sm">Generate Sekarang</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
    function validasiTolakSpp(textareaId) {
        const el = document.getElementById(textareaId);
        if (el && el.value.trim().length < 3) {
            el.focus();
            el.classList.add('is-invalid');
            return false;
        }
        return true;
    }
</script>
@endpush