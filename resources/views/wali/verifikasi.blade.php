<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Keaslian E-Kuitansi — PP Al-Maliki 2</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { min-height: 100vh; background-color: #f1f5f3; display: flex; align-items: center; justify-content: center; padding: 20px; }
        .verify-card { max-width: 560px; width: 100%; border: none; border-radius: 16px; }
    </style>
</head>
<body>
    <div class="card verify-card shadow">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="small text-muted fw-semibold text-uppercase">Sistem Verifikasi E-Kuitansi Resmi</div>
                <h5 class="fw-bold mb-0">Pondok Pesantren Al-Maliki 2 Bahrul Ulum</h5>
                <small class="text-muted">Single Source of Truth — Database Server Pondok</small>
            </div>

            @if($spp)
                <div class="alert alert-success text-center py-3">
                    <i class="bi bi-patch-check-fill fs-1 d-block mb-1"></i>
                    <h5 class="fw-bold mb-1">E-KUITANSI ASLI & SAH (LUNAS)</h5>
                    <small>Data di bawah ini ditarik langsung secara real-time dari basis data resmi pondok.</small>
                </div>

                <table class="table table-sm table-bordered small mb-3">
                    <tr><th class="bg-light" style="width:40%;">Nomor Kuitansi</th><td class="fw-bold font-monospace">{{ $spp->kode_kuitansi }}</td></tr>
                    <tr><th class="bg-light">Nama Santri</th><td class="fw-bold">{{ $spp->santri->nama_santri }}</td></tr>
                    <tr><th class="bg-light">NIS / Kamar</th><td>{{ $spp->santri->nis }} / {{ $spp->santri->kamar_asrama }}</td></tr>
                    <tr><th class="bg-light">Periode SPP</th><td>{{ $daftarBulan[$spp->bulan] }} {{ $spp->tahun }}</td></tr>
                    <tr><th class="bg-light">Nominal Resmi</th><td class="fw-bold text-success fs-6">Rp {{ number_format($spp->nominal, 0, ',', '.') }}</td></tr>
                    <tr><th class="bg-light">Metode Pembayaran</th><td class="text-uppercase fw-semibold">{{ $spp->metode_bayar }}</td></tr>
                    <tr><th class="bg-light">Tanggal Pelunasan</th><td>{{ $spp->tanggal_bayar?->format('d/m/Y H:i') }} WIB</td></tr>
                    <tr><th class="bg-light">Verifikator</th><td>{{ $spp->verifikator->name ?? 'Bendahara Pondok' }}</td></tr>
                </table>

                <div class="bg-light p-2 rounded border small text-muted text-break font-monospace">
                    <strong>SHA-256 Digital Hash:</strong><br>{{ $spp->qr_hash }}
                </div>
                <p class="small text-muted mt-3 mb-0 text-center">
                    Apabila nominal atau status pada dokumen PDF cetak berbeda dengan data server di atas, maka dokumen cetak tersebut telah mengalami manipulasi.
                </p>
            @else
                <div class="alert alert-danger text-center py-4">
                    <i class="bi bi-shield-x fs-1 d-block mb-2"></i>
                    <h5 class="fw-bold mb-1">KUITANSI TIDAK VALID / TIDAK TERDAFTAR</h5>
                    <p class="small mb-0">
                        Kode verifikasi tidak ditemukan di server resmi PP Al-Maliki 2, atau pelunasan kuitansi ini telah <strong>dibatalkan (VOID)</strong> oleh bendahara.
                    </p>
                </div>
                <div class="bg-light p-2 rounded border small text-muted text-break font-monospace">
                    <strong>Hash yang Diperiksa:</strong><br>{{ $qrHash }}
                </div>
            @endif
        </div>
    </div>
</body>
</html>