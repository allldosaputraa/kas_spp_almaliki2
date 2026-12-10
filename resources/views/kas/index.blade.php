@extends('layouts.app')

@section('title', 'Kas Operasional')
@section('page_title', 'Buku Kas Umum & Operasional')
@section('page_subtitle', 'Pencatatan mutasi kas harian, sinkronisasi otomatis SPP, dan mekanisme No Hard Delete')

@section('topbar_actions')
    @if(auth()->user()->isBendahara())
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-ft-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalKasMasuk">
                <i class="bi bi-plus-lg"></i>
                <span class="d-none d-sm-inline">Kas Masuk</span>
            </button>
            <button type="button" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalKasKeluar">
                <i class="bi bi-dash-lg"></i>
                <span class="d-none d-sm-inline">Kas Keluar</span>
            </button>
        </div>
    @endif
@endsection

@section('content')
{{-- =====================================================================
     BARIS 1: 4 KARTU RINGKASAN SALDO KAS
     ===================================================================== --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Total Kas Masuk (Filter)</span>
                <span class="ft-kpi-icon emerald"><i class="bi bi-arrow-down-left"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#047857;">
                    Rp {{ number_format($totalMasukPeriode, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta">Termasuk sinkronisasi otomatis SPP</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Total Kas Keluar (Filter)</span>
                <span class="ft-kpi-icon danger"><i class="bi bi-arrow-up-right"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#B91C1C;">
                    Rp {{ number_format($totalKeluarPeriode, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta">Wajib lampiran bukti nota fisik</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Arus Bersih Periode</span>
                <span class="ft-kpi-icon neutral"><i class="bi bi-activity"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:{{ $saldoPeriode >= 0 ? '#0F172A' : '#B91C1C' }};">
                    {{ $saldoPeriode >= 0 ? '+' : '' }}Rp {{ number_format($saldoPeriode, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta">Selisih masuk &amp; keluar filter aktif</div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="ft-kpi-card d-flex flex-column justify-content-between">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <span class="ft-kpi-label">Saldo Akhir Kas Pondok</span>
                <span class="ft-kpi-icon info"><i class="bi bi-wallet2"></i></span>
            </div>
            <div>
                <div class="ft-kpi-value nominal" style="color:#1D4ED8;">
                    Rp {{ number_format($saldoKeseluruhan, 0, ',', '.') }}
                </div>
                <div class="ft-kpi-meta">Akumulasi seluruh transaksi sah</div>
            </div>
        </div>
    </div>
</div>

{{-- =====================================================================
     BARIS 2: FILTER BAR & TABEL MUTASI BUKU KAS
     ===================================================================== --}}
<div class="ft-card">
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('kas.index') }}" class="row g-2 align-items-center">
            <div class="col-6 col-sm-3 col-lg-2">
                <select name="bulan" class="form-select form-select-sm" aria-label="Filter Bulan">
                    <option value="">Semua Bulan</option>
                    @foreach($daftarBulan as $num => $nama)
                        <option value="{{ $num }}" {{ (string)$bulan === (string)$num ? 'selected' : '' }}>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-sm-2 col-lg-2">
                <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm nominal" aria-label="Filter Tahun">
            </div>
            <div class="col-6 col-sm-4 col-lg-2">
                <select name="jenis" class="form-select form-select-sm" aria-label="Filter Jenis">
                    <option value="">Semua Jenis</option>
                    <option value="masuk" {{ $jenis === 'masuk' ? 'selected' : '' }}>Kas Masuk (Debit)</option>
                    <option value="keluar" {{ $jenis === 'keluar' ? 'selected' : '' }}>Kas Keluar (Kredit)</option>
                </select>
            </div>
            <div class="col-6 col-sm-3 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-ft-secondary btn-sm flex-grow-1 flex-lg-grow-0">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if(request()->hasAny(['bulan', 'jenis']))
                    <a href="{{ route('kas.index') }}" class="btn btn-ft-secondary btn-sm" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
            <div class="col-12 col-lg-4 text-lg-end">
                <a href="{{ route('laporan.index') }}" class="btn btn-ft-secondary btn-sm">
                    <i class="bi bi-file-earmark-pdf text-danger me-1"></i> Cetak Buku Besar PDF / Excel
                </a>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Tanggal &amp; Kode</th>
                    <th>Kategori</th>
                    <th>Uraian Transaksi</th>
                    <th>Nota</th>
                    <th class="text-end">Debit (Masuk)</th>
                    <th class="text-end">Kredit (Keluar)</th>
                    @if(auth()->user()->isBendahara())
                        <th class="text-end">Audit</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $row)
                <tr class="{{ $row->is_void ? 'row-void' : '' }}">
                    <td class="text-nowrap">
                        <div class="fw-semibold nominal {{ $row->is_void ? 'text-decoration-line-through text-ft-muted' : '' }}" style="font-size:0.84rem;">
                            {{ $row->tanggal_transaksi->format('d/m/Y') }}
                        </div>
                        <div class="text-ft-muted font-monospace" style="font-size:0.74rem;">{{ $row->kode_transaksi }}</div>
                        @if($row->is_void)
                            <span class="badge-ft badge-ft-neutral mt-1">VOID</span>
                        @elseif($row->reversal_of_id)
                            <span class="badge-ft badge-ft-info mt-1">KOREKSI</span>
                        @endif
                    </td>
                    <td>
                        <span class="badge-ft {{ $row->jenis === 'masuk' ? 'badge-ft-success' : 'badge-ft-danger' }}">
                            {{ $row->kategoriKas->kode_kategori }}
                        </span>
                        <div class="text-ft-secondary mt-1" style="font-size:0.76rem;">{{ $row->kategoriKas->nama_kategori }}</div>
                    </td>
                    <td>
                        <div class="{{ $row->is_void ? 'text-decoration-line-through text-ft-muted' : 'fw-medium' }}">
                            {{ $row->uraian }}
                        </div>
                        <div class="text-ft-muted mt-1" style="font-size:0.74rem;">
                            Pencatat: {{ $row->pencatat->name ?? '-' }}
                            @if($row->pembayaran_spp_id)
                                &middot; <span class="badge-ft badge-ft-success py-0 px-2" style="font-size:0.68rem;">Sinkron SPP</span>
                            @endif
                        </div>
                        @if($row->is_void)
                            <div class="mt-1" style="font-size:0.75rem;color:#B91C1C;">
                                <i class="bi bi-info-circle me-1"></i>Alasan Void: {{ $row->void_reason }}
                                ({{ $row->pembatal->name ?? '-' }}, {{ $row->voided_at?->format('d/m/Y H:i') }})
                            </div>
                        @endif
                    </td>
                    <td class="text-nowrap">
                        @if($row->bukti_nota_path)
                            <a href="{{ asset('storage/' . $row->bukti_nota_path) }}" target="_blank" class="btn btn-ft-secondary btn-sm py-1 px-2" title="Lihat Bukti Nota">
                                <i class="bi bi-paperclip"></i> Lihat
                            </a>
                        @else
                            <span class="text-ft-muted">&mdash;</span>
                        @endif
                    </td>
                    <td class="text-end fw-semibold nominal {{ $row->is_void ? 'text-decoration-line-through text-ft-muted' : '' }}" style="color:{{ !$row->is_void && $row->jenis === 'masuk' ? '#047857' : '' }};">
                        {{ $row->jenis === 'masuk' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '—' }}
                    </td>
                    <td class="text-end fw-semibold nominal {{ $row->is_void ? 'text-decoration-line-through text-ft-muted' : '' }}" style="color:{{ !$row->is_void && $row->jenis === 'keluar' ? '#B91C1C' : '' }};">
                        {{ $row->jenis === 'keluar' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '—' }}
                    </td>
                    @if(auth()->user()->isBendahara())
                        <td class="text-end text-nowrap">
                            @if($row->is_void)
                                <span class="text-ft-muted" style="font-size:0.76rem;">Dibatalkan</span>
                            @elseif($row->pembayaran_spp_id)
                                <span class="text-ft-muted" style="font-size:0.76rem;" title="Void dilakukan melalui menu Pembayaran SPP">Via SPP</span>
                            @else
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalVoidKas{{ $row->id }}">
                                    <i class="bi bi-arrow-counterclockwise me-1"></i>Void
                                </button>
                            @endif
                        </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->isBendahara() ? 7 : 6 }}" class="text-center py-5 text-ft-secondary">
                        <i class="bi bi-journal-text fs-3 d-block mb-2 text-ft-muted"></i>
                        <div class="fw-medium text-dark mb-1">Belum ada transaksi kas pada periode ini</div>
                        <div style="font-size:0.8rem;">Catat kas masuk/keluar melalui tombol di pojok kanan atas atau lunaskan tagihan SPP.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color:#F1F5F9 !important;">
        <div class="text-ft-secondary" style="font-size:0.76rem;">
            <i class="bi bi-shield-lock text-success me-1"></i>Mekanisme <strong>No Hard Delete</strong> aktif: koreksi wajib melalui Void/Reversal dan terekam di <code>audit_logs</code>.
        </div>
        <div>{{ $transaksi->links() }}</div>
    </div>
</div>

{{-- =====================================================================
     SELURUH MODAL KAS (DI LUAR TABEL — VALID HTML5)
     ===================================================================== --}}
@if(auth()->user()->isBendahara())
    @foreach($transaksi as $row)
        @if(!$row->is_void && !$row->pembayaran_spp_id)
        <div class="modal fade" id="modalVoidKas{{ $row->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('kas.void', $row) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title fw-semibold text-danger"><i class="bi bi-shield-exclamation me-1"></i> Void / Jurnal Koreksi Kas</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="p-3 rounded-3 mb-3" style="background:#F8FAFC;border:1px solid #E2E8F0;">
                            <div class="ft-receipt-row py-1">
                                <span class="ft-receipt-label">Kode</span>
                                <span class="ft-receipt-value font-monospace">{{ $row->kode_transaksi }}</span>
                            </div>
                            <div class="ft-receipt-row py-1">
                                <span class="ft-receipt-label">Uraian</span>
                                <span class="ft-receipt-value">{{ $row->uraian }}</span>
                            </div>
                            <div class="ft-receipt-row py-1">
                                <span class="ft-receipt-label">Nominal Lama</span>
                                <span class="ft-receipt-value fw-bold nominal">Rp {{ number_format($row->nominal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Alasan Void / Koreksi <span class="text-danger">*</span></label>
                            <textarea name="void_reason" class="form-control" rows="2" placeholder="Contoh: Salah ketik nominal nota belanja dapur" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label">Nominal Koreksi Pengganti <span class="text-ft-muted">(opsional)</span></label>
                            <input type="number" name="nominal_koreksi" class="form-control nominal" min="100" placeholder="Kosongkan jika hanya membatalkan total (Void murni)">
                            <div class="text-ft-muted mt-1" style="font-size:0.74rem;">Jika diisi, sistem mem-VOID transaksi lama dan membuat jurnal pengganti yang tertaut di audit trail.</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold">Proses Void / Koreksi</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    @endforeach

    {{-- Modal Catat Kas Masuk --}}
    <div class="modal fade" id="modalKasMasuk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('kas.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="jenis" value="masuk">
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold" style="color:#047857;">Catat Kas Masuk (Non-SPP)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($kategoriMasuk->isEmpty())
                        <div class="alert alert-warning mb-0">
                            Belum ada kategori Kas Masuk non-SPP. Tambahkan dulu di menu <a href="{{ route('kategori-kas.index') }}" class="fw-semibold">Kategori Kas</a>.
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label">Kategori Penerimaan</label>
                            <select name="kategori_kas_id" class="form-select" required>
                                @foreach($kategoriMasuk as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} — {{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal_transaksi" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Nominal (Rp)</label>
                                <input type="number" name="nominal" class="form-control nominal" min="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Uraian</label>
                            <textarea name="uraian" class="form-control" rows="2" placeholder="Contoh: Infaq bulanan donatur pondok" required></textarea>
                        </div>
                        <div class="mb-1">
                            <label class="form-label">Bukti Terima / Nota <span class="text-ft-muted">(opsional)</span></label>
                            <input type="file" name="bukti_nota" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-ft-primary btn-sm" {{ $kategoriMasuk->isEmpty() ? 'disabled' : '' }}>Simpan Kas Masuk</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Catat Kas Keluar --}}
    <div class="modal fade" id="modalKasKeluar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('kas.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="jenis" value="keluar">
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold text-danger">Catat Kas Keluar Operasional</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($kategoriKeluar->isEmpty())
                        <div class="alert alert-warning mb-0">
                            Belum ada kategori Kas Keluar. Tambahkan dulu di menu <a href="{{ route('kategori-kas.index') }}" class="fw-semibold">Kategori Kas</a>.
                        </div>
                    @else
                        <div class="alert alert-danger py-2 mb-3" style="font-size:0.8rem;">
                            <i class="bi bi-exclamation-circle me-1"></i><strong>Wajib Vouching:</strong> Setiap pengeluaran kas wajib melampirkan foto/PDF nota fisik.
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Kategori Pengeluaran</label>
                            <select name="kategori_kas_id" class="form-select" required>
                                @foreach($kategoriKeluar as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} — {{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label">Tanggal</label>
                                <input type="date" name="tanggal_transaksi" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label">Nominal (Rp)</label>
                                <input type="number" name="nominal" class="form-control nominal" min="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Uraian Pengeluaran</label>
                            <textarea name="uraian" class="form-control" rows="2" placeholder="Contoh: Belanja beras & lauk dapur pondok" required></textarea>
                        </div>
                        <div class="mb-1">
                            <label class="form-label">Foto / PDF Nota Fisik <span class="text-danger">*</span></label>
                            <input type="file" name="bukti_nota" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-outline-danger btn-sm fw-semibold" {{ $kategoriKeluar->isEmpty() ? 'disabled' : '' }}>Simpan Kas Keluar</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection