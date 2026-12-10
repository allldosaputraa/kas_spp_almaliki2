@extends('layouts.app')

@section('title', 'Tahun Ajaran & Tarif SPP')
@section('page_title', 'Tahun Ajaran & Golongan Tarif SPP')
@section('page_subtitle', 'Pengaturan periode akademik aktif dan nominal iuran SPP bulanan per golongan')

@section('topbar_actions')
    <button type="button" class="btn btn-ft-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahTA">
        <i class="bi bi-plus-lg"></i>
        <span class="d-none d-sm-inline">Tambah Golongan</span>
    </button>
@endsection

@section('content')
<div class="ft-card">
    <div class="ft-card-header">
        <div>
            <h2 class="ft-section-title">Daftar Golongan Tarif SPP</h2>
            <div class="text-ft-secondary" style="font-size:0.78rem;">Setiap santri aktif akan ditagih sesuai golongan tarif yang tertaut</div>
        </div>
        <span class="badge-ft badge-ft-neutral">{{ $tahunAjaran->count() }} Golongan</span>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th style="width:56px;">No</th>
                    <th>Tahun Ajaran</th>
                    <th>Nama Golongan</th>
                    <th class="text-end">Nominal SPP / Bulan</th>
                    <th class="text-end">Jumlah Santri</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tahunAjaran as $item)
                <tr>
                    <td class="text-ft-muted nominal">{{ $loop->iteration }}</td>
                    <td class="fw-semibold nominal">{{ $item->tahun }}</td>
                    <td class="fw-medium">{{ $item->nama_golongan }}</td>
                    <td class="text-end fw-semibold nominal" style="color:#047857;">
                        Rp {{ number_format($item->nominal_spp, 0, ',', '.') }}
                    </td>
                    <td class="text-end text-ft-secondary nominal">{{ $item->santri_count }} santri</td>
                    <td>
                        <span class="badge-ft {{ $item->is_aktif ? 'badge-ft-success' : 'badge-ft-neutral' }}">
                            {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditTA{{ $item->id }}" title="Edit Golongan">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('tahun-ajaran.destroy', $item) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus golongan tarif {{ $item->nama_golongan }} ({{ $item->tahun }})?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Golongan">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-ft-secondary">
                        <i class="bi bi-calendar3 fs-3 d-block mb-2 text-ft-muted"></i>
                        <div class="fw-medium text-dark mb-1">Belum ada data tahun ajaran &amp; golongan tarif</div>
                        <div style="font-size:0.8rem;">Klik tombol <strong>Tambah Golongan</strong> di pojok kanan atas untuk menambahkan tarif SPP.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Edit (Di luar tabel — Valid HTML5) --}}
@foreach($tahunAjaran as $item)
<div class="modal fade" id="modalEditTA{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tahun-ajaran.update', $item) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Edit Tahun Ajaran &amp; Tarif</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Tahun Ajaran</label>
                    <input type="text" name="tahun" class="form-control" value="{{ $item->tahun }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Golongan</label>
                    <input type="text" name="nama_golongan" class="form-control" value="{{ $item->nama_golongan }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nominal SPP / Bulan (Rp)</label>
                    <input type="number" name="nominal_spp" class="form-control nominal" value="{{ $item->nominal_spp }}" min="0" required>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_aktif" value="1" id="aktifEdit{{ $item->id }}" {{ $item->is_aktif ? 'checked' : '' }}>
                    <label class="form-check-label small" for="aktifEdit{{ $item->id }}">Status Aktif</label>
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
<div class="modal fade" id="modalTambahTA" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tahun-ajaran.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Tambah Golongan Tarif SPP</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Tahun Ajaran</label>
                    <input type="text" name="tahun" class="form-control" placeholder="Contoh: 2026/2027" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nama Golongan</label>
                    <input type="text" name="nama_golongan" class="form-control" placeholder="Contoh: Reguler / Keringanan / Ndalem" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Nominal SPP / Bulan (Rp)</label>
                    <input type="number" name="nominal_spp" class="form-control nominal" placeholder="450000" min="0" required>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_aktif" value="1" id="aktifBaru" checked>
                    <label class="form-check-label small" for="aktifBaru">Status Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ft-primary btn-sm">Simpan Golongan</button>
            </div>
        </form>
    </div>
</div>
@endsection