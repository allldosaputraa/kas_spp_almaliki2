@extends('layouts.app')

@section('title', 'Pembayaran SPP')
@section('page_title', 'Manajemen Tagihan & Pembayaran SPP')

@section('content')
{{-- Ringkasan Periode --}}
<div class="row g-3 mb-4">
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-primary">
            <div class="text-muted small">Total Tagihan ({{ $daftarBulan[$bulan] }} {{ $tahun }})</div>
            <h5 class="fw-bold text-primary mb-0 mt-1">Rp {{ number_format($ringkasan['total_tagihan'], 0, ',', '.') }}</h5>
            <small class="text-muted">Belum lunas / ditolak: {{ $ringkasan['jumlah_belum'] }} santri</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-success">
            <div class="text-muted small">SPP Terkumpul (Lunas)</div>
            <h5 class="fw-bold text-success mb-0 mt-1">Rp {{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</h5>
            <small class="text-muted">{{ $ringkasan['jumlah_lunas'] }} santri lunas (otomatis masuk kas)</small>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card p-3 border-start border-4 border-warning">
            <div class="text-muted small">Antrean Verifikasi (Maker-Checker)</div>
            <h5 class="fw-bold text-warning mb-0 mt-1">{{ $ringkasan['jumlah_verifikasi'] }} Tagihan</h5>
            <small class="text-muted">Cek mutasi Rek. 0111241767 / QRIS</small>
        </div>
    </div>
</div>

<div class="card p-3 p-md-4">
    {{-- Filter & Tombol Generate --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <form method="GET" action="{{ route('spp.index') }}" class="d-flex flex-wrap gap-2 align-items-center">
            <select name="bulan" class="form-select form-select-sm" style="width:130px;">
                @foreach($daftarBulan as $num => $nama)
                    <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                @endforeach
            </select>
            <input type="number" name="tahun" value="{{ $tahun }}" class="form-control form-control-sm" style="width:90px;">
            <select name="status" class="form-select form-select-sm" style="width:170px;">
                <option value="">Semua Status</option>
                <option value="belum_lunas" {{ $status === 'belum_lunas' ? 'selected' : '' }}>Belum Lunas</option>
                <option value="menunggu_verifikasi" {{ $status === 'menunggu_verifikasi' ? 'selected' : '' }}>Menunggu Verifikasi</option>
                <option value="lunas" {{ $status === 'lunas' ? 'selected' : '' }}>Lunas</option>
                <option value="ditolak" {{ $status === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
            </select>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Cari NIS / nama..." style="width:180px;">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
        </form>

        @if(auth()->user()->isBendahara())
            <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalGenerate">
                <i class="bi bi-lightning-charge me-1"></i> Generate Tagihan Bulanan
            </button>
        @endif
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light">
                <tr>
                    <th>Kode Kuitansi</th>
                    <th>Santri & Kamar</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Tgl Bayar</th>
                    @if(auth()->user()->isBendahara())
                        <th class="text-end">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse($tagihan as $item)
                <tr>
                    <td>
                        <div class="fw-semibold small">{{ $item->kode_kuitansi }}</div>
                        @if($item->qr_hash)
                            <small class="text-muted font-monospace" title="{{ $item->qr_hash }}">QR: {{ Str::limit($item->qr_hash, 12) }}</small>
                        @endif
                    </td>
                    <td>
                        <div class="fw-semibold">{{ $item->santri->nama_santri }}</div>
                        <small class="text-muted">{{ $item->santri->nis }} • {{ $item->santri->kamar_asrama }}</small>
                    </td>
                    <td class="fw-semibold">Rp {{ number_format($item->nominal, 0, ',', '.') }}</td>
                    <td>
                        @if($item->metode_bayar)
                            <span class="badge text-bg-light border text-dark text-uppercase">{{ $item->metode_bayar }}</span>
                        @else
                            <span class="text-muted small">-</span>
                        @endif
                    </td>
                    <td>
                        @php
                            $badgeMap = [
                                'belum_lunas' => ['secondary', 'Belum Lunas'],
                                'menunggu_verifikasi' => ['warning', 'Menunggu Verifikasi'],
                                'lunas' => ['success', 'Lunas'],
                                'ditolak' => ['danger', 'Ditolak'],
                            ];
                            [$warna, $label] = $badgeMap[$item->status] ?? ['secondary', $item->status];
                        @endphp
                        <span class="badge text-bg-{{ $warna }}">{{ $label }}</span>
                        @if($item->is_void)
                            <span class="badge text-bg-dark">VOID</span>
                        @endif
                        @if($item->catatan_verifikasi)
                            <div class="small text-muted mt-1">{{ Str::limit($item->catatan_verifikasi, 45) }}</div>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $item->tanggal_bayar ? $item->tanggal_bayar->format('d/m/Y H:i') : '-' }}</td>
                    @if(auth()->user()->isBendahara())
                        <td class="text-end text-nowrap">
                            @if(in_array($item->status, ['belum_lunas', 'ditolak']) && !$item->is_void)
                                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTunai{{ $item->id }}" title="Bayar Tunai">
                                    <i class="bi bi-cash-coin"></i> Tunai
                                </button>
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBukti{{ $item->id }}" title="Unggah Bukti Transfer/QRIS">
                                    <i class="bi bi-upload"></i> Bukti
                                </button>
                            @elseif($item->status === 'menunggu_verifikasi' && !$item->is_void)
                                <button class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalVerif{{ $item->id }}">
                                    <i class="bi bi-shield-check"></i> Verifikasi
                                </button>
                            @else
                                <span class="text-success small fw-semibold"><i class="bi bi-check-circle-fill"></i> Selesai</span>
                            @endif
                        </td>
                    @endif
                </tr>

                @if(auth()->user()->isBendahara())
                    {{-- Modal Bayar Tunai --}}
                    <div class="modal fade" id="modalTunai{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('spp.bayar-tunai', $item) }}" method="POST" class="modal-content">
                                @csrf
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Konfirmasi Pembayaran Tunai</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="alert alert-light border small">
                                        <strong>Santri:</strong> {{ $item->santri->nama_santri }} ({{ $item->santri->nis }})<br>
                                        <strong>Periode:</strong> {{ $daftarBulan[$item->bulan] }} {{ $item->tahun }}<br>
                                        <strong>Nominal:</strong> <span class="text-success fw-bold">Rp {{ number_format($item->nominal, 0, ',', '.') }}</span>
                                    </div>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold">Catatan (Opsional)</label>
                                        <input type="text" name="catatan_verifikasi" class="form-control" placeholder="Diterima tunai di kantor bendahara">
                                    </div>
                                    <small class="text-muted"><i class="bi bi-info-circle"></i> Pelunasan ini otomatis mencatat Kas Masuk (KM-01) pada Buku Kas Umum.</small>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-success btn-sm">Sah & Lunaskan</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Modal Unggah Bukti Transfer / QRIS --}}
                    <div class="modal fade" id="modalBukti{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('spp.unggah-bukti', $item) }}" method="POST" enctype="multipart/form-data" class="modal-content">
                                @csrf
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Unggah Bukti Transfer / QRIS</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Metode Pembayaran</label>
                                        <select name="metode_bayar" class="form-select" required>
                                            <option value="transfer">Transfer Bank (Rek. Pondok: 0111241767)</option>
                                            <option value="qris">QRIS Statis Yayasan PP Al-Maliki 2</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-semibold">Foto / PDF Struk Pembayaran (Maks. 2 MB)</label>
                                        <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                                    </div>
                                    <small class="text-muted">Sistem otomatis memeriksa <strong>File Hash SHA-256</strong> untuk mencegah penggunaan ulang struk lama.</small>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary btn-sm">Unggah Bukti</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    {{-- Modal Verifikasi Maker-Checker --}}
                    @if($item->status === 'menunggu_verifikasi')
                    <div class="modal fade" id="modalVerif{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog modal-lg">
                            <form action="{{ route('spp.verifikasi', $item) }}" method="POST" class="modal-content">
                                @csrf
                                <div class="modal-header">
                                    <h6 class="modal-title fw-bold">Verifikasi Maker-Checker — {{ $item->kode_kuitansi }}</h6>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body row g-3">
                                    <div class="col-md-6 text-center">
                                        @if($item->bukti_bayar_path && Str::endsWith(strtolower($item->bukti_bayar_path), '.pdf'))
                                            <a href="{{ asset('storage/' . $item->bukti_bayar_path) }}" target="_blank" class="btn btn-outline-danger">
                                                <i class="bi bi-file-earmark-pdf"></i> Buka Bukti PDF
                                            </a>
                                        @elseif($item->bukti_bayar_path)
                                            <a href="{{ asset('storage/' . $item->bukti_bayar_path) }}" target="_blank">
                                                <img src="{{ asset('storage/' . $item->bukti_bayar_path) }}" class="img-fluid rounded border" style="max-height:320px;" alt="Bukti Bayar">
                                            </a>
                                        @endif
                                        <div class="small text-muted mt-2 font-monospace">
                                            SHA-256: {{ Str::limit($item->file_hash, 24) }}<br>
                                            IP: {{ $item->upload_ip }} • {{ $item->uploaded_at?->format('d/m/Y H:i') }}
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="alert alert-warning small">
                                            Cocokkan nominal <strong>Rp {{ number_format($item->nominal, 0, ',', '.') }}</strong> dan waktu transfer pada mutasi resmi <strong>Rekening 0111241767 / Settlement QRIS</strong> sebelum menyetujui.
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Keputusan Verifikasi</label>
                                            <select name="keputusan" class="form-select" required>
                                                <option value="setujui">Setujui & Lunaskan (Otomatis Masuk Kas)</option>
                                                <option value="tolak">Tolak Bukti Pembayaran</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Catatan Verifikasi (Wajib diisi jika ditolak)</label>
                                            <textarea name="catatan_verifikasi" class="form-control" rows="3" placeholder="Contoh: Mutasi masuk sesuai / Nominal tidak ditemukan di mutasi"></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-warning btn-sm fw-semibold">Simpan Keputusan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif
                @endif
                @empty
                <tr>
                    <td colspan="{{ auth()->user()->isBendahara() ? 7 : 6 }}" class="text-center text-muted py-4">
                        Belum ada tagihan SPP untuk periode <strong>{{ $daftarBulan[$bulan] }} {{ $tahun }}</strong>.
                        @if(auth()->user()->isBendahara())
                            Klik tombol <strong>Generate Tagihan Bulanan</strong> di kanan atas.
                        @endif
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">{{ $tagihan->links() }}</div>
</div>

{{-- Modal Generate Tagihan --}}
@if(auth()->user()->isBendahara())
<div class="modal fade" id="modalGenerate" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('spp.generate') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Generate Tagihan SPP Massal</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p class="small text-muted">Sistem akan membuat tagihan bulanan untuk seluruh santri berstatus <strong>Aktif</strong> sesuai golongan tarif masing-masing (santri yang sudah memiliki tagihan di periode sama otomatis dilewati).</p>
                <div class="row g-3">
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Bulan</label>
                        <select name="bulan" class="form-select" required>
                            @foreach($daftarBulan as $num => $nama)
                                <option value="{{ $num }}" {{ $bulan == $num ? 'selected' : '' }}>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Tahun</label>
                        <input type="number" name="tahun" class="form-control" value="{{ $tahun }}" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm">Generate Sekarang</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection