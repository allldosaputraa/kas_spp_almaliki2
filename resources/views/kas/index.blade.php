@extends('layouts.app')

@section('title', 'Kas Operasional')
@section('page_title', 'Buku Kas Umum & Operasional Pondok')

@section('content')
{{-- Ringkasan Saldo --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-success">
            <div class="text-muted small">Total Kas Masuk (Filter Aktif)</div>
            <h5 class="fw-bold text-success mb-0 mt-1">Rp {{ number_format($totalMasukPeriode, 0, ',', '.') }}</h5>
            <small class="text-muted">Termasuk sinkronisasi otomatis SPP</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-danger">
            <div class="text-muted small">Total Kas Keluar (Filter Aktif)</div>
            <h5 class="fw-bold text-danger mb-0 mt-1">Rp {{ number_format($totalKeluarPeriode, 0, ',', '.') }}</h5>
            <small class="text-muted">Seluruhnya wajib bukti nota fisik</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-primary">
            <div class="text-muted small">Saldo Akhir Kas Pondok (Akumulatif)</div>
            <h5 class="fw-bold text-primary mb-0 mt-1">Rp {{ number_format($saldoKeseluruhan, 0, ',', '.') }}</h5>
            <small class="text-muted">Selisih periode: Rp {{ number_format($saldoPeriode, 0, ',', '.') }}</small>
        </div>
    </div>
</div>

<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <form method="GET" action="{{ route('kas.index') }}" class="d-flex flex-wrap gap-2">
            <select name="bulan" class="form-select form-select-sm" style="width:140px;">
                <option value="">Semua Bulan</option>
                @foreach($daftarBulan as $num => $nama)
                    <option value="{{ $num }}" {{ (string)$bulan === (string)$num ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
            <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm" style="width:90px;">
            <select name="jenis" class="form-select form-select-sm" style="width:140px;">
                <option value="">Semua Jenis</option>
                <option value="masuk" {{ $jenis === 'masuk' ? 'selected' : '' }}>Kas Masuk</option>
                <option value="keluar" {{ $jenis === 'keluar' ? 'selected' : '' }}>Kas Keluar</option>
            </select>
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        </form>

        @if(auth()->user()->isBendahara())
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalKasMasuk">
                    <i class="bi bi-plus-circle me-1"></i> Catat Kas Masuk
                </button>
                <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalKasKeluar">
                    <i class="bi bi-dash-circle me-1"></i> Catat Kas Keluar
                </button>
            </div>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Tanggal & Kode</th>
                    <th>Kategori</th>
                    <th>Uraian Transaksi</th>
                    <th>Bukti / Nota</th>
                    <th class="text-end">Kas Masuk</th>
                    <th class="text-end">Kas Keluar</th>
                    @if(auth()->user()->isBendahara())
                        <th class="text-end">Audit</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($transaksi as $row)
                <tr class="{{ $row->is_void ? 'table-secondary' : '' }}">
                    <td class="text-nowrap">
                        <div class="fw-semibold small {{ $row->is_void ? 'text-decoration-line-through text-muted' : '' }}">
                            {{ $row->tanggal_transaksi->format('d/m/Y') }}
                        </div>
                        <small class="text-muted font-monospace">{{ $row->kode_transaksi }}</small>
                        @if($row->is_void)
                            <div><span class="badge text-bg-dark">VOID</span></div>
                        @elseif($row->reversal_of_id)
                            <div><span class="badge text-bg-info">KOREKSI</span></div>
                        @endif
                    </td>
                    <td>
                        <span class="badge {{ $row->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">
                            {{ $row->kategoriKas->kode_kategori }}
                        </span>
                        <div class="small">{{ $row->kategoriKas->nama_kategori }}</div>
                    </td>
                    <td>
                        <div class="{{ $row->is_void ? 'text-decoration-line-through text-muted' : '' }}">{{ $row->uraian }}</div>
                        <small class="text-muted">
                            Dicatat: {{ $row->pencatat->name }}
                            @if($row->pembayaran_spp_id)
                                • <span class="text-success fw-semibold">Sinkron Otomatis SPP</span>
                            @endif
                        </small>
                        @if($row->is_void)
                            <div class="small text-danger mt-1">
                                <i class="bi bi-info-circle"></i> Alasan Void: {{ $row->void_reason }}
                                ({{ $row->pembatal->name ?? '-' }}, {{ $row->voided_at?->format('d/m/Y H:i') }})
                            </div>
                        @endif
                    </td>
                    <td>
                        @if($row->bukti_nota_path)
                            <a href="{{ asset('storage/' . $row->bukti_nota_path) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-paperclip"></i> Lihat
                            </a>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td class="text-end fw-semibold text-success text-nowrap {{ $row->is_void ? 'text-decoration-line-through text-muted' : '' }}">
                        {{ $row->jenis === 'masuk' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '-' }}
                    </td>
                    <td class="text-end fw-semibold text-danger text-nowrap {{ $row->is_void ? 'text-decoration-line-through text-muted' : '' }}">
                        {{ $row->jenis === 'keluar' ? 'Rp ' . number_format($row->nominal, 0, ',', '.') : '-' }}
                    </td>
                    @if(auth()->user()->isBendahara())
                        <td class="text-end text-nowrap">
                            @if($row->is_void)
                                <span class="text-muted small">Dibatalkan</span>
                            @elseif($row->pembayaran_spp_id)
                                <span class="text-muted small" title="Lakukan Void dari menu Pembayaran SPP">Via SPP</span>
                            @else
                                <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalVoidKas{{ $row->id }}">
                                    <i class="bi bi-arrow-counterclockwise"></i> Void/Koreksi
                                </button>
                            @endif
                        </td>
                    @endif
                </tr>
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->isBendahara() ? 7 : 6 }}" class="text-center text-muted py-4">
                        Belum ada transaksi kas pada periode ini.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted"><i class="bi bi-shield-lock"></i> Mekanisme <strong>No Hard Delete</strong> aktif: koreksi wajib melalui Void/Reversal dan terekam di <code>audit_logs</code>.</small>
        <div>{{ $transaksi->links() }}</div>
    </div>
</div>

{{-- Seluruh Modal Kas (Diletakkan di LUAR tabel agar 100% valid HTML5) --}}
@if(auth()->user()->isBendahara())
    @foreach($transaksi as $row)
        @if(!$row->is_void && !$row->pembayaran_spp_id)
        <div class="modal fade" id="modalVoidKas{{ $row->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form action="{{ route('kas.void', $row) }}" method="POST" class="modal-content">
                    @csrf
                    <div class="modal-header bg-danger text-white">
                        <h6 class="modal-title fw-bold"><i class="bi bi-shield-exclamation me-1"></i> Void / Jurnal Koreksi Kas</h6>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-light border small">
                            <strong>Kode:</strong> {{ $row->kode_transaksi }}<br>
                            <strong>Uraian:</strong> {{ $row->uraian }}<br>
                            <strong>Nominal Lama:</strong> Rp {{ number_format($row->nominal, 0, ',', '.') }}
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Alasan Void / Koreksi <span class="text-danger">*</span></label>
                            <textarea name="void_reason" class="form-control" rows="2" placeholder="Contoh: Salah ketik nominal nota belanja dapur" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Nominal Koreksi Pengganti (Opsional)</label>
                            <input type="number" name="nominal_koreksi" class="form-control" min="100" placeholder="Kosongkan jika hanya membatalkan total (Void murni)">
                            <small class="text-muted">Jika diisi, sistem otomatis mem-VOID transaksi lama dan membuat jurnal pengganti yang tertaut di riwayat audit.</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm">Proses Void / Koreksi</button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    @endforeach

    {{-- Modal Catat Kas Masuk Manual --}}
    <div class="modal fade" id="modalKasMasuk" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('kas.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="jenis" value="masuk">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-success">Catat Kas Masuk (Non-SPP)</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($kategoriMasuk->isEmpty())
                        <div class="alert alert-warning small mb-0">
                            Belum ada kategori Kas Masuk non-SPP. Tambahkan dulu di menu <a href="{{ route('kategori-kas.index') }}" class="fw-bold">Kategori Kas</a>.
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kategori Penerimaan</label>
                            <select name="kategori_kas_id" class="form-select" required>
                                @foreach($kategoriMasuk as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} — {{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="tanggal_transaksi" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nominal (Rp)</label>
                                <input type="number" name="nominal" class="form-control" min="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Uraian</label>
                            <textarea name="uraian" class="form-control" rows="2" placeholder="Contoh: Infaq bulanan donatur pondok" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Bukti Terima / Nota (Opsional)</label>
                            <input type="file" name="bukti_nota" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm" {{ $kategoriMasuk->isEmpty() ? 'disabled' : '' }}>Simpan Kas Masuk</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Catat Kas Keluar (WAJIB Nota Fisik) --}}
    <div class="modal fade" id="modalKasKeluar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form action="{{ route('kas.store') }}" method="POST" enctype="multipart/form-data" class="modal-content">
                @csrf
                <input type="hidden" name="jenis" value="keluar">
                <div class="modal-header">
                    <h6 class="modal-title fw-bold text-danger">Catat Kas Keluar Operasional</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @if($kategoriKeluar->isEmpty())
                        <div class="alert alert-warning small mb-0">
                            Belum ada kategori Kas Keluar. Tambahkan dulu di menu <a href="{{ route('kategori-kas.index') }}" class="fw-bold">Kategori Kas</a>.
                        </div>
                    @else
                        <div class="alert alert-danger py-2 small">
                            <i class="bi bi-exclamation-circle"></i> <strong>Wajib Vouching:</strong> Setiap pengeluaran kas wajib melampirkan foto/PDF nota fisik.
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Kategori Pengeluaran</label>
                            <select name="kategori_kas_id" class="form-select" required>
                                @foreach($kategoriKeluar as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->kode_kategori }} — {{ $kat->nama_kategori }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Tanggal</label>
                                <input type="date" name="tanggal_transaksi" class="form-control" value="{{ date('Y-m-d') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-semibold">Nominal (Rp)</label>
                                <input type="number" name="nominal" class="form-control" min="100" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Uraian Pengeluaran</label>
                            <textarea name="uraian" class="form-control" rows="2" placeholder="Contoh: Belanja beras & lauk dapur pondok" required></textarea>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Foto / PDF Nota Fisik <span class="text-danger">*</span></label>
                            <input type="file" name="bukti_nota" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger btn-sm" {{ $kategoriKeluar->isEmpty() ? 'disabled' : '' }}>Simpan Kas Keluar</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection