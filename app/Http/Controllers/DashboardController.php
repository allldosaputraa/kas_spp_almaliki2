<?php

namespace App\Http\Controllers;

use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Models\TahunAjaran;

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
        $tunggakanSpp = PembayaranSpp::where('status', 'belum_lunas')->where('is_void', false)->count();

        return view('dashboard.index', compact(
            'totalSantriAktif',
            'totalGolonganAktif',
            'totalKategoriKas',
            'totalKasMasuk',
            'totalKasKeluar',
            'saldoKas',
            'menungguVerifikasi',
            'tunggakanSpp'
        ));
    }
}