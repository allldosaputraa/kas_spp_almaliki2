<?php

namespace App\Http\Controllers;

use App\Models\KasOperasional;
use App\Models\PembayaranSpp;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $bukuBesar = $this->ambilDataBukuBesar($request);
        $rekapSpp = $this->ambilDataSpp($request);
        $daftarBulan = PembayaranSppController::$daftarBulan;

        return view('laporan.index', compact('bukuBesar', 'rekapSpp', 'daftarBulan'));
    }

    /**
     * Cetak Laporan Buku Besar Kas Operasional (PDF Landscape A4).
     */
    public function bukuBesarPdf(Request $request)
    {
        $bukuBesar = $this->ambilDataBukuBesar($request);

        $pdf = Pdf::loadView('pdf.buku_besar_kas', [
            'bukuBesar' => $bukuBesar,
        ])->setPaper('a4', 'landscape');

        $namaFile = "Buku-Besar-Kas-{$bukuBesar['tanggal_mulai']}-sd-{$bukuBesar['tanggal_selesai']}.pdf";

        return $pdf->stream($namaFile);
    }

    /**
     * Ekspor Buku Besar Kas Operasional ke Excel (Format CSV UTF-8 BOM).
     */
    public function bukuBesarExcel(Request $request): StreamedResponse
    {
        $bukuBesar = $this->ambilDataBukuBesar($request);
        $namaFile = "Buku-Besar-Kas-{$bukuBesar['tanggal_mulai']}-sd-{$bukuBesar['tanggal_selesai']}.csv";

        return response()->streamDownload(function () use ($bukuBesar) {
            $out = fopen('php://output', 'w');
            // UTF-8 BOM agar karakter dan kolom terbaca rapi di Microsoft Excel
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN BUKU BESAR KAS OPERASIONAL — PP AL-MALIKI 2 BAHRUL ULUM JOMBANG']);
            fputcsv($out, ['Periode', "{$bukuBesar['tanggal_mulai']} s.d. {$bukuBesar['tanggal_selesai']}"]);
            fputcsv($out, ['Saldo Awal Periode (Rp)', $bukuBesar['saldo_awal']]);
            fputcsv($out, []);
            fputcsv($out, ['No', 'Tanggal', 'Kode Transaksi', 'Kategori', 'Uraian', 'Kas Masuk (Rp)', 'Kas Keluar (Rp)', 'Saldo Berjalan (Rp)', 'Pencatat']);

            foreach ($bukuBesar['baris'] as $i => $item) {
                $row = $item['model'];
                fputcsv($out, [
                    $i + 1,
                    $row->tanggal_transaksi->format('Y-m-d'),
                    $row->kode_transaksi,
                    ($row->kategoriKas->kode_kategori ?? '-') . ' - ' . ($row->kategoriKas->nama_kategori ?? '-'),
                    $row->uraian,
                    $row->jenis === 'masuk' ? $row->nominal : 0,
                    $row->jenis === 'keluar' ? $row->nominal : 0,
                    $item['saldo_berjalan'],
                    $row->pencatat->name ?? '-',
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['', '', '', '', 'TOTAL PERIODE', $bukuBesar['total_masuk'], $bukuBesar['total_keluar'], $bukuBesar['saldo_akhir'], '']);
            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Cetak Laporan Rekapitulasi & Tunggakan SPP Santri (PDF Portrait A4).
     */
    public function tunggakanSppPdf(Request $request)
    {
        $rekapSpp = $this->ambilDataSpp($request);
        $daftarBulan = PembayaranSppController::$daftarBulan;

        $pdf = Pdf::loadView('pdf.rekap_tunggakan_spp', [
            'rekapSpp' => $rekapSpp,
            'daftarBulan' => $daftarBulan,
        ])->setPaper('a4', 'portrait');

        $namaFile = "Rekap-SPP-{$rekapSpp['tahun']}-Bulan-{$rekapSpp['bulan']}.pdf";

        return $pdf->stream($namaFile);
    }

    /**
     * Ekspor Rekapitulasi & Tunggakan SPP ke Excel (Format CSV UTF-8 BOM).
     */
    public function tunggakanSppExcel(Request $request): StreamedResponse
    {
        $rekapSpp = $this->ambilDataSpp($request);
        $daftarBulan = PembayaranSppController::$daftarBulan;
        $labelBulan = $rekapSpp['bulan'] ? ($daftarBulan[$rekapSpp['bulan']] ?? $rekapSpp['bulan']) : 'Semua Bulan';
        $namaFile = "Rekap-SPP-{$rekapSpp['tahun']}-{$labelBulan}.csv";

        return response()->streamDownload(function () use ($rekapSpp, $daftarBulan, $labelBulan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, ['LAPORAN REKAPITULASI & TUNGGAKAN SPP — PP AL-MALIKI 2 BAHRUL ULUM JOMBANG']);
            fputcsv($out, ['Periode', "{$labelBulan} {$rekapSpp['tahun']}", 'Filter Status', strtoupper($rekapSpp['status_filter'])]);
            fputcsv($out, []);
            fputcsv($out, ['No', 'Kode Kuitansi', 'NIS', 'Nama Santri', 'Kamar', 'No WA Wali', 'Periode', 'Nominal (Rp)', 'Metode', 'Status', 'Tanggal Lunas']);

            foreach ($rekapSpp['data'] as $i => $row) {
                fputcsv($out, [
                    $i + 1,
                    $row->kode_kuitansi,
                    $row->santri->nis ?? '-',
                    $row->santri->nama_santri ?? '-',
                    $row->santri->kamar_asrama ?? '-',
                    $row->santri->no_wa_wali ?? '-',
                    ($daftarBulan[$row->bulan] ?? $row->bulan) . ' ' . $row->tahun,
                    $row->nominal,
                    $row->metode_bayar ? strtoupper($row->metode_bayar) : '-',
                    strtoupper(str_replace('_', ' ', $row->status)),
                    $row->tanggal_bayar ? $row->tanggal_bayar->format('Y-m-d H:i') : '-',
                ]);
            }

            fputcsv($out, []);
            fputcsv($out, ['', '', '', '', '', '', 'TOTAL TAGIHAN', $rekapSpp['total_tagihan'], '', 'LUNAS', $rekapSpp['total_lunas']]);
            fputcsv($out, ['', '', '', '', '', '', 'TOTAL TUNGGAKAN', $rekapSpp['total_tunggakan'], '', 'MENUNGGU VERIF', $rekapSpp['total_verifikasi']]);
            fclose($out);
        }, $namaFile, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Mesin hitung terpusat Buku Besar Kas Operasional (aktif/non-void) lengkap dengan saldo berjalan.
     */
    private function ambilDataBukuBesar(Request $request): array
    {
        $tanggalMulai = $request->input('tanggal_mulai', now()->startOfMonth()->toDateString());
        $tanggalSelesai = $request->input('tanggal_selesai', now()->endOfMonth()->toDateString());

        // Saldo awal = akumulasi seluruh transaksi sah sebelum tanggal_mulai
        $masukSebelum = KasOperasional::where('is_void', false)
            ->where('jenis', 'masuk')
            ->whereDate('tanggal_transaksi', '<', $tanggalMulai)
            ->sum('nominal');

        $keluarSebelum = KasOperasional::where('is_void', false)
            ->where('jenis', 'keluar')
            ->whereDate('tanggal_transaksi', '<', $tanggalMulai)
            ->sum('nominal');

        $saldoAwal = $masukSebelum - $keluarSebelum;

        $transaksi = KasOperasional::with(['kategoriKas', 'pencatat'])
            ->where('is_void', false)
            ->whereDate('tanggal_transaksi', '>=', $tanggalMulai)
            ->whereDate('tanggal_transaksi', '<=', $tanggalSelesai)
            ->orderBy('tanggal_transaksi')
            ->orderBy('id')
            ->get();

        $saldoBerjalan = $saldoAwal;
        $totalMasuk = 0;
        $totalKeluar = 0;
        $baris = [];

        foreach ($transaksi as $row) {
            if ($row->jenis === 'masuk') {
                $saldoBerjalan += $row->nominal;
                $totalMasuk += $row->nominal;
            } else {
                $saldoBerjalan -= $row->nominal;
                $totalKeluar += $row->nominal;
            }

            $baris[] = [
                'model' => $row,
                'saldo_berjalan' => $saldoBerjalan,
            ];
        }

        return [
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
            'saldo_awal' => $saldoAwal,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_akhir' => $saldoBerjalan,
            'baris' => $baris,
        ];
    }

    /**
     * Mesin hitung terpusat Rekapitulasi & Tunggakan SPP.
     */
    private function ambilDataSpp(Request $request): array
    {
        $bulan = $request->input('spp_bulan', date('n'));
        $tahun = (int) $request->input('spp_tahun', date('Y'));
        $statusFilter = $request->input('spp_status', 'tunggakan'); // tunggakan | semua | lunas | menunggu_verifikasi

        $query = PembayaranSpp::with(['santri.tahunAjaran'])
            ->where('is_void', false)
            ->where('tahun', $tahun)
            ->orderBy('bulan')
            ->orderBy('id');

        if (! empty($bulan)) {
            $query->where('bulan', (int) $bulan);
        }

        if ($statusFilter === 'tunggakan') {
            $query->whereIn('status', ['belum_lunas', 'ditolak']);
        } elseif ($statusFilter === 'lunas') {
            $query->where('status', 'lunas');
        } elseif ($statusFilter === 'menunggu_verifikasi') {
            $query->where('status', 'menunggu_verifikasi');
        }

        $data = $query->get();

        return [
            'bulan' => $bulan ? (int) $bulan : null,
            'tahun' => $tahun,
            'status_filter' => $statusFilter,
            'data' => $data,
            'total_tagihan' => $data->sum('nominal'),
            'total_lunas' => $data->where('status', 'lunas')->sum('nominal'),
            'total_verifikasi' => $data->where('status', 'menunggu_verifikasi')->sum('nominal'),
            'total_tunggakan' => $data->whereIn('status', ['belum_lunas', 'ditolak'])->sum('nominal'),
        ];
    }
}