<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekapitulasi & Tunggakan SPP</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 14px; }
        .kop-table { width: 100%; border-bottom: 2px solid #0f5132; padding-bottom: 8px; margin-bottom: 12px; }
        .kop-table h2 { margin: 0; color: #0f5132; font-size: 14px; }
        .kop-table p { margin: 2px 0 0; font-size: 9.5px; color: #4b5563; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 8px; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 5px 6px; }
        table.data th { background: #0f5132; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary { margin-top: 12px; padding: 8px 10px; background: #f8fafc; border: 1px solid #94a3b8; }
        .ttd-table { width: 100%; margin-top: 26px; text-align: center; }
    </style>
</head>
<body>
    @php $labelBulan = $rekapSpp['bulan'] ? ($daftarBulan[$rekapSpp['bulan']] ?? $rekapSpp['bulan']) : 'Semua Bulan'; @endphp
    <table class="kop-table">
        <tr>
            @if(file_exists(public_path('images/logo-pondok.png')))
                <td style="width:10%; vertical-align:middle;">
                    <img src="{{ public_path('images/logo-pondok.png') }}" width="54" alt="Logo">
                </td>
            @endif
            <td style="vertical-align:middle; text-align:center;">
                <h2>PONDOK PESANTREN AL-MALIKI 2 BAHRUL ULUM JOMBANG</h2>
                <p>LAPORAN REKAPITULASI & TUNGGAKAN SPP SANTRI — {{ strtoupper($labelBulan) }} {{ $rekapSpp['tahun'] }}</p>
                <p>Filter Status: <strong>{{ strtoupper($rekapSpp['status_filter']) }}</strong> • Dicetak: {{ now()->format('d/m/Y H:i') }} WIB</p>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:5%;" class="text-center">No</th>
                <th style="width:12%;">NIS</th>
                <th style="width:23%;">Nama Santri</th>
                <th style="width:13%;">Kamar</th>
                <th style="width:15%;">No. WA Wali</th>
                <th style="width:12%;">Periode</th>
                <th style="width:11%;" class="text-right">Nominal (Rp)</th>
                <th style="width:9%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($rekapSpp['data'] as $i => $row)
            <tr>
                <td class="text-center">{{ $i + 1 }}</td>
                <td>{{ $row->santri->nis }}</td>
                <td>{{ $row->santri->nama_santri }}</td>
                <td>{{ $row->santri->kamar_asrama }}</td>
                <td>{{ $row->santri->no_wa_wali }}</td>
                <td>{{ $daftarBulan[$row->bulan] ?? $row->bulan }} {{ $row->tahun }}</td>
                <td class="text-right">{{ number_format($row->nominal, 0, ',', '.') }}</td>
                <td class="text-center"><strong>{{ strtoupper(str_replace('_', ' ', $row->status)) }}</strong></td>
            </tr>
            @empty
            <tr><td colspan="8" class="text-center">Tidak ada data tagihan pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary">
        <strong>Total Tagihan Ditampilkan:</strong> Rp {{ number_format($rekapSpp['total_tagihan'], 0, ',', '.') }} &nbsp;|&nbsp;
        <strong>Total Lunas:</strong> Rp {{ number_format($rekapSpp['total_lunas'], 0, ',', '.') }} &nbsp;|&nbsp;
        <strong>Total Tunggakan:</strong> Rp {{ number_format($rekapSpp['total_tunggakan'], 0, ',', '.') }}
    </div>

    <table class="ttd-table">
        <tr>
            <td style="width:50%;">
                <div>Mengetahui,</div>
                <div>Pengasuh PP Al-Maliki 2 Bahrul Ulum</div>
                <br><br><br><br>
                <strong><u>KH. M. Syifa' Malik Hamid, M.Pd.I.</u></strong>
            </td>
            <td style="width:50%;">
                <div>Jombang, {{ now()->format('d F Y') }}</div>
                <div>Bendahara Pondok Pesantren,</div>
                <br><br><br><br>
                <strong><u>{{ auth()->user()->name }}</u></strong>
            </td>
        </tr>
    </table>
</body>
</html>