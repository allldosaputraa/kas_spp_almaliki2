<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id',
        'nama_tabel',
        'record_id',
        'aksi',
        'nilai_lama',
        'nilai_baru',
        'alasan',
        'ip_address',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'nilai_lama' => 'array',
            'nilai_baru' => 'array',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('Pelanggaran Keamanan: Rekaman audit_logs bersifat permanen (immutable) dan tidak dapat diubah.');
        });

        static::deleting(function () {
            throw new LogicException('Pelanggaran Keamanan: Rekaman audit_logs bersifat permanen (immutable) dan tidak dapat dihapus.');
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}