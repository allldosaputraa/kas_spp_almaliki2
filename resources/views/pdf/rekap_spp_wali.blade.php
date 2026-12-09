<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap SPP {{ $santri->nis }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; margin: 16px; }
        .kop-table { width: 100%; border-bottom: 2px solid #0f5132; padding-bottom: 8px; margin-bottom: 14px; }
        .kop-table h3 { margin: 0; color: #0f5132; font-size: 14.5px; }
        .kop-table p { margin: 2px 0 0; font-size: 9.5px; color: #4b5563; }
        .info-table { width: 100%; margin-bottom: 12px; font-size: 11px; }
        .info-table td { padding: 3px 4px; }
        .data-table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        .data-table th, .data-table td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .data-table th { background: #0f5132; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .summary { margin-top: 14px; background: #f8fafc; border: 1px solid #cbd5e1; padding: 10px; }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            @if(file_exists(public_path('images/logo-pondok.png')))
                <td style="width:12%; vertical-align:middle;">
                    <img src="{{ public_path('images/logo-pondok.png') }}" width="54" alt="Logo">
                </td>
            @endif
            <td style="vertical-align:middle; text-align:center;">
                <h3>PONDOK PESANTREN AL-MALIKI 2 BAHRUL ULUM JOMBANG</h3>
                <p>NSP: 510035170229 • Jl. K.H. Wahab Hasbulloh Tambakberas RT 03/RW 04, Jombang</p>
                <p style="font-weight:bold; color:#111827;">LAPORAN REKAPITULASI PEMBAYARAN SPP (SYAHRIYAH) SANTRI {{ $tahunFilter ? 'TAHUN ' . $tahunFilter : '' }}</p>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td style="width:18%;">Nama Santri</td><td style="width:32%;">: <strong>{{ $santri->nama_santri }}</strong></td>
            <td style="width:18%;">Kamar Asrama</td><td style="width:32%;">: {{ $santri->kamar_asrama }}</td>
        </tr>
        <tr>
            <td>NIS</td><td>: {{ $santri->nis }}</td>
            <td>Nama Wali</td><td>: {{ $santri->nama_wali }}</td>
        </tr>
        <tr>
            <td>Golongan Tarif</td><td>: {{ $santri->tahunAjaran->nama_golongan ?? '-' }}</td>
            <td>Tanggal Cetak</td><td>: {{ now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width:6%;">No</th>
                <th style="width:22%;">Kode Kuitansi</th>
                <th style="width:18%;">Periode</th>
                <th style="width:16%;" class="text-right">Nominal</th>
                <th style="width:14%;">Metode</th>
                <th style="width:12%;">Status</th>
                <th style="width:12%;">Tgl Lunas</th>
            </tr>
        </thead>
        <tbody>
            @forelse($riwayatSpp as $i => $row)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $row->kode_kuitansi }}</td>
                <td>{{ $daftarBulan[$row->bulan] }} {{ $row->tahun }}</td>
                <td class="text-right">Rp {{ number_format($row->nominal, 0, ',', '.') }}</td>
                <td>{{ $row->metode_bayar ? strtoupper($row->metode_bayar) : '-' }}</td>
                <td><strong>{{ strtoupper(str_replace('_', ' ', $row->status)) }}</strong></td>
                <td>{{ $row->tanggal_bayar ? $row->tanggal_bayar->format('d/m/Y') : '-' }}</td>
            </tr>
            @empty
            <tr><td colspan="7" style="text-align:center;">Belum ada catatan tagihan SPP.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <strong>Total SPP Telah Lunas:</strong> Rp {{ number_format($totalLunas, 0, ',', '.') }} &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Total Tunggakan Belum Lunas:</strong> Rp {{ number_format($totalTunggakan, 0, ',', '.') }}
    </div>
</body>
</html>