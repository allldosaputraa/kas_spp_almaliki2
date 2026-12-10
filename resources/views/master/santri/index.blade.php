@extends('layouts.app')

@section('title', 'Data Santri')
@section('page_title', 'Master Data Santri')
@section('page_subtitle', 'Pengelolaan profil santri, kamar asrama, golongan tarif SPP, dan nomor WhatsApp wali')

@section('topbar_actions')
    <button type="button" class="btn btn-ft-primary btn-sm d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahSantri">
        <i class="bi bi-person-plus"></i>
        <span class="d-none d-sm-inline">Tambah Santri</span>
    </button>
@endsection

@section('content')
<div class="ft-card">
    {{-- Filter Bar Satu Baris --}}
    <div class="ft-filter-bar">
        <form method="GET" action="{{ route('santri.index') }}" class="row g-2 align-items-center">
            <div class="col-12 col-md-5 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-ft-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Cari NIS, nama santri, kamar, atau wali...">
                </div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <select name="status_santri" class="form-select form-select-sm" aria-label="Filter Status Santri">
                    <option value="">Semua Status</option>
                    <option value="aktif" {{ request('status_santri') === 'aktif' ? 'selected' : '' }}>Aktif</option>
                    <option value="boyong" {{ request('status_santri') === 'boyong' ? 'selected' : '' }}>Boyong</option>
                    <option value="lulus" {{ request('status_santri') === 'lulus' ? 'selected' : '' }}>Lulus</option>
                </select>
            </div>
            <div class="col-6 col-md-4 col-lg-3 d-flex gap-2">
                <button type="submit" class="btn btn-ft-secondary btn-sm flex-grow-1 flex-md-grow-0">
                    <i class="bi bi-funnel me-1"></i> Filter
                </button>
                @if(request()->hasAny(['search', 'status_santri']))
                    <a href="{{ route('santri.index') }}" class="btn btn-ft-secondary btn-sm" title="Reset Filter">
                        <i class="bi bi-x-lg"></i>
                    </a>
                @endif
            </div>
            <div class="col-12 col-lg-3 text-lg-end">
                <span class="badge-ft badge-ft-neutral">{{ $santri->total() }} Santri Terdaftar</span>
            </div>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table-ft">
            <thead>
                <tr>
                    <th>NIS &amp; Santri</th>
                    <th>Kamar Asrama</th>
                    <th>Golongan</th>
                    <th class="text-end">Tarif SPP</th>
                    <th>Wali &amp; No. WA</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($santri as $s)
                @php
                    $statusBadge = match($s->status_santri) {
                        'aktif' => ['badge-ft-success', 'Aktif'],
                        'lulus' => ['badge-ft-info', 'Lulus'],
                        default => ['badge-ft-neutral', 'Boyong'],
                    };
                @endphp
                <tr>
                    <td>
                        <div class="fw-semibold">{{ $s->nama_santri }}</div>
                        <div class="text-ft-muted font-monospace" style="font-size:0.75rem;">{{ $s->nis }}</div>
                    </td>
                    <td class="text-ft-secondary">{{ $s->kamar_asrama }}</td>
                    <td>
                        <span class="fw-medium">{{ $s->tahunAjaran->nama_golongan ?? '-' }}</span>
                        <div class="text-ft-muted nominal" style="font-size:0.74rem;">{{ $s->tahunAjaran->tahun ?? '' }}</div>
                    </td>
                    <td class="text-end fw-semibold nominal" style="color:#047857;">
                        Rp {{ number_format($s->tahunAjaran->nominal_spp ?? 0, 0, ',', '.') }}
                    </td>
                    <td>
                        <div class="fw-medium" style="font-size:0.84rem;">{{ $s->nama_wali }}</div>
                        <div class="text-ft-secondary font-monospace" style="font-size:0.75rem;">
                            <i class="bi bi-whatsapp text-success me-1"></i>{{ $s->no_wa_wali }}
                        </div>
                    </td>
                    <td>
                        <span class="badge-ft {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                    </td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#modalEditSantri{{ $s->id }}" title="Edit Data Santri">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form action="{{ route('santri.destroy', $s) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus data santri {{ $s->nama_santri }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Santri">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-5 text-ft-secondary">
                        <i class="bi bi-people fs-3 d-block mb-2 text-ft-muted"></i>
                        <div class="fw-medium text-dark mb-1">Belum ada data santri</div>
                        <div style="font-size:0.8rem;">Klik tombol <strong>Tambah Santri</strong> di pojok kanan atas untuk mulai menginput data santri pondok.</div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($santri->hasPages())
        <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color:#EDF2F7 !important;">
            <div class="text-ft-secondary" style="font-size:0.78rem;">
                Menampilkan {{ $santri->firstItem() }}–{{ $santri->lastItem() }} dari {{ $santri->total() }} santri
            </div>
            <div>{{ $santri->links() }}</div>
        </div>
    @endif
