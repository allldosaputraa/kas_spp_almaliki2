<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>E-Kuitansi {{ $spp->kode_kuitansi }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 16px; }
        .box { border: 2px solid #0f5132; padding: 18px; border-radius: 6px; }
        .kop-table { width: 100%; border-bottom: 2px solid #0f5132; padding-bottom: 10px; margin-bottom: 14px; }
        .kop-title { font-size: 14.5px; font-weight: bold; color: #0f5132; margin: 0; }
        .kop-sub { font-size: 9.5px; color: #4b5563; margin: 2px 0 0; }
        .badge-lunas { display: inline-block; background: #198754; color: #fff; font-weight: bold; padding: 4px 12px; font-size: 11px; border-radius: 4px; }
        .detail-table { width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 14px; }
        .detail-table th, .detail-table td { border: 1px solid #d1d5db; padding: 7px 9px; text-align: left; }
        .detail-table th { background: #f3f4f6; width: 32%; }
        .nominal-box { background: #e8f5ee; border: 1px solid #0f5132; padding: 10px; text-align: center; font-size: 15px; font-weight: bold; color: #0f5132; margin-bottom: 14px; }
        .footer-table { width: 100%; margin-top: 12px; }
        .hash-box { font-family: monospace; font-size: 8px; color: #6b7280; word-break: break-all; margin-top: 10px; border-top: 1px dashed #9ca3af; padding-top: 6px; }
    </style>
</head>
<body>
    <div class="box">
        <table class="kop-table">
            <tr>
                @if(file_exists(public_path('images/logo-pondok.png')))
                    <td style="width:12%; vertical-align:middle;">
                        <img src="{{ public_path('images/logo-pondok.png') }}" width="56" alt="Logo">
                    </td>
                @endif
                <td style="width:62%; vertical-align:middle;">
                    <p class="kop-title">PONDOK PESANTREN AL-MALIKI 2 BAHRUL ULUM</p>
                    <p class="kop-sub">NSP: 510035170229 • Jl. K.H. Wahab Hasbulloh Tambakberas RT 03/RW 04, Jombang</p>
                    <p class="kop-sub">No. Rekening Resmi Pondok: 0111241767 • Sistem Informasi Kas & SPP</p>
                </td>
                <td style="width:26%; text-align:right; vertical-align:top;">
                    <div style="font-size:13px; font-weight:bold; color:#0f5132;">E-KUITANSI SPP</div>
                    <div style="margin-top:4px;"><span class="badge-lunas">SAH / LUNAS</span></div>
                </td>
            </tr>
        </table>

        <table class="detail-table">
            <tr><th>Nomor Kuitansi</th><td><strong>{{ $spp->kode_kuitansi }}</strong></td></tr>
            <tr><th>Nama Santri / NIS</th><td><strong>{{ $spp->santri->nama_santri }}</strong> ({{ $spp->santri->nis }})</td></tr>
            <tr><th>Kamar Asrama / Wali</th><td>{{ $spp->santri->kamar_asrama }} / {{ $spp->santri->nama_wali }}</td></tr>
            <tr><th>Pembayaran Untuk</th><td>SPP (Syahriyah) Bulan <strong>{{ $daftarBulan[$spp->bulan] }} {{ $spp->tahun }}</strong></td></tr>
            <tr><th>Metode & Waktu Bayar</th><td>{{ strtoupper($spp->metode_bayar) }} — {{ $spp->tanggal_bayar?->format('d/m/Y H:i') }} WIB</td></tr>
            <tr><th>Catatan Verifikasi</th><td>{{ $spp->catatan_verifikasi ?: 'Pembayaran sah diterima.' }}</td></tr>
        </table>

        <div class="nominal-box">
            NOMINAL DITERIMA: Rp {{ number_format($spp->nominal, 0, ',', '.') }}
        </div>

        <table class="footer-table">
            <tr>
                <td style="width:30%; text-align:center; vertical-align:middle;">
                    <img src="{{ $qrBase64 }}" width="105" height="105" alt="QR Code Verifikasi">
                    <div style="font-size:8px; color:#4b5563; margin-top:3px;">Pindai QR untuk cek keaslian</div>
                </td>
                <td style="width:35%; vertical-align:middle; font-size:9px; color:#4b5563; padding-right:10px;">
                    <strong>Keamanan Anti-Pemalsuan:</strong><br>
                    Kuitansi ini diterbitkan secara elektronik oleh server resmi PP Al-Maliki 2. Keabsahan dokumen hanya diakui apabila sesuai dengan data hasil pemindaian QR Code pada server pondok.
                </td>
                <td style="width:35%; text-align:center; vertical-align:top;">
                    <div>Jombang, {{ $spp->tanggal_bayar?->format('d F Y') }}</div>
                    <div>Bendahara Pondok Pesantren,</div>
                    <br><br><br>
                    <strong><u>{{ $spp->verifikator->name ?? 'Bendahara PP Al-Maliki 2' }}</u></strong>
                </td>
            </tr>
        </table>

        <div class="hash-box">
            Digital Signature (SHA-256): {{ $spp->qr_hash }}<br>
            URL Verifikasi: {{ $verifikasiUrl }}
        </div>
    </div>
</body>
</html>