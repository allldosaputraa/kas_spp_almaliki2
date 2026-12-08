<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajaran';

    protected $fillable = [
        'tahun',
        'nama_golongan',
        'nominal_spp',
        'is_aktif',
    ];

    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'nominal_spp' => 'integer',
        ];
    }

    public function santri()
    {
        return $this->hasMany(Santri::class, 'tahun_ajaran_id');
    }
}