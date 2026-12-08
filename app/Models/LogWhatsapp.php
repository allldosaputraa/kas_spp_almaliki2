<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LogWhatsapp extends Model
{
    protected $table = 'log_whatsapp';

    protected $fillable = [
        'pembayaran_spp_id',
        'arah_pesan',
        'nomor_wa',
        'tipe_pesan',
        'isi_pesan',
        'status_kirim',
        'response_gateway',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }

    public function pembayaranSpp()
    {
        return $this->belongsTo(PembayaranSpp::class, 'pembayaran_spp_id');
    }
}