<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class PembayaranSpp extends Model
{
    protected $table = 'pembayaran_spp';

    protected $fillable = [
        'santri_id',
        'kode_kuitansi',
        'bulan',
        'tahun',
        'nominal',
        'status',
        'metode_bayar',
        'last_reminder_at',
        'magic_token',
        'qr_hash',
        'bukti_bayar_path',
        'file_hash',
        'upload_ip',
        'uploaded_at',
        'catatan_verifikasi',
        'verified_by',
        'tanggal_bayar',
        'is_void',
        'void_reason',
        'voided_by',
        'voided_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'integer',
            'is_void' => 'boolean',
            'last_reminder_at' => 'datetime',
            'uploaded_at' => 'datetime',
            'tanggal_bayar' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException(
                'Pelanggaran Audit Kas: Data pembayaran_spp tidak boleh dihapus permanen (No Hard Delete). Gunakan mekanisme Void/Reversal.'
            );
        });
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class, 'santri_id');
    }

    public function verifikator()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function pembatal()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function kasOperasional()
    {
        return $this->hasOne(KasOperasional::class, 'pembayaran_spp_id');
    }

    public function logWhatsapp()
    {
        return $this->hasMany(LogWhatsapp::class, 'pembayaran_spp_id');
    }
}