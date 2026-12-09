<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class KasOperasional extends Model
{
    protected $table = 'kas_operasional';

    protected $fillable = [
        'kategori_kas_id',
        'pembayaran_spp_id',
        'user_id',
        'kode_transaksi',
        'tanggal_transaksi',
        'jenis',
        'nominal',
        'uraian',
        'bukti_nota_path',
        'is_void',
        'void_reason',
        'voided_by',
        'voided_at',
        'reversal_of_id',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_transaksi' => 'date',
            'nominal' => 'integer',
            'is_void' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function () {
            throw new LogicException(
                'Pelanggaran Audit Kas: Data kas_operasional tidak boleh dihapus permanen (No Hard Delete). Gunakan jurnal koreksi Void/Reversal.'
            );
        });
    }

    public function kategoriKas()
    {
        return $this->belongsTo(KategoriKas::class, 'kategori_kas_id');
    }

    public function pembayaranSpp()
    {
        return $this->belongsTo(PembayaranSpp::class, 'pembayaran_spp_id');
    }

    public function pencatat()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pembatal()
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function transaksiAsal()
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }
}