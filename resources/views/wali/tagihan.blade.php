<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal Tagihan & Riwayat SPP — PP Al-Maliki 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { background-color: #eef3f0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; }
        .hero-header { background: linear-gradient(135deg, #0f5132 0%, #198754 100%); color: #fff; }
        .card { border: none; border-radius: 14px; box-shadow: 0 3px 14px rgba(0,0,0,0.06); }
    </style>
</head>
<body>
    <div class="hero-header py-4 px-3 mb-4">
        <div class="container" style="max-width: 760px;">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-white text-success rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 overflow-hidden" style="width:52px;height:52px;">
                    @if(file_exists(public_path('images/logo-pondok.png')))
                        <img src="{{ asset('images/logo-pondok.png') }}" alt="Logo PP Al-Maliki 2" style="width:44px;height:44px;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 fs-4"></i>
                    @endif
                </div>
                <div>
                    <h5 class="fw-bold mb-0">Portal Wali Santri — PP Al-Maliki 2</h5>
                    <small class="opacity-75">Bahrul Ulum Tambakberas Jombang (Akses Tanpa Login / Magic Link)</small>
                </div>
            </div>
        </div>
    </div>

    <div class="container pb-5" style="max-width: 760px;">
        @if(session('success'))
            <div class="alert alert-success"><i class="bi bi-check-circle me-1"></i> {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Kartu Identitas & Tagihan Utama --}}
        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                <div>
                    <span class="text-muted small">Data Santri</span>
                    <h5 class="fw-bold mb-0">{{ $tagihan->santri->nama_santri }}</h5>
                    <div class="small text-muted">
                        NIS: {{ $tagihan->santri->nis }} • Kamar: {{ $tagihan->santri->kamar_asrama }} • Wali: {{ $tagihan->santri->nama_wali }}
                    </div>
                </div>
                @php
                    $statusInfo = [
                        'belum_lunas' => ['secondary', 'Belum Lunas'],
                        'menunggu_verifikasi' => ['warning', 'Menunggu Verifikasi Bendahara'],
                        'lunas' => ['success', 'LUNAS'],
                        'ditolak' => ['danger', 'Bukti Ditolak — Unggah Ulang'],
                    ];
                    [$stColor, $stLabel] = $statusInfo[$tagihan->status] ?? ['secondary', $tagihan->status];
                @endphp
                <span class="badge text-bg-{{ $stColor }} fs-6 px-3 py-2">{{ $stLabel }}</span>
            </div>

            <div class="bg-light rounded-3 p-3 border mb-3">
                <div class="row g-2 align-items-center">
                    <div class="col-7">
                        <div class="small text-muted">Tagihan SPP Periode</div>
                        <div class="fw-bold fs-5">{{ $daftarBulan[$tagihan->bulan] }} {{ $tagihan->tahun }}</div>
                        <small class="text-muted font-monospace">{{ $tagihan->kode_kuitansi }}</small>
                    </div>
                    <div class="col-5 text-end">
                        <div class="small text-muted">Nominal SPP</div>
                        <div class="fw-bold fs-4 text-success">Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}</div>
                    </div>
                </div>
            </div>

            {{-- Kondisi 1: Tagihan LUNAS --}}
            @if($tagihan->status === 'lunas' && !$tagihan->is_void)
                <div class="row g-3 align-items-center bg-success bg-opacity-10 rounded-3 p-3 border border-success border-opacity-25">
                    <div class="col-md-8">
                        <h6 class="fw-bold text-success mb-1"><i class="bi bi-patch-check-fill me-1"></i> Pembayaran Sah & Terverifikasi</h6>
                        <p class="small mb-2 text-dark">
                            Dibayar via <strong class="text-uppercase">{{ $tagihan->metode_bayar }}</strong> pada
                            <strong>{{ $tagihan->tanggal_bayar?->format('d/m/Y H:i') }} WIB</strong>.<br>
                            Diverifikasi oleh: {{ $tagihan->verifikator->name ?? 'Bendahara Pondok' }}.
                        </p>
                        <div class="d-flex flex-wrap gap-2">
                            <a href="{{ route('wali.kuitansi.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-success btn-sm fw-semibold">
                                <i class="bi bi-file-earmark-pdf me-1"></i> Unduh E-Kuitansi Resmi (PDF)
                            </a>
                            <a href="{{ route('verifikasi.kuitansi', $tagihan->qr_hash) }}" target="_blank" class="btn btn-outline-success btn-sm">
                                <i class="bi bi-qr-code-scan me-1"></i> Cek Keaslian Kuitansi
                            </a>
                        </div>
                    </div>
                    @if($qrBase64)
                    <div class="col-md-4 text-center">
                        <img src="{{ $qrBase64 }}" alt="QR Verifikasi Kuitansi" class="img-fluid bg-white p-2 rounded border" style="max-width:130px;">
                        <div class="text-muted mt-1" style="font-size:0.7rem;">QR Verifikasi Anti-Pemalsuan</div>
                    </div>
                    @endif
                </div>

            {{-- Kondisi 2: Menunggu Verifikasi Bendahara --}}
            @elseif($tagihan->status === 'menunggu_verifikasi')
                <div class="alert alert-warning mb-0">
                    <h6 class="fw-bold mb-1"><i class="bi bi-hourglass-split me-1"></i> Bukti Pembayaran Sedang Diverifikasi</h6>
                    <p class="small mb-2">
                        Bukti pembayaran via <strong class="text-uppercase">{{ $tagihan->metode_bayar }}</strong> telah kami terima pada
                        <strong>{{ $tagihan->uploaded_at?->format('d/m/Y H:i') }} WIB</strong>. Bendahara sedang mencocokkan dengan mutasi rekening pondok.
                        Anda <strong>tidak akan menerima pesan pengingat tagihan</strong> selama proses verifikasi berlangsung.
                    </p>
                    @if($tagihan->bukti_bayar_path)
                        <a href="{{ asset('storage/' . $tagihan->bukti_bayar_path) }}" target="_blank" class="btn btn-outline-dark btn-sm">
                            <i class="bi bi-image me-1"></i> Lihat Bukti yang Diunggah
                        </a>
                    @endif
                </div>

            {{-- Kondisi 3: Belum Lunas atau Ditolak --}}
            @else
                @if($tagihan->status === 'ditolak' && $tagihan->catatan_verifikasi)
                    <div class="alert alert-danger small">
                        <strong>Catatan Penolakan Bendahara:</strong> {{ $tagihan->catatan_verifikasi }}<br>
                        Silakan unggah ulang foto bukti transfer/QRIS yang valid di bawah ini.
                    </div>
                @endif

                {{-- Pilihan Kanal Pembayaran Resmi (Transfer Bank & QRIS Statis Yayasan) --}}
                <div class="row g-3 mb-3">
                    <div class="col-md-7">
                        <div class="border rounded-3 p-3 bg-light h-100">
                            <div class="small fw-bold text-success mb-2"><i class="bi bi-bank me-1"></i> Jalur 1: Transfer Rekening Resmi Pondok</div>
                            <div class="bg-white p-2 px-3 rounded border d-flex justify-content-between align-items-center mb-2">
                                <div>
                                    <div class="text-muted" style="font-size:0.72rem;">Nomor Rekening Pondok</div>
                                    <div class="fw-bold fs-5 font-monospace" id="noRekPondok">0111241767</div>
                                    <div class="small text-muted">a.n. PP Al-Maliki 2 Bahrul Ulum</div>
                                </div>
                                <button type="button" class="btn btn-outline-success btn-sm" onclick="salinRekening()">
                                    <i class="bi bi-clipboard"></i> <span id="txtSalin">Salin</span>
                                </button>
                            </div>
                            <small class="text-muted d-block">
                                <i class="bi bi-cash-stack"></i> <strong>Jalur 2 (Tunai):</strong> Dapat dibayarkan langsung di loket kantor Bendahara Pondok.
                            </small>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="border rounded-3 p-3 bg-light h-100 text-center">
                            <div class="small fw-bold text-success mb-2"><i class="bi bi-qr-code me-1"></i> Jalur 3: QRIS Statis Yayasan</div>
                            @if(file_exists(public_path('images/qris-pondok.png')))
                                <a href="{{ asset('images/qris-pondok.png') }}" target="_blank">
                                    <img src="{{ asset('images/qris-pondok.png') }}" alt="QRIS PP Al-Maliki 2" class="img-fluid rounded border bg-white p-1 mb-2" style="max-height:145px;">
                                </a>
                                <div>
                                    <a href="{{ asset('images/qris-pondok.png') }}" download="QRIS-PP-Al-Maliki-2.png" class="btn btn-outline-dark btn-sm py-0 px-2">
                                        <i class="bi bi-download"></i> Unduh Gambar QRIS
                                    </a>
                                </div>
                            @else
                                <div class="bg-white border rounded p-3 text-muted small">
                                    Scan QRIS Resmi Yayasan PP Al-Maliki 2 (Rp {{ number_format($tagihan->nominal, 0, ',', '.') }})
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <form action="{{ route('wali.unggah-bukti', $tagihan->magic_token) }}" method="POST" enctype="multipart/form-data" class="border rounded-3 p-3 bg-white">
                    @csrf
                    <h6 class="fw-bold mb-3"><i class="bi bi-cloud-arrow-up text-success me-1"></i> Konfirmasi & Unggah Bukti Pembayaran</h6>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Metode yang Digunakan</label>
                        <select name="metode_bayar" class="form-select" required>
                            <option value="transfer">Transfer Bank (Rekening 0111241767)</option>
                            <option value="qris">QRIS Statis Yayasan PP Al-Maliki 2</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Foto / Screenshot Bukti Bayar (JPG, PNG, atau PDF maks. 2 MB)</label>
                        <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 fw-semibold">
                        <i class="bi bi-send-check me-1"></i> Kirim Bukti Pembayaran ke Bendahara
                    </button>
                </form>
            @endif
        </div>

        {{-- Riwayat Pembayaran SPP Bulan-Bulan Sebelumnya --}}
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0"><i class="bi bi-clock-history text-success me-1"></i> Riwayat & Laporan SPP Bulan-Bulan Sebelumnya</h6>
                    <small class="text-muted">Transparansi catatan pembayaran {{ $tagihan->santri->nama_santri }}</small>
                </div>
                <a href="{{ route('wali.rekap.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-outline-success btn-sm fw-semibold">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Rekap SPP (PDF)
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Periode</th>
                            <th>Nominal</th>
                            <th>Status</th>
                            <th>Tgl Lunas</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($riwayatSpp as $r)
                        <tr class="{{ $r->id === $tagihan->id ? 'table-success bg-opacity-10' : '' }}">
                            <td class="fw-semibold small">
                                {{ $daftarBulan[$r->bulan] }} {{ $r->tahun }}
                                @if($r->id === $tagihan->id)
                                    <span class="badge text-bg-light border text-success ms-1">Aktif</span>
                                @endif
                            </td>
                            <td class="small">Rp {{ number_format($r->nominal, 0, ',', '.') }}</td>
                            <td>
                                @php
                                    $w = match($r->status) {
                                        'lunas' => 'success',
                                        'menunggu_verifikasi' => 'warning',
                                        'ditolak' => 'danger',
                                        default => 'secondary',
                                    };
                                @endphp
                                <span class="badge text-bg-{{ $w }} text-capitalize">{{ str_replace('_', ' ', $r->status) }}</span>
                            </td>
                            <td class="small text-muted">{{ $r->tanggal_bayar ? $r->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                            <td class="text-end text-nowrap">
                                @if($r->status === 'lunas' && !$r->is_void)
                                    <a href="{{ route('wali.kuitansi.pdf', $r->magic_token) }}" target="_blank" class="btn btn-outline-success btn-sm py-0 px-2">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </a>
                                @else
                                    <a href="{{ route('wali.tagihan', $r->magic_token) }}" class="btn btn-outline-primary btn-sm py-0 px-2">
                                        Buka
                                    </a>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function salinRekening() {
            const rek = document.getElementById('noRekPondok').innerText.trim();
            navigator.clipboard.writeText(rek).then(() => {
                const el = document.getElementById('txtSalin');
                el.innerText = 'Tersalin!';
                setTimeout(() => { el.innerText = 'Salin'; }, 2000);
            });
        }
    </script>
</body>
</html>