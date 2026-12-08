<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Santri extends Model
{
    protected $table = 'santri';

    protected $fillable = [
        'tahun_ajaran_id',
        'nis',
        'nama_santri',
        'kamar_asrama',
        'nama_wali',
        'no_wa_wali',
        'status_santri',
    ];

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function pembayaranSpp()
    {
        return $this->hasMany(PembayaranSpp::class, 'santri_id');
    }
}