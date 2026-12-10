<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Models\LogWhatsapp;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $bulanIni = (int) now()->format('n');
        $tahunIni = (int) now()->format('Y');
        $daftarBulan = PembayaranSppController::$daftarBulan;
        $labelBulanIni = ($daftarBulan[$bulanIni] ?? $bulanIni) . ' ' . $tahunIni;

        // 1. Metrik Master & Kas Operasional
        $totalSantriAktif = Santri::where('status_santri', 'aktif')->count();
        $totalGolonganAktif = TahunAjaran::where('is_aktif', true)->count();
        $totalKategoriKas = KategoriKas::count();

        $totalKasMasuk = (int) KasOperasional::where('jenis', 'masuk')->where('is_void', false)->sum('nominal');
        $totalKasKeluar = (int) KasOperasional::where('jenis', 'keluar')->where('is_void', false)->sum('nominal');
        $saldoKas = $totalKasMasuk - $totalKasKeluar;

        // 2. Metrik KPI SPP (Bento Baris Atas)
        $pemasukanSppBulanIni = (int) PembayaranSpp::where('is_void', false)
            ->where('status', 'lunas')
            ->where('bulan', $bulanIni)
            ->where('tahun', $tahunIni)
            ->sum('nominal');

        $jumlahSppLunasBulanIni = PembayaranSpp::where('is_void', false)
            ->where('status', 'lunas')
            ->where('bulan', $bulanIni)
            ->where('tahun', $tahunIni)
            ->count();

        $tunggakanSpp = PembayaranSpp::whereIn('status', ['belum_lunas', 'ditolak'])
            ->where('is_void', false)
            ->count();

        $nominalTunggakanAktif = (int) PembayaranSpp::whereIn('status', ['belum_lunas', 'ditolak'])
            ->where('is_void', false)
            ->sum('nominal');

        $menungguVerifikasi = PembayaranSpp::where('status', 'menunggu_verifikasi')
            ->where('is_void', false)
            ->count();

        $nominalMenungguVerifikasi = (int) PembayaranSpp::where('status', 'menunggu_verifikasi')
            ->where('is_void', false)
            ->sum('nominal');

        // 3. Data Grafik Arus Kas 6 Bulan Terakhir
        $chartLabels = [];
        $chartMasuk = [];
        $chartKeluar = [];

        for ($i = 5; $i >= 0; $i--) {
            $dt = Carbon::now()->subMonthsNoOverflow($i);
            $bln = (int) $dt->format('n');
            $thn = (int) $dt->format('Y');

            $chartLabels[] = substr($daftarBulan[$bln] ?? (string) $bln, 0, 3) . ' ' . $thn;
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

        // 4. Status Tutup Buku (Rekonsiliasi Terakhir) & Ringkasan WhatsApp Gateway
        $rekonsiliasiTerakhir = AuditLog::where('aksi', 'REKONSILIASI_KAS')
            ->latest()
            ->first();

        $auditorRekonsiliasi = $rekonsiliasiTerakhir?->user_id
            ? User::find($rekonsiliasiTerakhir->user_id)
            : null;

        $waRingkasan = [
            'terkirim' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'terkirim')->count(),
            'pending' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'pending')->count(),
            'gagal' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'gagal')->count(),
            'inbound' => LogWhatsapp::where('arah_pesan', 'inbound')->count(),
            'is_simulation' => (bool) config('services.fonnte.simulation', true),
            'has_token' => filled(config('services.fonnte.token')),
            'terakhir' => LogWhatsapp::latest()->first(),
        ];

        // 5. Tabel 5 Transaksi SPP Terbaru (dengan prioritas antrean verifikasi & pembaruan terkini)
        $sppTerbaru = PembayaranSpp::with(['santri', 'verifikator'])
            ->where('is_void', false)
            ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
            ->latest('updated_at')
            ->take(5)
            ->get();

        // Deteksi hash duplikat jika ada pada 5 transaksi terbaru
        $hashes = $sppTerbaru->pluck('file_hash')->filter()->unique()->values();
        $duplicateHashes = [];
        if ($hashes->isNotEmpty()) {
            $duplicateHashes = PembayaranSpp::select('file_hash')
                ->whereIn('file_hash', $hashes)
                ->groupBy('file_hash')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('file_hash')
                ->all();
        }

        // Variabel kompatibilitas lama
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
            'labelBulanIni',
            'totalSantriAktif',
            'totalGolonganAktif',
            'totalKategoriKas',
            'totalKasMasuk',
            'totalKasKeluar',
            'saldoKas',
            'pemasukanSppBulanIni',
            'jumlahSppLunasBulanIni',
            'menungguVerifikasi',
            'nominalMenungguVerifikasi',
            'tunggakanSpp',
            'nominalTunggakanAktif',
            'chartLabels',
            'chartMasuk',
            'chartKeluar',
            'rekonsiliasiTerakhir',
            'auditorRekonsiliasi',
            'waRingkasan',
            'sppTerbaru',
            'duplicateHashes',
            'transaksiTerbaru',
            'antreanSpp',
            'daftarBulan'
        ));
    }
}