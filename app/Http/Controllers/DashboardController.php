<?php

namespace App\Http\Controllers;

use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Models\TahunAjaran;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalSantriAktif = Santri::where('status_santri', 'aktif')->count();
        $totalGolonganAktif = TahunAjaran::where('is_aktif', true)->count();
        $totalKategoriKas = KategoriKas::count();

        $totalKasMasuk = KasOperasional::where('jenis', 'masuk')->where('is_void', false)->sum('nominal');
        $totalKasKeluar = KasOperasional::where('jenis', 'keluar')->where('is_void', false)->sum('nominal');
        $saldoKas = $totalKasMasuk - $totalKasKeluar;

        $menungguVerifikasi = PembayaranSpp::where('status', 'menunggu_verifikasi')->where('is_void', false)->count();
        $tunggakanSpp = PembayaranSpp::whereIn('status', ['belum_lunas', 'ditolak'])->where('is_void', false)->count();

        // Data Grafik Arus Kas 6 Bulan Terakhir
        $daftarBulan = PembayaranSppController::$daftarBulan;
        $chartLabels = [];
        $chartMasuk = [];
        $chartKeluar = [];

        for ($i = 5; $i >= 0; $i--) {
            $dt = Carbon::now()->subMonths($i);
            $bln = (int) $dt->format('n');
            $thn = (int) $dt->format('Y');

            $chartLabels[] = ($daftarBulan[$bln] ?? $bln) . ' ' . $thn;
            $chartMasuk[] = (int) KasOperasional::where('is_void', false)
                ->where('jenis', 'masuk')
                ->whereMonth('tanggal_transaksi', $bln)
                ->whereYear('tanggal_transaksi', $thn)
                ->sum('nominal');
            $chartKeluar[] = (int) KasOperasional::where('is_void', false)
                ->where('jenis', 'keluar')
                ->whereMonth('tanggal_transaksi', $bln)
                ->whereYear('tanggal_transaksi', $thn)
                ->sum('nominal');
        }

        $transaksiTerbaru = KasOperasional::with(['kategoriKas', 'pencatat'])
            ->where('is_void', false)
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->take(5)
            ->get();

        $antreanSpp = PembayaranSpp::with('santri')
            ->where('status', 'menunggu_verifikasi')
            ->where('is_void', false)
            ->latest('uploaded_at')
            ->take(5)
            ->get();

        return view('dashboard.index', compact(
            'totalSantriAktif',
            'totalGolonganAktif',
            'totalKategoriKas',
            'totalKasMasuk',
            'totalKasKeluar',
            'saldoKas',
            'menungguVerifikasi',
            'tunggakanSpp',
            'chartLabels',
            'chartMasuk',
            'chartKeluar',
            'transaksiTerbaru',
            'antreanSpp',
            'daftarBulan'
        ));
    }
}