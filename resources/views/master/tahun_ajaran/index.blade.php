@extends('layouts.app')

@section('title', 'Tahun Ajaran & Tarif SPP')
@section('page_title', 'Master Tahun Ajaran & Golongan Tarif SPP')

@section('content')
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h6 class="fw-bold mb-0">Daftar Golongan Tarif SPP</h6>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahTA">
            <i class="bi bi-plus-lg me-1"></i> Tambah Golongan
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>No</th>
                    <th>Tahun Ajaran</th>
                    <th>Nama Golongan</th>
                    <th>Nominal SPP / Bulan</th>
                    <th>Jumlah Santri</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tahunAjaran as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td class="fw-semibold">{{ $item->tahun }}</td>
                    <td>{{ $item->nama_golongan }}</td>
                    <td class="fw-semibold text-success">Rp {{ number_format($item->nominal_spp, 0, ',', '.') }}</td>
                    <td>{{ $item->santri_count }} santri</td>
                    <td>
                        <span class="badge {{ $item->is_aktif ? 'text-bg-success' : 'text-bg-secondary' }}">
                            {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditTA{{ $item->id }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('tahun-ajaran.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus golongan tarif ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                {{-- Modal Edit --}}
                <div class="modal fade" id="modalEditTA{{ $item->id }}" tabindex="-1">
                    <div class="modal-dialog">
                        <form action="{{ route('tahun-ajaran.update', $item) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header">
                                <h6 class="modal-title fw-bold">Edit Tahun Ajaran & Tarif</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Tahun Ajaran</label>
                                    <input type="text" name="tahun" class="form-control" value="{{ $item->tahun }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nama Golongan</label>
                                    <input type="text" name="nama_golongan" class="form-control" value="{{ $item->nama_golongan }}" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold">Nominal SPP (Rp)</label>
                                    <input type="number" name="nominal_spp" class="form-control" value="{{ $item->nominal_spp }}" min="0" required>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_aktif" value="1" id="aktifEdit{{ $item->id }}" {{ $item->is_aktif ? 'checked' : '' }}>
                                    <label class="form-check-label small" for="aktifEdit{{ $item->id }}">Status Aktif</label>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary btn-sm">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>
                @empty
                <tr><td colspan="7" class="text-center text-muted py-4">Belum ada data tahun ajaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah --}}
<div class="modal fade" id="modalTambahTA" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tahun-ajaran.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Golongan Tarif SPP</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tahun Ajaran</label>
                    <input type="text" name="tahun" class="form-control" placeholder="Contoh: 2026/2027" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nama Golongan</label>
                    <input type="text" name="nama_golongan" class="form-control" placeholder="Contoh: Reguler / Keringanan" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nominal SPP (Rp)</label>
                    <input type="number" name="nominal_spp" class="form-control" placeholder="450000" min="0" required>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_aktif" value="1" id="aktifBaru" checked>
                    <label class="form-check-label small" for="aktifBaru">Status Aktif</label>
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