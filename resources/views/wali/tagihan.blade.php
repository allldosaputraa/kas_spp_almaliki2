<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice SPP — PP Al-Maliki 2 Bahrul Ulum</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/fintech-theme.css') }}?v=2" rel="stylesheet">
    <style>
        .ft-invoice-nav {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid #e2e8f0;
        }
        .ft-amount-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 20px;
        }
        .ft-pay-channel {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
        }
    </style>
</head>
<body>
    {{-- Header Minimalis --}}
    <header class="ft-invoice-nav py-3 mb-4 sticky-top">
        <div class="container d-flex align-items-center justify-content-between" style="max-width: 740px;">
            <div class="d-flex align-items-center gap-2">
                <div class="ft-brand-logo" style="width:38px;height:38px;">
                    @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="Logo PP Al-Maliki 2" style="width:100%;height:100%;object-fit:contain;">
                    @else
                        <i class="bi bi-bank2 text-success"></i>
                    @endif
                </div>
                <div>
                    <div class="fw-bold lh-1" style="font-size:0.92rem;color:#0f172a;">PP Al-Maliki 2 Bahrul Ulum</div>
                    <small class="text-muted" style="font-size:0.74rem;">Portal Resmi Tagihan & Riwayat SPP</small>
                </div>
            </div>
            <span class="badge text-bg-success"><i class="bi bi-shield-check me-1"></i> Magic Link</span>
        </div>
    </header>

    <div class="container pb-5" style="max-width: 740px;">
        @if(session('success'))
            <div class="alert alert-success mb-3"><i class="bi bi-check-circle-fill me-1"></i> {{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger mb-3"><i class="bi bi-exclamation-octagon-fill me-1"></i> {{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="alert alert-danger mb-3">
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Kartu Invoice Utama --}}
        <div class="card p-4 mb-4">
            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <div class="small text-muted mb-1">Santri & Wali</div>
                    <h5 class="fw-bold mb-1" style="letter-spacing:-0.02em;">{{ $tagihan->santri->nama_santri }}</h5>
                    <div class="small text-muted">
                        NIS <span class="font-monospace text-dark">{{ $tagihan->santri->nis }}</span> &middot;
                        Kamar {{ $tagihan->santri->kamar_asrama }} &middot;
                        Wali: {{ $tagihan->santri->nama_wali }}
                    </div>
                </div>
                @php
                    $statusInfo = [
                        'belum_lunas' => ['secondary', 'Belum Lunas'],
                        'menunggu_verifikasi' => ['warning', 'Menunggu Verifikasi'],
                        'lunas' => ['success', 'LUNAS'],
                        'ditolak' => ['danger', 'Bukti Ditolak'],
                    ];
                    [$stColor, $stLabel] = $statusInfo[$tagihan->status] ?? ['secondary', $tagihan->status];
                @endphp
                <span class="badge text-bg-{{ $stColor }} px-3 py-2" style="font-size:0.78rem;">{{ $stLabel }}</span>
            </div>

            {{-- Kotak Nominal --}}
            <div class="ft-amount-box mb-4">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-sm-6">
                        <div class="small text-muted">Periode Syahriyah / SPP</div>
                        <div class="fw-bold fs-5 text-dark">{{ $daftarBulan[$tagihan->bulan] }} {{ $tagihan->tahun }}</div>
                        <div class="small text-muted font-monospace mt-1">{{ $tagihan->kode_kuitansi }}</div>
                    </div>
                    <div class="col-12 col-sm-6 text-sm-end">
                        <div class="small text-muted">Total Tagihan</div>
                        <div class="fw-bold num-tabular" style="font-size:1.75rem;letter-spacing:-0.03em;color:#047857;">
                            Rp {{ number_format($tagihan->nominal, 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- KONDISI 1: LUNAS --}}
            @if($tagihan->status === 'lunas' && !$tagihan->is_void)
                <div class="p-3 rounded-3 border" style="background:#ecfdf5;border-color:#a7f3d0 !important;">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-8">
                            <div class="fw-bold text-success mb-1"><i class="bi bi-patch-check-fill me-1"></i> Pembayaran Sah & Terverifikasi</div>
                            <p class="small mb-3" style="color:#065f46;">
                                Dilunasi via <strong class="text-uppercase">{{ $tagihan->metode_bayar }}</strong> pada
                                <strong>{{ $tagihan->tanggal_bayar?->format('d/m/Y H:i') }} WIB</strong>.<br>
                                Verifikator: {{ $tagihan->verifikator->name ?? 'Bendahara Pondok' }}.
                            </p>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ route('wali.kuitansi.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-success btn-sm">
                                    <i class="bi bi-file-earmark-pdf me-1"></i> Unduh E-Kuitansi PDF
                                </a>
                                <a href="{{ route('verifikasi.kuitansi', $tagihan->qr_hash) }}" target="_blank" class="btn btn-outline-success btn-sm">
                                    <i class="bi bi-qr-code-scan me-1"></i> Verifikasi QR
                                </a>
                            </div>
                        </div>
                        @if($qrBase64)
                        <div class="col-md-4 text-center">
                            <img src="{{ $qrBase64 }}" alt="QR Verifikasi Kuitansi" class="img-fluid bg-white p-2 rounded-3 border" style="max-width:124px;">
                            <div class="mt-1" style="font-size:0.7rem;color:#065f46;">QR Anti-Pemalsuan</div>
                        </div>
                        @endif
                    </div>
                </div>

            {{-- KONDISI 2: MENUNGGU VERIFIKASI --}}
            @elseif($tagihan->status === 'menunggu_verifikasi')
                <div class="alert alert-warning mb-0">
                    <div class="fw-bold mb-1"><i class="bi bi-hourglass-split me-1"></i> Bukti Pembayaran Sedang Diperiksa Bendahara</div>
                    <p class="small mb-2">
                        Bukti via <strong class="text-uppercase">{{ $tagihan->metode_bayar }}</strong> diterima pada
                        <strong>{{ $tagihan->uploaded_at?->format('d/m/Y H:i') }} WIB</strong>. Anda tidak akan menerima pesan pengingat otomatis selama verifikasi berlangsung.
                    </p>
                    @if($tagihan->bukti_bayar_path)
                        <a href="{{ asset('storage/' . $tagihan->bukti_bayar_path) }}" target="_blank" class="btn btn-outline-secondary btn-sm bg-white">
                            <i class="bi bi-image me-1"></i> Lihat Bukti Terunggah
                        </a>
                    @endif
                </div>

            {{-- KONDISI 3: BELUM LUNAS / DITOLAK --}}
            @else
                @if($tagihan->status === 'ditolak' && $tagihan->catatan_verifikasi)
                    <div class="alert alert-danger small mb-3">
                        <strong>Catatan Penolakan Bendahara:</strong> {{ $tagihan->catatan_verifikasi }}<br>
                        Silakan unggah ulang foto struk transfer/QRIS yang sesuai di bawah ini.
                    </div>
                @endif

                <div class="row g-3 mb-4">
                    <div class="col-md-7">
                        <div class="ft-pay-channel h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="small fw-bold text-dark mb-2"><i class="bi bi-bank text-success me-1"></i> 1. Transfer Rekening Resmi</div>
                                <div class="p-3 rounded-3 border mb-2 d-flex justify-content-between align-items-center" style="background:#f8fafc;">
                                    <div>
                                        <div class="text-muted" style="font-size:0.72rem;">Nomor Rekening Pondok</div>
                                        <div class="fw-bold fs-5 font-monospace text-dark" id="noRekPondok">0111241767</div>
                                        <div class="small text-muted">a.n. PP Al-Maliki 2 Bahrul Ulum</div>
                                    </div>
                                    <button type="button" class="btn btn-outline-success btn-sm" onclick="salinRekening()">
                                        <i class="bi bi-clipboard"></i> <span id="txtSalin">Salin</span>
                                    </button>
                                </div>
                            </div>
                            <div class="small text-muted pt-2 border-top">
                                <i class="bi bi-cash-coin text-success me-1"></i> <strong>2. Tunai:</strong> Bisa langsung di loket Kantor Bendahara Pondok.
                            </div>
                        </div>
                    </div>

                    <div class="col-md-5">
                        <div class="ft-pay-channel h-100 text-center">
                            <div class="small fw-bold text-dark mb-2"><i class="bi bi-qr-code text-success me-1"></i> 3. QRIS Statis Yayasan</div>
                            @if($qrisUrl)
                                <a href="{{ $qrisUrl }}" target="_blank">
                                    <img src="{{ $qrisUrl }}" alt="QRIS PP Al-Maliki 2" class="img-fluid rounded-3 border bg-white p-1 mb-2" style="max-height:150px;">
                                </a>
                                <div>
                                    <a href="{{ $qrisUrl }}" download class="btn btn-outline-secondary btn-sm py-1 px-2">
                                        <i class="bi bi-download me-1"></i> Simpan QRIS
                                    </a>
                                </div>
                            @else
                                <div class="p-3 rounded-3 border text-muted small" style="background:#f8fafc;">
                                    Scan QRIS Resmi Yayasan PP Al-Maliki 2
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <form action="{{ route('wali.unggah-bukti', $tagihan->magic_token) }}" method="POST" enctype="multipart/form-data" class="p-3 p-md-4 rounded-3 border" style="background:#fcfdfe;">
                    @csrf
                    <h6 class="fw-bold mb-1" style="font-size:0.95rem;"><i class="bi bi-cloud-arrow-up text-success me-1"></i> Konfirmasi & Unggah Bukti Bayar</h6>
                    <p class="small text-muted mb-3">Unggah foto/tangkapan layar struk transfer atau QRIS agar segera diverifikasi Bendahara.</p>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Metode Pembayaran</label>
                        <select name="metode_bayar" class="form-select" required>
                            <option value="transfer">Transfer Bank (Rekening 0111241767)</option>
                            <option value="qris">QRIS Statis Yayasan PP Al-Maliki 2</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold text-secondary">Berkas Bukti Bayar (JPG, PNG, atau PDF maks. 2 MB)</label>
                        <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold">
                        <i class="bi bi-send-check me-1"></i> Kirim Bukti Pembayaran
                    </button>
                </form>
            @endif
        </div>

        {{-- Riwayat Pembayaran SPP --}}
        <div class="card p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h6 class="fw-bold mb-0">Riwayat SPP Bulan-Bulan Sebelumnya</h6>
                    <small class="text-muted">Arsip transparan pembayaran {{ $tagihan->santri->nama_santri }}</small>
                </div>
                <a href="{{ route('wali.rekap.pdf', $tagihan->magic_token) }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i> Unduh Rekap PDF
                </a>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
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
                        <tr class="{{ $r->id === $tagihan->id ? 'table-light' : '' }}">
                            <td class="fw-semibold">
                                {{ $daftarBulan[$r->bulan] }} {{ $r->tahun }}
                                @if($r->id === $tagihan->id)
                                    <span class="badge text-bg-success ms-1">Aktif</span>
                                @endif
                            </td>
                            <td class="num-tabular">Rp {{ number_format($r->nominal, 0, ',', '.') }}</td>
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
                            <td class="text-muted">{{ $r->tanggal_bayar ? $r->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                            <td class="text-end text-nowrap">
                                @if($r->status === 'lunas' && !$r->is_void)
                                    <a href="{{ route('wali.kuitansi.pdf', $r->magic_token) }}" target="_blank" class="btn btn-outline-success btn-sm py-0 px-2">
                                        <i class="bi bi-file-earmark-pdf"></i> PDF
                                    </a>
                                @else
                                    <a href="{{ route('wali.tagihan', $r->magic_token) }}" class="btn btn-outline-secondary btn-sm py-0 px-2">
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