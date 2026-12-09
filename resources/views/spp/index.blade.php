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
                    <th>Kode & Magic Link</th>
                    <th>Santri & Kamar</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Tgl Bayar</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tagihan as $item)
                <tr>
                    <td>
                        <div class="fw-semibold small">{{ $item->kode_kuitansi }}</div>
                        <div class="d-flex gap-1 mt-1">
                            <a href="{{ route('wali.tagihan', $item->magic_token) }}" target="_blank" class="badge text-bg-light border text-primary text-decoration-none" title="Buka Portal Wali (Magic Link)">
                                <i class="bi bi-link-45deg"></i> Portal Wali
                            </a>
                            @if($item->qr_hash && $item->status === 'lunas')
                                <a href="{{ route('verifikasi.kuitansi', $item->qr_hash) }}" target="_blank" class="badge text-bg-light border text-success text-decoration-none" title="Cek Verifikasi QR">
                                    <i class="bi bi-qr-code-scan"></i> QR
                                </a>
                            @endif
                        </div>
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
                        @if($item->catatan_verifikasi)
                            <div class="small text-muted mt-1">{{ Str::limit($item->catatan_verifikasi, 45) }}</div>
                        @endif
                    </td>
                    <td class="small text-muted">{{ $item->tanggal_bayar ? $item->tanggal_bayar->format('d/m/Y H:i') : '-' }}</td>
                    <td class="text-end text-nowrap">
                        @if($item->status === 'lunas' && !$item->is_void)
                            <a href="{{ route('spp.kuitansi.pdf', $item) }}" target="_blank" class="btn btn-outline-success btn-sm" title="Cetak E-Kuitansi PDF">
                                <i class="bi bi-file-earmark-pdf"></i> Kuitansi
                            </a>
                            @if(auth()->user()->isBendahara())
                                <form action="{{ route('whatsapp.kirim-satuan', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Kirim Ulang E-Kuitansi ke WA Wali">
                                        <i class="bi bi-whatsapp"></i>
                                    </button>
                                </form>
                                <button class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#modalVoidSpp{{ $item->id }}" title="Batalkan Pelunasan (Void)">
                                    <i class="bi bi-arrow-counterclockwise"></i> Void
                                </button>
                            @endif
                        @elseif(auth()->user()->isBendahara())
                            @if(in_array($item->status, ['belum_lunas', 'ditolak']) && !$item->is_void)
                                <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalTunai{{ $item->id }}">
                                    <i class="bi bi-cash-coin"></i> Tunai
                                </button>
                                <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBukti{{ $item->id }}">
                                    <i class="bi bi-upload"></i> Bukti
                                </button>
                                <form action="{{ route('whatsapp.kirim-satuan', $item) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="Kirim Tagihan & Magic Link ke WA Wali">
                                        <i class="bi bi-whatsapp"></i> WA
                                    </button>
                                </form>
                            @elseif($item->status === 'menunggu_verifikasi' && !$item->is_void)
                                <button class="btn btn-warning btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#modalVerif{{ $item->id }}">
                                    <i class="bi bi-shield-check"></i> Verifikasi
                                </button>
                            @endif
                        @else
                            <span class="text-muted small">Pantau</span>
                        @endif
                    </td>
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
                                    <small class="text-muted"><i class="bi bi-info-circle"></i> Pelunasan otomatis masuk Kas (KM-01), menerbitkan QR Code SHA-256, dan mengirim E-Kuitansi ke WA Wali.</small>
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
                                            Cocokkan nominal <strong>Rp {{ number_format($item->nominal, 0, ',', '.') }}</strong> pada mutasi resmi <strong>Rekening 0111241767 / Settlement QRIS</strong> sebelum menyetujui.
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Keputusan Verifikasi</label>
                                            <select name="keputusan" class="form-select" required>
                                                <option value="setujui">Setujui & Lunaskan (Otomatis Masuk Kas & Kirim Kuitansi WA)</option>
                                                <option value="tolak">Tolak Bukti Pembayaran (Kirim Notifikasi WA)</option>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Catatan Verifikasi (Wajib diisi jika ditolak)</label>
                                            <textarea name="catatan_verifikasi" class="form-control" rows="3" placeholder="Contoh: Mutasi masuk sesuai / Nominal tidak ditemukan"></textarea>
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

                    {{-- Modal Void Pelunasan SPP --}}
                    @if($item->status === 'lunas' && !$item->is_void)
                    <div class="modal fade" id="modalVoidSpp{{ $item->id }}" tabindex="-1">
                        <div class="modal-dialog">
                            <form action="{{ route('spp.void', $item) }}" method="POST" class="modal-content">
                                @csrf
                                <div class="modal-header bg-danger text-white">
                                    <h6 class="modal-title fw-bold"><i class="bi bi-exclamation-triangle me-1"></i> Void Pelunasan SPP</h6>
                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="alert alert-warning small">
                                        <strong>Perhatian Audit (No Hard Delete):</strong><br>
                                        1. Entri Kas Masuk SPP di Buku Kas Umum otomatis ditandai <strong>VOID</strong>.<br>
                                        2. Kode QR Kuitansi lama langsung <strong>dihanguskan</strong>.<br>
                                        3. Tagihan kembali ke status <strong>Belum Lunas</strong> dan terekam di <code>audit_logs</code>.
                                    </div>
                                    <p class="small mb-2">Tagihan: <strong>{{ $item->kode_kuitansi }}</strong> — {{ $item->santri->nama_santri }} (Rp {{ number_format($item->nominal, 0, ',', '.') }})</p>
                                    <div class="mb-2">
                                        <label class="form-label small fw-semibold">Alasan Pembatalan (Wajib untuk Audit Pengasuh) <span class="text-danger">*</span></label>
                                        <textarea name="void_reason" class="form-control" rows="3" placeholder="Contoh: Salah pilih nama santri saat pelunasan tunai" required></textarea>
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-danger btn-sm">Konfirmasi Void Pelunasan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                    @endif
                @endif
                @empty
                <tr>
                    <td colspan="7" class="text-center text-muted py-4">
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
                <div class="row g-3 mb-3">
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
                <div class="form-check bg-light p-2 ps-4 rounded border">
                    <input class="form-check-input" type="checkbox" name="kirim_wa" value="1" id="checkKirimWa" checked>
                    <label class="form-check-label small fw-semibold" for="checkKirimWa">
                        <i class="bi bi-whatsapp text-success"></i> Langsung jadwalkan kirim notifikasi tagihan + Magic Link ke WhatsApp Wali Santri (jeda 5–10 detik)
                    </label>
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