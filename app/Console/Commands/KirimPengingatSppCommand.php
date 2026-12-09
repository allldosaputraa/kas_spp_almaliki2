<?php

namespace App\Console\Commands;

use App\Jobs\SendWhatsappJob;
use App\Models\PembayaranSpp;
use App\Services\WhatsappService;
use Illuminate\Console\Command;

class KirimPengingatSppCommand extends Command
{
    protected $signature = 'spp:kirim-pengingat {--bulan= : Bulan tagihan (1-12)} {--tahun= : Tahun tagihan}';

    protected $description = 'Mengirim pengingat tagihan SPP otomatis via Queue Delay 5-10 detik (Filter Anti-Pengingat Ganda)';

    public function handle(): int
    {
        $bulan = (int) ($this->option('bulan') ?: date('n'));
        $tahun = (int) ($this->option('tahun') ?: date('Y'));

        // Filter Ketat: HANYA status = 'belum_lunas', tidak void, dan belum menerima pengingat hari ini
        $daftarTagihan = PembayaranSpp::with('santri')
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->where('status', 'belum_lunas')
            ->where('is_void', false)
            ->where(function ($q) {
                $q->whereNull('last_reminder_at')
                  ->orWhereDate('last_reminder_at', '<', today());
            })
            ->get();

        if ($daftarTagihan->isEmpty()) {
            $this->info("Tidak ada tagihan belum_lunas yang perlu diingatkan untuk periode {$bulan}/{$tahun}.");
            return self::SUCCESS;
        }

        $akumulasiDelay = 0;
        $jumlahMasukAntrean = 0;

        foreach ($daftarTagihan as $spp) {
            if (! $spp->santri || empty($spp->santri->no_wa_wali)) {
                continue;
            }

            $pesan = WhatsappService::templatePengingat($spp);

            SendWhatsappJob::dispatch(
                nomorWa: $spp->santri->no_wa_wali,
                isiPesan: $pesan,
                tipePesan: 'pengingat',
                pembayaranSppId: $spp->id,
                requireBelumLunas: true
            )->delay(now()->addSeconds($akumulasiDelay));

            // Tambah jeda antrean acak 5-10 detik untuk pesan berikutnya (Anti-Ban Meta)
            $akumulasiDelay += random_int(5, 10);
            $jumlahMasukAntrean++;
        }

        $this->info("Berhasil menjadwalkan {$jumlahMasukAntrean} pesan pengingat SPP ke antrean Queue (jeda 5-10 detik/pesan).");

        return self::SUCCESS;
    }
}