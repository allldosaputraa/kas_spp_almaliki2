<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    public static function record(
        string $namaTabel,
        int $recordId,
        string $aksi,
        ?array $nilaiLama = null,
        ?array $nilaiBaru = null,
        ?string $alasan = null
    ): AuditLog {
        return AuditLog::create([
            'user_id' => Auth::id(),
            'nama_tabel' => $namaTabel,
            'record_id' => $recordId,
            'aksi' => $aksi,
            'nilai_lama' => $nilaiLama,
            'nilai_baru' => $nilaiBaru,
            'alasan' => $alasan,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
        ]);
    }
}