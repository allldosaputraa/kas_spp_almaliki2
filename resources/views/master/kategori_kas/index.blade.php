@extends('layouts.app')

@section('title', 'Kategori Kas')
@section('page_title', 'Master Pos Kategori Kas')
@section('page_subtitle', 'Daftar pos penerimaan dan pengeluaran kas operasional PP Al-Maliki 2')

@section('topbar_actions')
    <button type="button" class="btn btn-ft-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
        <i class="bi bi-plus-lg"></i>
        <span class="d-none d-sm-inline">Tambah Kategori</span>
    </button>
@endsection

@section('content')
<div class="ft-card">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">Pos Penerimaan &amp; Pengeluaran Kas</h2>
            <div class="text-ft-secondary" style="font-size:0.78rem;">Kode <code>KM-01</code> dikunci sistem untuk sinkronisasi otomatis dari pelunasan SPP</div>
        </div>
        <span class="badge-ft badge-ft-neutral">{{ $kategoriKas->count() }} Kategori</span>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kategori</th>
                    <th>Jenis</th>
                    <th class="text-end">Transaksi</th>
                    <th>Keterangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kategoriKas as $kat)
                <tr>
                    <td class="font-monospace fw-semibold">
                        {{ $kat->kode_kategori }}
                        @if($kat->kode_kategori === 'KM-01')
                            <span class="badge-ft badge-ft-neutral ms-1" style="font-size:0.66rem;">Wajib</span>
                        @endif
                    </td>
                    <td class="fw-medium">{{ $kat->nama_kategori }}</td>
                    <td>
                        <span class="badge-ft {{ $kat->jenis === 'masuk' ? 'badge-ft-success' : 'badge-ft-danger' }}">
                            Kas {{ ucfirst($kat->jenis) }}
                        </span>
                    </td>
                    <td class="text-end text-ft-secondary nominal">{{ $kat->kas_operasional_count ?? 0 }}</td>
                    <td class="text-ft-secondary" style="font-size:0.82rem;">{{ $kat->keterangan ?: '—' }}</td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditKat{{ $kat->id }}" title="Edit Kategori">
                            <i class="bi bi-pencil"></i>
                        </button>
                        @if($kat->kode_kategori !== 'KM-01')
                            <form action="{{ route('kategori-kas.destroy', $kat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori {{ $kat->kode_kategori }} — {{ $kat->nama_kategori }}?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Kategori">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        @else
                            <button type="button" class="btn btn-ft-secondary btn-sm" disabled title="Kategori wajib sistem tidak dapat dihapus">
                                <i class="bi bi-lock"></i>
                            </button>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5 text-ft-secondary">
                        <i class="bi bi-tags fs-3 d-block mb-2 text-ft-muted"></i>
                        Belum ada kategori kas.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Edit (Di luar tabel — Valid HTML5) --}}
@foreach($kategoriKas as $kat)
<div class="modal fade" id="modalEditKat{{ $kat->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('kategori-kas.update', $kat) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Edit Kategori Kas — {{ $kat->kode_kategori }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Kode Kategori</label>
                    <input type="text" name="kode_kategori" class="form-control font-monospace" value="{{ $kat->kode_kategori }}" {{ $kat->kode_kategori === 'KM-01' ? 'readonly' : '' }} required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" value="{{ $kat->nama_kategori }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jenis Kas</label>
                    @if($kat->kode_kategori === 'KM-01')
                        <input type="hidden" name="jenis" value="masuk">
                        <select class="form-select" disabled>
                            <option selected>Kas Masuk</option>
                        </select>
                        <div class="text-ft-muted mt-1" style="font-size:0.74rem;">Dikunci sebagai Kas Masuk karena terhubung otomatis dengan pelunasan SPP.</div>
                    @else
                        <select name="jenis" class="form-select" required>
                            <option value="masuk" {{ $kat->jenis === 'masuk' ? 'selected' : '' }}>Kas Masuk</option>
                            <option value="keluar" {{ $kat->jenis === 'keluar' ? 'selected' : '' }}>Kas Keluar</option>
                        </select>
                    @endif
                </div>
                <div class="mb-1">
                    <label class="form-label">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2">{{ $kat->keterangan }}</textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ft-primary btn-sm">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endforeach

{{-- Modal Tambah --}}
<div class="modal fade" id="modalTambahKat" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('kategori-kas.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Tambah Kategori Kas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Kode Kategori</label>
                    <input type="text" name="kode_kategori" class="form-control font-monospace" placeholder="Contoh: KK-01 atau KM-02" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Belanja Dapur & Konsumsi" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Jenis Kas</label>
                    <select name="jenis" class="form-select" required>
                        <option value="masuk">Kas Masuk</option>
                        <option value="keluar">Kas Keluar</option>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label">Keterangan <span class="text-ft-muted">(opsional)</span></label>
                    <textarea name="keterangan" class="form-control" rows="2" placeholder="Penjelasan singkat pos anggaran"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ft-primary btn-sm">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>
@endsection