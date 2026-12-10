<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\KasOperasional;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditRekonsiliasiController extends Controller
{
    public function index(Request $request)
    {
        $totalMasuk = (int) KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal');
        $totalKeluar = (int) KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');
        $saldoSistem = $totalMasuk - $totalKeluar;

        $riwayatRekonsiliasi = AuditLog::with('user')
            ->where('aksi', 'REKONSILIASI_KAS')
            ->latest()
            ->take(10)
            ->get();

        $query = AuditLog::with('user')->latest();

        if ($request->filled('aksi')) {
            $query->where('aksi', $request->aksi);
        }

        if ($request->filled('tabel')) {
            $query->where('nama_tabel', $request->tabel);
        }

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->where(function ($q) use ($keyword) {
                $q->where('alasan', 'like', "%{$keyword}%")
                  ->orWhere('aksi', 'like', "%{$keyword}%")
                  ->orWhere('nama_tabel', 'like', "%{$keyword}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();

        $aksiList = AuditLog::select('aksi')->distinct()->orderBy('aksi')->pluck('aksi');

        return view('audit.index', compact(
            'totalMasuk',
            'totalKeluar',
            'saldoSistem',
            'riwayatRekonsiliasi',
            'logs',
            'aksiList'
        ));
    }

    public function storeRekonsiliasi(Request $request)
    {
        $data = $request->validate([
            'periode' => ['required', 'string', 'max:100'],
            'uang_fisik' => ['required', 'integer', 'min:0'],
            'saldo_bank' => ['required', 'integer', 'min:0'],
            'saldo_qris' => ['required', 'integer', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $totalMasuk = (int) KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal');
        $totalKeluar = (int) KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');
        $saldoSistem = $totalMasuk - $totalKeluar;

        $totalAktual = (int) $data['uang_fisik'] + (int) $data['saldo_bank'] + (int) $data['saldo_qris'];
        $selisih = $totalAktual - $saldoSistem;
        $statusLabel = $selisih === 0 ? 'COCOK (AKURAT Rp 0)' : 'TERDAPAT SELISIH (Rp ' . number_format($selisih, 0, ',', '.') . ')';

        AuditLog::create([
            'user_id' => Auth::id(),
            'nama_tabel' => 'kas_operasional',
            'record_id' => 0,
            'aksi' => 'REKONSILIASI_KAS',
            'nilai_lama' => [
                'saldo_sistem' => $saldoSistem,
            ],
            'nilai_baru' => [
                'periode' => $data['periode'],
                'uang_fisik_brankas' => (int) $data['uang_fisik'],
                'saldo_rekening_bank_0111241767' => (int) $data['saldo_bank'],
                'saldo_settlement_qris' => (int) $data['saldo_qris'],
                'total_saldo_aktual' => $totalAktual,
                'saldo_sistem' => $saldoSistem,
                'selisih_variance' => $selisih,
                'status_rekonsiliasi' => $statusLabel,
            ],
            'alasan' => "Rekonsiliasi Tutup Buku ({$data['periode']}) — {$statusLabel}." . (! empty($data['catatan']) ? ' Catatan: ' . $data['catatan'] : ''),
            'ip_address' => $request->ip(),
        ]);

        return redirect()->route('audit.index')
            ->with('success', "Berita Acara Rekonsiliasi Tutup Buku ({$data['periode']}) berhasil disahkan & dikunci permanen dengan status: {$statusLabel}.");
    }
}