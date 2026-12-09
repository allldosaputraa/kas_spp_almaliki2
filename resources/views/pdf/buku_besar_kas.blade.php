<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Buku Besar Kas Operasional</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1f2937; margin: 12px; }
        .kop-table { width: 100%; border-bottom: 2px solid #0f5132; padding-bottom: 8px; margin-bottom: 12px; }
        .kop-table h2 { margin: 0; color: #0f5132; font-size: 15px; }
        .kop-table p { margin: 2px 0 0; font-size: 9.5px; color: #4b5563; }
        .meta { width: 100%; margin-bottom: 10px; font-size: 10px; }
        table.ledger { width: 100%; border-collapse: collapse; }
        table.ledger th, table.ledger td { border: 1px solid #94a3b8; padding: 5px 6px; }
        table.ledger th { background: #0f5132; color: #fff; text-align: left; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .summary-row { background: #e8f5ee; font-weight: bold; }
        .ttd-table { width: 100%; margin-top: 26px; text-align: center; }
    </style>
</head>
<body>
    <table class="kop-table">
        <tr>
            @if(file_exists(public_path('images/logo-pondok.png')))
                <td style="width:10%; vertical-align:middle;">
                    <img src="{{ public_path('images/logo-pondok.png') }}" width="54" alt="Logo">
                </td>
            @endif
            <td style="vertical-align:middle; text-align:center;">
                <h2>PONDOK PESANTREN AL-MALIKI 2 BAHRUL ULUM JOMBANG</h2>
                <p>NSP: 510035170229 • Jl. K.H. Wahab Hasbulloh Tambakberas RT 03/RW 04, Tambakrejo, Jombang • Rek. Resmi: 0111241767</p>
                <p style="font-weight:bold; color:#111827; margin-top:4px;">LAPORAN BUKU BESAR KAS OPERASIONAL</p>
            </td>
        </tr>
    </table>

    <table class="meta">
        <tr>
            <td><strong>Periode Laporan:</strong> {{ $bukuBesar['tanggal_mulai'] }} s.d. {{ $bukuBesar['tanggal_selesai'] }}</td>
            <td class="text-right"><strong>Tanggal Cetak:</strong> {{ now()->format('d/m/Y H:i') }} WIB</td>
        </tr>
    </table>

    <table class="ledger">
        <thead>
            <tr>
                <th style="width:4%;" class="text-center">No</th>
                <th style="width:9%;">Tanggal</th>
                <th style="width:15%;">Kode Transaksi</th>
                <th style="width:14%;">Kategori</th>
                <th style="width:25%;">Uraian Transaksi</th>
                <th style="width:11%;" class="text-right">Debit (Masuk)</th>
                <th style="width:11%;" class="text-right">Kredit (Keluar)</th>
                <th style="width:11%;" class="text-right">Saldo (Rp)</th>
            </tr>
        </thead>
        <tbody>
            <tr style="background:#f8fafc; font-weight:bold;">
                <td colspan="7">Saldo Awal Kas Sebelum Periode {{ $bukuBesar['tanggal_mulai'] }}</td>
                <td class="text-right">{{ number_format($bukuBesar['saldo_awal'], 0, ',', '.') }}</td>
            </tr>
            @forelse($bukuBesar['baris'] as $i => $item)
                @php $row = $item['model']; @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $row->tanggal_transaksi->format('d/m/Y') }}</td>
                    <td>{{ $row->kode_transaksi }}</td>
                    <td>{{ $row->kategoriKas->kode_kategori }} — {{ $row->kategoriKas->nama_kategori }}</td>
                    <td>{{ $row->uraian }}</td>
                    <td class="text-right">{{ $row->jenis === 'masuk' ? number_format($row->nominal, 0, ',', '.') : '-' }}</td>
                    <td class="text-right">{{ $row->jenis === 'keluar' ? number_format($row->nominal, 0, ',', '.') : '-' }}</td>
                    <td class="text-right fw-bold">{{ number_format($item['saldo_berjalan'], 0, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center">Tidak ada transaksi pada periode ini.</td>
                </tr>
            @endforelse
            <tr class="summary-row">
                <td colspan="5" class="text-right">TOTAL MUTASI & SALDO AKHIR PERIODE</td>
                <td class="text-right">{{ number_format($bukuBesar['total_masuk'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($bukuBesar['total_keluar'], 0, ',', '.') }}</td>
                <td class="text-right">{{ number_format($bukuBesar['saldo_akhir'], 0, ',', '.') }}</td>
            </tr>
        </tbody>
    </table>

    <table class="ttd-table">
        <tr>
            <td style="width:50%;">
                <div>Mengetahui / Mengesahkan,</div>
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