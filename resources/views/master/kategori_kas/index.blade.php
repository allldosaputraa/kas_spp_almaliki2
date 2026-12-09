@extends('layouts.app')

@section('title', 'Kategori Kas')
@section('page_title', 'Master Pos Kategori Kas')

@section('content')
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-bold mb-0">Daftar Pos Penerimaan & Pengeluaran Kas</h6>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKat">
            <i class="bi bi-plus-lg me-1"></i> Tambah Kategori
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode</th>
                    <th>Nama Kategori</th>
                    <th>Jenis</th>
                    <th>Keterangan</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($kategoriKas as $kat)
                <tr>
                    <td class="fw-bold">{{ $kat->kode_kategori }}</td>
                    <td>{{ $kat->nama_kategori }}</td>
                    <td>
                        <span class="badge {{ $kat->jenis === 'masuk' ? 'text-bg-success' : 'text-bg-danger' }}">
                            Kas {{ ucfirst($kat->jenis) }}
                        </span>
                    </td>
                    <td class="text-muted small">{{ $kat->keterangan ?? '-' }}</td>
                    <td class="text-end">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditKat{{ $kat->id }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('kategori-kas.destroy', $kat) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kategori kas ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                {{-- Modal Edit --}}
                <div class="modal fade" id="modalEditKat{{ $kat->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('kategori-kas.update', $kat) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header">
                                <h6 class="modal-title fw-bold">Edit Kategori Kas</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Kode Kategori</label>
                                    <input type="text" name="kode_kategori" class="form-control" value="{{ $kat->kode_kategori }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Kategori</label>
                                    <input type="text" name="nama_kategori" class="form-control" value="{{ $kat->nama_kategori }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Jenis Kas</label>
                                    <select name="jenis" class="form-select" required>
                                        <option value="masuk" {{ $kat->jenis === 'masuk' ? 'selected' : '' }}>Kas Masuk</option>
                                        <option value="keluar" {{ $kat->jenis === 'keluar' ? 'selected' : '' }}>Kas Keluar</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Keterangan</label>
                                    <textarea name="keterangan" class="form-control" rows="2">{{ $kat->keterangan }}</textarea>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                            </div>
                        </form>
                    </div>
                </div>
                @empty
                <tr><td colspan="5" class="text-center text-muted py-4">Belum ada kategori kas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah --}}
<div class="modal fade" id="modalTambahKat" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('kategori-kas.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Kategori Kas</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Kode Kategori</label>
                    <input type="text" name="kode_kategori" class="form-control" placeholder="Contoh: KK-05" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Kategori</label>
                    <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Pengadaan Alat Kebersihan" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Jenis Kas</label>
                    <select name="jenis" class="form-select" required>
                        <option value="masuk">Kas Masuk</option>
                        <option value="keluar">Kas Keluar</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keterangan</label>
                    <textarea name="keterangan" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection