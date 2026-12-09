<?php

namespace App\Jobs;

use App\Models\PembayaranSpp;
use App\Services\WhatsappService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsappJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 10;

    public function __construct(
        public string $nomorWa,
        public string $isiPesan,
        public string $tipePesan,
        public ?int $pembayaranSppId = null,
        public bool $requireBelumLunas = false
    ) {}

    public function handle(WhatsappService $whatsappService): void
    {
        // Validasi ulang (Double-Check / Idempotency) tepat sebelum mengirim pengingat tunggakan
        if ($this->requireBelumLunas && $this->pembayaranSppId) {
            $spp = PembayaranSpp::find($this->pembayaranSppId);

            // Jika sudah tidak ada, di-void, sudah lunas, atau sedang menunggu_verifikasi -> BATALKAN KIRIM
            if (! $spp || $spp->is_void || $spp->status !== 'belum_lunas') {
                return;
            }

            // Cegah pengiriman ganda di hari yang sama (last_reminder_at)
            if ($spp->last_reminder_at && $spp->last_reminder_at->isToday()) {
                return;
            }

            $log = $whatsappService->kirimPesan(
                $this->nomorWa,
                $this->isiPesan,
                $this->tipePesan,
                $this->pembayaranSppId
            );

            if ($log->status_kirim === 'terkirim') {
                $spp->update(['last_reminder_at' => now()]);
            }

            return;
        }

        // Pengiriman pesan reguler (Tagihan Baru, Kuitansi Lunas, Penolakan, Ringkasan Kas Pengasuh)
        $whatsappService->kirimPesan(
            $this->nomorWa,
            $this->isiPesan,
            $this->tipePesan,
            $this->pembayaranSppId
        );
    }
}