<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsappJob;
use App\Models\KasOperasional;
use App\Models\LogWhatsapp;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Models\User;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;

class WhatsappController extends Controller
{
    public function index(Request $request)
    {
        $query = LogWhatsapp::with('pembayaranSpp.santri')->latest();

        if ($request->filled('arah')) {
            $query->where('arah_pesan', $request->arah);
        }

        if ($request->filled('status')) {
            $query->where('status_kirim', $request->status);
        }

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('nomor_wa', 'like', "%{$keyword}%")
                  ->orWhere('isi_pesan', 'like', "%{$keyword}%")
                  ->orWhere('tipe_pesan', 'like', "%{$keyword}%");
            });
        }

        $logs = $query->paginate(15)->withQueryString();

        $statistik = [
            'terkirim' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'terkirim')->count(),
            'pending' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'pending')->count(),
            'gagal' => LogWhatsapp::where('arah_pesan', 'outbound')->where('status_kirim', 'gagal')->count(),
            'inbound' => LogWhatsapp::where('arah_pesan', 'inbound')->count(),
            'is_simulation' => (bool) config('services.fonnte.simulation', true),
            'has_token' => filled(config('services.fonnte.token')),
        ];

        $pengasuhList = User::where('role', 'pengasuh')->get();
        $contohWaWali = Santri::where('status_santri', 'aktif')->whereNotNull('no_wa_wali')->value('no_wa_wali')
            ?: ($pengasuhList->first()->no_wa ?? '6281200000001');

        return view('whatsapp.index', compact('logs', 'statistik', 'pengasuhList', 'contohWaWali'));
    }

    /**
     * Kirim notifikasi tagihan / pengingat untuk 1 santri ke antrean Queue.
     */
    public function kirimTagihanSatuan(PembayaranSpp $pembayaranSpp)
    {
        $pembayaranSpp->loadMissing('santri');

        if ($pembayaranSpp->is_void) {
            return back()->with('error', 'Tagihan berstatus VOID tidak dapat dikirimkan notifikasi.');
        }

        if ($pembayaranSpp->status === 'lunas') {
            $pesan = WhatsappService::templateKuitansiLunas($pembayaranSpp);
            $tipe = 'kuitansi';
            $requireBelumLunas = false;
        } else {
            $pesan = WhatsappService::templateTagihan($pembayaranSpp);
            $tipe = 'tagihan';
            $requireBelumLunas = false;
        }

        SendWhatsappJob::dispatch(
            nomorWa: $pembayaranSpp->santri->no_wa_wali,
            isiPesan: $pesan,
            tipePesan: $tipe,
            pembayaranSppId: $pembayaranSpp->id,
            requireBelumLunas: $requireBelumLunas
        );

        return back()->with('success', "Pesan WhatsApp ({$tipe}) untuk {$pembayaranSpp->santri->nama_santri} telah dimasukkan ke antrean pengiriman.");
    }

    /**
     * Jalankan perintah pengingat massal (filter belum_lunas + jeda 5-10 detik) secara manual dari dashboard.
     */
    public function jalankanPengingatMassal(Request $request)
    {
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));

        Artisan::call('spp:kirim-pengingat', [
            '--bulan' => $bulan,
            '--tahun' => $tahun,
        ]);

        $output = trim(Artisan::output());

        return back()->with('success', $output ?: 'Proses penjadwalan pengingat massal selesai.');
    }

    /**
     * Kirim Ringkasan Posisi Kas & Tunggakan SPP ke WhatsApp Pengasuh.
     */
    public function kirimRingkasanPengasuh(Request $request)
    {
        $pengasuh = User::where('role', 'pengasuh')->first();
        $nomorTujuan = $request->input('no_wa') ?: ($pengasuh->no_wa ?? '');

        if (empty($nomorTujuan)) {
            return back()->with('error', 'Nomor WhatsApp Pengasuh belum diatur.');
        }

        $totalMasuk = KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal');
        $totalKeluar = KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');
        $saldoAkhir = $totalMasuk - $totalKeluar;

        $jumlahTunggakan = PembayaranSpp::whereIn('status', ['belum_lunas', 'ditolak'])->where('is_void', false)->count();
        $nominalTunggakan = PembayaranSpp::whereIn('status', ['belum_lunas', 'ditolak'])->where('is_void', false)->sum('nominal');
        $menungguVerifikasi = PembayaranSpp::where('status', 'menunggu_verifikasi')->where('is_void', false)->count();

        $pesan = WhatsappService::templateRingkasanKasPengasuh(
            $totalMasuk,
            $totalKeluar,
            $saldoAkhir,
            $jumlahTunggakan,
            $nominalTunggakan,
            $menungguVerifikasi
        );

        SendWhatsappJob::dispatch(
            nomorWa: $nomorTujuan,
            isiPesan: $pesan,
            tipePesan: 'ringkasan_pengasuh'
        );

        return back()->with('success', 'Laporan ringkas kas & tunggakan SPP telah dijadwalkan ke WhatsApp Pengasuh (' . WhatsappService::formatNomorWa($nomorTujuan) . ').');
    }

    /**
     * Simulator Pengujian Webhook Lokal dari dalam Dashboard.
     */
    public function simulasiWebhook(Request $request, WhatsappService $whatsappService)
    {
        $data = $request->validate([
            'sender' => ['required', 'string', 'max:20'],
            'message' => ['required', 'string', 'max:200'],
        ]);

        $hasil = $whatsappService->prosesPesanMasuk($data['sender'], $data['message'], [
            'source' => 'Dashboard Simulator',
            'triggered_by' => Auth::user()?->username,
        ]);

        if (! ($hasil['matched'] ?? false)) {
            return back()->with('error', 'Pesan masuk dicatat di log, namun diabaikan karena bukan kata kunci CEK SPP atau RIWAYAT.');
        }

        return back()->with('success', 'Simulasi Webhook berhasil! Sistem otomatis membalas riwayat SPP ke nomor ' . WhatsappService::formatNomorWa($data['sender']) . '. Lihat detailnya pada tabel log di bawah.');
    }

    /**
     * Endpoint Resmi Inbound Webhook WhatsApp Gateway (POST /api/webhook/whatsapp).
     * Kompatibel dengan payload JSON/Form Fonnte maupun Wablas.
     */
    public function webhook(Request $request, WhatsappService $whatsappService)
    {
        $sender = $request->input('sender')
            ?? $request->input('phone')
            ?? $request->input('from')
            ?? '';

        $message = $request->input('message')
            ?? $request->input('text')
            ?? '';

        if (empty($sender) || empty($message)) {
            return response()->json([
                'status' => false,
                'message' => 'Parameter sender/phone dan message/text wajib dikirim.',
            ], 422);
        }

        $hasil = $whatsappService->prosesPesanMasuk((string) $sender, (string) $message, $request->all());

        return response()->json([
            'status' => true,
            'data' => $hasil,
        ]);
    }
}