</div>

{{-- Modal Edit Santri (Di luar tabel — Valid HTML5) --}}
@foreach($santri as $s)
<div class="modal fade" id="modalEditSantri{{ $s->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('santri.update', $s) }}" method="POST" class="modal-content">
            @csrf @method('PUT')
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Edit Data Santri — {{ $s->nama_santri }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">NIS</label>
                    <input type="text" name="nis" class="form-control font-monospace" value="{{ $s->nis }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama Lengkap Santri</label>
                    <input type="text" name="nama_santri" class="form-control" value="{{ $s->nama_santri }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Kamar Asrama</label>
                    <input type="text" name="kamar_asrama" class="form-control" value="{{ $s->kamar_asrama }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Golongan Tarif SPP</label>
                    <select name="tahun_ajaran_id" class="form-select" required>
                        @foreach($tahunAjaranList as $ta)
                            <option value="{{ $ta->id }}" {{ $s->tahun_ajaran_id == $ta->id ? 'selected' : '' }}>
                                {{ $ta->tahun }} — {{ $ta->nama_golongan }} (Rp {{ number_format($ta->nominal_spp, 0, ',', '.') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nama Wali Santri</label>
                    <input type="text" name="nama_wali" class="form-control" value="{{ $s->nama_wali }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">No. WhatsApp Wali (08... / 628...)</label>
                    <input type="text" name="no_wa_wali" class="form-control font-monospace" value="{{ $s->no_wa_wali }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Status Santri</label>
                    <select name="status_santri" class="form-select" required>
                        <option value="aktif" {{ $s->status_santri === 'aktif' ? 'selected' : '' }}>Aktif</option>
                        <option value="boyong" {{ $s->status_santri === 'boyong' ? 'selected' : '' }}>Boyong</option>
                        <option value="lulus" {{ $s->status_santri === 'lulus' ? 'selected' : '' }}>Lulus</option>
                    </select>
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

{{-- Modal Tambah Santri --}}
<div class="modal fade" id="modalTambahSantri" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('santri.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-semibold">Tambah Santri Baru</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                @if($tahunAjaranList->isEmpty())
                    <div class="col-12">
                        <div class="alert alert-warning mb-0">
                            Belum ada <strong>Tahun Ajaran &amp; Tarif SPP</strong> aktif. Tambahkan dulu pada menu
                            <a href="{{ route('tahun-ajaran.index') }}" class="fw-semibold">Tahun Ajaran &amp; Tarif</a>.
                        </div>
                    </div>
                @else
                    <div class="col-md-6">
                        <label class="form-label">NIS</label>
                        <input type="text" name="nis" class="form-control font-monospace" placeholder="Contoh: 2026001" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap Santri</label>
                        <input type="text" name="nama_santri" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Kamar Asrama</label>
                        <input type="text" name="kamar_asrama" class="form-control" placeholder="Contoh: Al-Maliki A1" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Golongan Tarif SPP</label>
                        <select name="tahun_ajaran_id" class="form-select" required>
                            @foreach($tahunAjaranList as $ta)
                                <option value="{{ $ta->id }}">{{ $ta->tahun }} — {{ $ta->nama_golongan }} (Rp {{ number_format($ta->nominal_spp, 0, ',', '.') }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Wali Santri</label>
                        <input type="text" name="nama_wali" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">No. WhatsApp Wali (08... / 628...)</label>
                        <input type="text" name="no_wa_wali" class="form-control font-monospace" placeholder="081234567890" required>
                    </div>
                    <input type="hidden" name="status_santri" value="aktif">
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-ft-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-ft-primary btn-sm" {{ $tahunAjaranList->isEmpty() ? 'disabled' : '' }}>Simpan Santri</button>
            </div>
        </form>
    </div>
</div>
@endsection