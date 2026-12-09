@extends('layouts.app')

@section('title', 'Data Santri')
@section('page_title', 'Master Data Santri')

@section('content')
<div class="card p-3 p-md-4">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <form method="GET" action="{{ route('santri.index') }}" class="d-flex flex-wrap gap-2">
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari NIS, nama, kamar..." style="width:220px;">
            <select name="status_santri" class="form-select form-select-sm" style="width:140px;">
                <option value="">Semua Status</option>
                <option value="aktif" {{ request('status_santri') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                <option value="boyong" {{ request('status_santri') === 'boyong' ? 'selected' : '' }}>Boyong</option>
                <option value="lulus" {{ request('status_santri') === 'lulus' ? 'selected' : '' }}>Lulus</option>
            </select>
            <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-search"></i> Filter</button>
        </form>

        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahSantri">
            <i class="bi bi-person-plus me-1"></i> Tambah Santri
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>NIS</th>
                    <th>Nama Santri</th>
                    <th>Kamar</th>
                    <th>Golongan & Tarif</th>
                    <th>Wali & No. WA</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($santri as $s)
                <tr>
                    <td class="fw-semibold">{{ $s->nis }}</td>
                    <td>{{ $s->nama_santri }}</td>
                    <td>{{ $s->kamar_asrama }}</td>
                    <td>
                        <div class="small fw-semibold">{{ $s->tahunAjaran->nama_golongan ?? '-' }}</div>
                        <small class="text-success">Rp {{ number_format($s->tahunAjaran->nominal_spp ?? 0, 0, ',', '.') }}</small>
                    </td>
                    <td>
                        <div class="small">{{ $s->nama_wali }}</div>
                        <small class="text-muted"><i class="bi bi-whatsapp text-success"></i> {{ $s->no_wa_wali }}</small>
                    </td>
                    <td>
                        @php $badge = match($s->status_santri) { 'aktif' => 'success', 'lulus' => 'primary', default => 'secondary' }; @endphp
                        <span class="badge text-bg-{{ $badge }} text-capitalize">{{ $s->status_santri }}</span>
                    </td>
                    <td class="text-end">
                        <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditSantri{{ $s->id }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('santri.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data santri ini?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>

                {{-- Modal Edit Santri --}}
                <div class="modal fade" id="modalEditSantri{{ $s->id }}" tabindex="-1">
                    <div class="modal-dialog modal-lg">
                        <form action="{{ route('santri.update', $s) }}" method="POST" class="modal-content">
                            @csrf @method('PUT')
                            <div class="modal-header">
                                <h6 class="modal-title fw-bold">Edit Data Santri</h6>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body row g-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">NIS</label>
                                    <input type="text" name="nis" class="form-control" value="{{ $s->nis }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Lengkap Santri</label>
                                    <input type="text" name="nama_santri" class="form-control" value="{{ $s->nama_santri }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Kamar Asrama</label>
                                    <input type="text" name="kamar_asrama" class="form-control" value="{{ $s->kamar_asrama }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Golongan Tarif SPP</label>
                                    <select name="tahun_ajaran_id" class="form-select" required>
                                        @foreach($tahunAjaranList as $ta)
                                            <option value="{{ $ta->id }}" {{ $s->tahun_ajaran_id == $ta->id ? 'selected' : '' }}>
                                                {{ $ta->tahun }} — {{ $ta->nama_golongan }} (Rp {{ number_format($ta->nominal_spp, 0, ',', '.') }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Nama Wali Santri</label>
                                    <input type="text" name="nama_wali" class="form-control" value="{{ $s->nama_wali }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">No. WhatsApp Wali</label>
                                    <input type="text" name="no_wa_wali" class="form-control" value="{{ $s->no_wa_wali }}" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Status Santri</label>
                                    <select name="status_santri" class="form-select" required>
                                        <option value="aktif" {{ $s->status_santri === 'aktif' ? 'selected' : '' }}>Aktif</option>
                                        <option value="boyong" {{ $s->status_santri === 'boyong' ? 'selected' : '' }}>Boyong</option>
                                        <option value="lulus" {{ $s->status_santri === 'lulus' ? 'selected' : '' }}>Lulus</option>
                                    </select>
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
                <tr><td colspan="7" class="text-center text-muted py-4">Data santri tidak ditemukan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $santri->links() }}</div>
</div>

{{-- Modal Tambah Santri --}}
<div class="modal fade" id="modalTambahSantri" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('santri.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Tambah Santri Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">NIS</label>
                    <input type="text" name="nis" class="form-control" placeholder="Contoh: 2026006" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Lengkap Santri</label>
                    <input type="text" name="nama_santri" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Kamar Asrama</label>
                    <input type="text" name="kamar_asrama" class="form-control" placeholder="Contoh: Al-Maliki A1" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Golongan Tarif SPP</label>
                    <select name="tahun_ajaran_id" class="form-select" required>
                        @foreach($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}">{{ $ta->tahun }} — {{ $ta->nama_golongan }} (Rp {{ number_format($ta->nominal_spp, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Nama Wali Santri</label>
                    <input type="text" name="nama_wali" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">No. WhatsApp Wali (08... / 628...)</label>
                    <input type="text" name="no_wa_wali" class="form-control" placeholder="081234567890" required>
                </div>
                <input type="hidden" name="status_santri" value="aktif">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm">Simpan Santri</button>
            </div>
        </form>
    </div>
</div>
@endsection