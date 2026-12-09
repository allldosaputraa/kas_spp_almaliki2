<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasOperasional;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class AuditRekonsiliasiController extends Controller
{
    public function index(Request $request)
    {
        // Hitung posisi saldo sistem real-time
        $totalKasMasuk = KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal');
        $totalKasKeluar = KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');
        $saldoSistem = $totalKasMasuk - $totalKasKeluar;
        $jumlahTransaksiVoid = KasOperasional::where('is_void', true)->count();

        // Riwayat Berita Acara Rekonsiliasi Tutup Buku oleh Pengasuh
        $riwayatRekonsiliasi = AuditLog::with('user')
            ->where('aksi', 'REKONSILIASI_KAS')
            ->latest('created_at')
            ->take(10)
            ->get();

        // Filter Jejak Audit Permanen (audit_logs)
        $query = AuditLog::with('user')->latest('created_at')->latest('id');

        if ($request->filled('nama_tabel')) {
            $query->where('nama_tabel', $request->nama_tabel);
        }

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('alasan', 'like', "%{$keyword}%")
                  ->orWhere('aksi', 'like', "%{$keyword}%")
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$keyword}%"));
            });
        }

        $auditLogs = $query->paginate(15)->withQueryString();
        $daftarAksi = AuditLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('audit.index', compact(
            'totalKasMasuk',
            'totalKasKeluar',
            'saldoSistem',
            'jumlahTransaksiVoid',
            'riwayatRekonsiliasi',
            'auditLogs',
            'daftarAksi'
        ));
    }

    /**
     * Simpan Berita Acara Rekonsiliasi Kas Tutup Buku (Khusus Pengasuh / Auditor Internal).
     */
    public function storeRekonsiliasi(Request $request)
    {
        $data = $request->validate([
            'periode_label' => ['required', 'string', 'max:50'],
            'uang_fisik_brankas' => ['required', 'integer', 'min:0'],
            'saldo_rekening_bank' => ['required', 'integer', 'min:0'],
            'saldo_settlement_qris' => ['required', 'integer', 'min:0'],
            'catatan_auditor' => ['nullable', 'string', 'max:500'],
        ]);

        $totalMasuk = KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal');
        $totalKeluar = KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');
        $saldoSistem = $totalMasuk - $totalKeluar;

        $totalAktual = $data['uang_fisik_brankas'] + $data['saldo_rekening_bank'] + $data['saldo_settlement_qris'];
        $selisih = abs($saldoSistem - $totalAktual);
        $statusHasil = $selisih === 0 ? 'COCOK (AKURAT Rp 0)' : 'TERDAPAT SELISIH';

        AuditLogService::record(
            'kas_operasional',
            0,
            'REKONSILIASI_KAS',
            ['saldo_sistem' => $saldoSistem],
            [
                'periode' => $data['periode_label'],
                'uang_fisik_brankas' => $data['uang_fisik_brankas'],
                'saldo_rekening_bank_0111241767' => $data['saldo_rekening_bank'],
                'saldo_settlement_qris' => $data['saldo_settlement_qris'],
                'total_saldo_aktual' => $totalAktual,
                'saldo_sistem' => $saldoSistem,
                'selisih_variance' => $selisih,
                'status_rekonsiliasi' => $statusHasil,
            ],
            "Rekonsiliasi Tutup Buku ({$data['periode_label']}) — {$statusHasil}. " . ($data['catatan_auditor'] ?: 'Tanpa catatan tambahan.')
        );

        if ($selisih === 0) {
            return redirect()->route('audit.index')
                ->with('success', "Berita Acara Rekonsiliasi ({$data['periode_label']}) tersimpan! Status: COCOK (Selisih Rp 0).");
        }

        return redirect()->route('audit.index')
            ->with('error', "Berita Acara Rekonsiliasi ({$data['periode_label']}) tersimpan dengan catatan SELISIH sebesar Rp " . number_format($selisih, 0, ',', '.') . '. Harap periksa jejak audit!');
    }
}