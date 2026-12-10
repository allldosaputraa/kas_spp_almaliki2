<?php

namespace App\Services;

use App\Http\Controllers\PembayaranSppController;
use App\Models\LogWhatsapp;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use Illuminate\Support\Facades\Http;
use Throwable;

class WhatsappService
{
    /**
     * Normalisasi nomor WhatsApp ke format internasional 628...
     */
    public static function formatNomorWa(string $nomor): string
    {
        $clean = preg_replace('/[^0-9]/', '', $nomor) ?? '';

        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        }

        if (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }

        return $clean;
    }

    /**
     * Bangun URL publik berbasis APP_URL (.env) agar link di WA selalu berupa HTTPS publik (bukan 127.0.0.1).
     */
    public static function publicUrl(string $path): string
    {
        $baseUrl = rtrim((string) config('app.url', 'http://127.0.0.1:8000'), '/');

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * Kirim pesan WhatsApp keluar (Outbound REST API Fonnte atau Mode Simulasi) dan catat ke log_whatsapp.
     */
    public function kirimPesan(
        string $nomorWa,
        string $isiPesan,
        string $tipePesan,
        ?int $pembayaranSppId = null
    ): LogWhatsapp {
        $target = self::formatNomorWa($nomorWa);
        $isSimulation = (bool) config('services.fonnte.simulation', true);
        $token = (string) config('services.fonnte.token', '');
        $apiUrl = (string) config('services.fonnte.api_url', 'https://api.fonnte.com/send');

        $log = LogWhatsapp::create([
            'pembayaran_spp_id' => $pembayaranSppId,
            'arah_pesan' => 'outbound',
            'nomor_wa' => $target,
            'tipe_pesan' => $tipePesan,
            'isi_pesan' => $isiPesan,
            'status_kirim' => 'pending',
        ]);

        if ($isSimulation || empty($token)) {
            $log->update([
                'status_kirim' => 'terkirim',
                'response_gateway' => json_encode([
                    'status' => true,
                    'mode' => 'SIMULASI_LOKAL',
                    'target' => $target,
                    'detail' => 'Terkirim dalam mode simulasi.',
                ], JSON_UNESCAPED_UNICODE),
                'sent_at' => now(),
            ]);

            return $log;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => $token,
            ])
                ->when(app()->isLocal(), fn ($http) => $http->withoutVerifying())
                ->timeout(20)
                ->post($apiUrl, [
                    'target' => $target,
                    'message' => $isiPesan,
                    'countryCode' => '62',
                ]);

            $body = $response->body();
            $json = $response->json();
            $berhasil = $response->successful() && (bool) ($json['status'] ?? false);

            $log->update([
                'status_kirim' => $berhasil ? 'terkirim' : 'gagal',
                'response_gateway' => $body,
                'sent_at' => $berhasil ? now() : null,
            ]);
        } catch (Throwable $e) {
            $log->update([
                'status_kirim' => 'gagal',
                'response_gateway' => 'Exception: ' . $e->getMessage(),
            ]);
        }

        return $log;
    }

    /**
     * Proses pesan masuk dari Webhook (Inbound Messaging: CEK SPP / RIWAYAT) dan balas otomatis.
     */
    public function prosesPesanMasuk(string $senderRaw, string $pesanRaw, ?array $rawPayload = null): array
    {
        $sender = self::formatNomorWa($senderRaw);
        $pesanBersih = trim($pesanRaw);
        $kataKunci = strtoupper($pesanBersih);

        LogWhatsapp::create([
            'arah_pesan' => 'inbound',
            'nomor_wa' => $sender,
            'tipe_pesan' => 'webhook_masuk',
            'isi_pesan' => $pesanBersih,
            'status_kirim' => 'diterima',
            'response_gateway' => $rawPayload ? json_encode($rawPayload, JSON_UNESCAPED_UNICODE) : 'Simulated Webhook',
            'sent_at' => now(),
        ]);

        $perintahValid = str_contains($kataKunci, 'CEK SPP')
            || str_contains($kataKunci, 'RIWAYAT')
            || str_contains($kataKunci, 'TAGIHAN')
            || $kataKunci === 'INFO';

        if (! $perintahValid) {
            return [
                'matched' => false,
                'reply' => null,
                'message' => 'Pesan bukan kata kunci perintah (CEK SPP / RIWAYAT), diabaikan.',
            ];
        }

        $daftarSantri = Santri::with(['tahunAjaran', 'pembayaranSpp' => function ($q) {
            $q->where('is_void', false)->orderByDesc('tahun')->orderByDesc('bulan');
        }])->where('no_wa_wali', $sender)->get();

        if ($daftarSantri->isEmpty()) {
            $balasan = "Assalamu'alaikum Wr. Wb.\n\n"
                . "Mohon maaf, nomor WhatsApp ({$sender}) belum terdaftar sebagai Wali Santri di *PP Al-Maliki 2 Bahrul Ulum*.\n"
                . "Silakan hubungi Bendahara Pondok untuk pembaruan nomor WhatsApp Anda.";

            $this->kirimPesan($sender, $balasan, 'cek_spp');

            return [
                'matched' => true,
                'found' => false,
                'reply' => $balasan,
            ];
        }

        $daftarBulan = PembayaranSppController::$daftarBulan;
        $baris = [
            "Assalamu'alaikum Wr. Wb.",
            "*LAPORAN RIWAYAT SPP SANTRI*",
            "Pondok Pesantren Al-Maliki 2 Bahrul Ulum",
            "--------------------------------",
        ];

        $sppTerakhirId = null;

        foreach ($daftarSantri as $santri) {
            $baris[] = "Nama Santri : *{$santri->nama_santri}*";
            $baris[] = "NIS / Kamar : {$santri->nis} / {$santri->kamar_asrama}";

            $riwayat = $santri->pembayaranSpp->take(12);
            if ($riwayat->isEmpty()) {
                $baris[] = "_Belum ada catatan tagihan SPP._";
            } else {
                $sppTerbaru = $riwayat->first();
                $sppTerakhirId = $sppTerbaru->id;
                $totalTunggakan = 0;

                foreach ($riwayat as $row) {
                    $bln = $daftarBulan[$row->bulan] ?? $row->bulan;
                    $nom = number_format($row->nominal, 0, ',', '.');
                    $statusTeks = match ($row->status) {
                        'lunas' => 'LUNAS (' . ($row->tanggal_bayar?->format('d/m/Y') ?? '-') . ')',
                        'menunggu_verifikasi' => 'MENUNGGU VERIFIKASI',
                        'ditolak' => 'BUKTI DITOLAK',
                        default => 'BELUM LUNAS',
                    };

                    if (in_array($row->status, ['belum_lunas', 'ditolak'], true)) {
                        $totalTunggakan += $row->nominal;
                    }

                    $baris[] = "• {$bln} {$row->tahun} — Rp {$nom} : *{$statusTeks}*";
                }

                $baris[] = "Total Tunggakan : *Rp " . number_format($totalTunggakan, 0, ',', '.') . "*";
                $baris[] = "Arsip Lengkap & Unduh Rekap PDF (Tanpa Login):";
                $baris[] = self::publicUrl('/wali/tagihan/' . $sppTerbaru->magic_token);
            }
            $baris[] = "--------------------------------";
        }

        $baris[] = "Balas *CEK SPP* atau *RIWAYAT* kapan saja untuk mengecek status terbaru.";
        $baris[] = "Wassalamu'alaikum Wr. Wb.";

        $balasan = implode("\n", $baris);
        $this->kirimPesan($sender, $balasan, 'cek_spp', $sppTerakhirId);

        return [
            'matched' => true,
            'found' => true,
            'reply' => $balasan,
        ];
    }

    // =========================================================================
    // TEMPLAT PESAN RESMI PP AL-MALIKI 2 BAHRUL ULUM JOMBANG
    // =========================================================================

    public static function templateTagihan(PembayaranSpp $spp): string
    {
        $spp->loadMissing('santri');
        $bulan = PembayaranSppController::$daftarBulan[$spp->bulan] ?? $spp->bulan;
        $nominal = number_format($spp->nominal, 0, ',', '.');
        $magicUrl = self::publicUrl('/wali/tagihan/' . $spp->magic_token);

        return "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. Bapak/Ibu *{$spp->santri->nama_wali}*,\n\n"
            . "Berikut pemberitahuan *Tagihan SPP (Syahriyah)* PP Al-Maliki 2 Bahrul Ulum:\n"
            . "• Santri : *{$spp->santri->nama_santri}* (NIS: {$spp->santri->nis})\n"
            . "• Periode : *{$bulan} {$spp->tahun}*\n"
            . "• Nominal : *Rp {$nominal}*\n"
            . "• No. Tagihan : {$spp->kode_kuitansi}\n\n"
            . "Pembayaran dapat dilakukan via:\n"
            . "1. Transfer Rekening Resmi Pondok: *0111241767*\n"
            . "2. QRIS Statis Yayasan PP Al-Maliki 2\n"
            . "3. Tunai di Kantor Bendahara\n\n"
            . "Klik tautan resmi berikut (tanpa login) untuk melihat QRIS, unggah bukti bayar, & riwayat SPP:\n"
            . "{$magicUrl}\n\n"
            . "Atau balas *CEK SPP* untuk melihat rekap bulan sebelumnya.\n"
            . "Wassalamu'alaikum Wr. Wb.";
    }

    public static function templatePengingat(PembayaranSpp $spp): string
    {
        $spp->loadMissing('santri');
        $bulan = PembayaranSppController::$daftarBulan[$spp->bulan] ?? $spp->bulan;
        $nominal = number_format($spp->nominal, 0, ',', '.');
        $magicUrl = self::publicUrl('/wali/tagihan/' . $spp->magic_token);

        return "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. Bapak/Ibu *{$spp->santri->nama_wali}*,\n\n"
            . "Mengingatkan dengan hormat bahwa tagihan SPP ananda *{$spp->santri->nama_santri}* "
            . "periode *{$bulan} {$spp->tahun}* sebesar *Rp {$nominal}* saat ini masih tercatat *BELUM LUNAS*.\n\n"
            . "Apabila sudah melakukan transfer ke Rekening Pondok *0111241767* atau QRIS, silakan unggah bukti pembayaran melalui tautan berikut (tanpa login):\n"
            . "{$magicUrl}\n\n"
            . "_Pesan ini dikirim otomatis oleh sistem PP Al-Maliki 2. Jika sudah melunasi di loket, abaikan pesan ini._\n"
            . "Wassalamu'alaikum Wr. Wb.";
    }

    public static function templateKuitansiLunas(PembayaranSpp $spp): string
    {
        $spp->loadMissing('santri');
        $bulan = PembayaranSppController::$daftarBulan[$spp->bulan] ?? $spp->bulan;
        $nominal = number_format($spp->nominal, 0, ',', '.');
        $pdfUrl = self::publicUrl('/wali/kuitansi/' . $spp->magic_token . '/pdf');
        $portalUrl = self::publicUrl('/wali/tagihan/' . $spp->magic_token);

        return "Assalamu'alaikum Wr. Wb.\n"
            . "Alhamdulillah, pembayaran SPP telah kami terima dan berstatus *SAH / LUNAS*:\n\n"
            . "• No. Kuitansi : *{$spp->kode_kuitansi}*\n"
            . "• Santri : *{$spp->santri->nama_santri}* ({$spp->santri->nis})\n"
            . "• Periode : *{$bulan} {$spp->tahun}*\n"
            . "• Nominal : *Rp {$nominal}*\n"
            . "• Metode : " . strtoupper((string) $spp->metode_bayar) . "\n"
            . "• Tanggal Lunas : " . ($spp->tanggal_bayar?->format('d/m/Y H:i') ?? now()->format('d/m/Y H:i')) . " WIB\n\n"
            . "Unduh *E-Kuitansi Resmi PDF ber-QR Code*:\n{$pdfUrl}\n\n"
            . "Lihat riwayat SPP lengkap:\n{$portalUrl}\n\n"
            . "Jazakumullahu khairan katsiran.\n"
            . "Bendahara PP Al-Maliki 2 Bahrul Ulum";
    }

    public static function templateBuktiDitolak(PembayaranSpp $spp): string
    {
        $spp->loadMissing('santri');
        $bulan = PembayaranSppController::$daftarBulan[$spp->bulan] ?? $spp->bulan;
        $magicUrl = self::publicUrl('/wali/tagihan/' . $spp->magic_token);

        return "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. Bapak/Ibu *{$spp->santri->nama_wali}*,\n\n"
            . "Mohon maaf, bukti pembayaran SPP ananda *{$spp->santri->nama_santri}* periode *{$bulan} {$spp->tahun}* "
            . "belum dapat disetujui oleh Bendahara.\n"
            . "• Alasan : *{$spp->catatan_verifikasi}*\n\n"
            . "Silakan unggah ulang bukti transfer/QRIS yang sesuai melalui tautan berikut:\n"
            . "{$magicUrl}\n\n"
            . "Terima kasih atas perhatiannya.";
    }

    public static function templateRingkasanKasPengasuh(
        int $totalMasuk,
        int $totalKeluar,
        int $saldoAkhir,
        int $jumlahTunggakan,
        int $nominalTunggakan,
        int $menungguVerifikasi
    ): string {
        $dashboardUrl = self::publicUrl('/dashboard');

        return "Assalamu'alaikum Wr. Wb.\n"
            . "Yth. *Pengasuh PP Al-Maliki 2 Bahrul Ulum*,\n\n"
            . "Berikut *Laporan Ringkas Posisi Kas & SPP* per *" . now()->format('d/m/Y H:i') . " WIB*:\n"
            . "--------------------------------\n"
            . "• Total Kas Masuk : *Rp " . number_format($totalMasuk, 0, ',', '.') . "*\n"
            . "• Total Kas Keluar : *Rp " . number_format($totalKeluar, 0, ',', '.') . "*\n"
            . "• *Saldo Kas Akhir : Rp " . number_format($saldoAkhir, 0, ',', '.') . "*\n"
            . "--------------------------------\n"
            . "• Tunggakan SPP Aktif : {$jumlahTunggakan} tagihan (Rp " . number_format($nominalTunggakan, 0, ',', '.') . ")\n"
            . "• Antrean Verifikasi : {$menungguVerifikasi} tagihan\n\n"
            . "Rincian Buku Kas, Bukti Nota, dan Jejak Audit lengkap dapat dipantau pada Dasbor Eksekutif Pengasuh:\n"
            . "{$dashboardUrl}\n\n"
            . "Wassalamu'alaikum Wr. Wb.";
    }
}