<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KategoriKas extends Model
{
    protected $table = 'kategori_kas';

    protected $fillable = [
        'kode_kategori',
        'nama_kategori',
        'jenis',
        'keterangan',
    ];

    public function kasOperasional()
    {
        return $this->hasMany(KasOperasional::class, 'kategori_kas_id');
    }
}