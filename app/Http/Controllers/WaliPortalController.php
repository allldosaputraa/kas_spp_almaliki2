<?php

namespace App\Http\Controllers;

use App\Models\PembayaranSpp;
use App\Services\AuditLogService;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class WaliPortalController extends Controller
{
    /**
     * Halaman Portal Wali Santri tanpa login via Magic Link (/wali/tagihan/{magic_token}).
     */
    public function tagihan(string $magicToken)
    {
        $tagihan = PembayaranSpp::with(['santri.tahunAjaran', 'verifikator'])
            ->where('magic_token', $magicToken)
            ->firstOrFail();

        $riwayatSpp = PembayaranSpp::where('santri_id', $tagihan->santri_id)
            ->orderByDesc('tahun')
            ->orderByDesc('bulan')
            ->get();

        $qrBase64 = null;
        if ($tagihan->status === 'lunas' && $tagihan->qr_hash && ! $tagihan->is_void) {
            $qrBase64 = QrCodeService::generateBase64Svg(
                route('verifikasi.kuitansi', $tagihan->qr_hash),
                140
            );
        }

        $daftarBulan = PembayaranSppController::$daftarBulan;

        return view('wali.tagihan', compact('tagihan', 'riwayatSpp', 'qrBase64', 'daftarBulan'));
    }

    /**
     * Unggah Bukti Transfer/QRIS langsung dari HP Wali Santri (Maker-Checker + File Hashing SHA-256).
     */
    public function unggahBukti(Request $request, string $magicToken)
    {
        $tagihan = PembayaranSpp::where('magic_token', $magicToken)->firstOrFail();

        if ($tagihan->status === 'lunas' || $tagihan->is_void) {
            return back()->with('error', 'Tagihan ini sudah berstatus lunas atau dibatalkan.');
        }

        $data = $request->validate([
            'metode_bayar' => ['required', 'in:transfer,qris'],
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'bukti_bayar.required' => 'Silakan pilih foto/PDF bukti transfer atau QRIS terlebih dahulu.',
            'bukti_bayar.mimes' => 'Format file harus JPG, PNG, atau PDF.',
            'bukti_bayar.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $file = $request->file('bukti_bayar');
        $fileHash = hash_file('sha256', $file->getRealPath());

        // Cegah penggunaan ulang foto struk lama di tagihan lain
        $duplikat = PembayaranSpp::where('file_hash', $fileHash)
            ->where('id', '!=', $tagihan->id)
            ->first();

        if ($duplikat) {
            return back()->with('error', 'Bukti pembayaran ditolak otomatis karena berkas struk ini terdeteksi sudah pernah digunakan pada transaksi lain.');
        }

        $path = $file->store('bukti_spp', 'public');
        $nilaiLama = $tagihan->only(['status', 'metode_bayar', 'bukti_bayar_path']);

        $tagihan->update([
            'status' => 'menunggu_verifikasi',
            'metode_bayar' => $data['metode_bayar'],
            'bukti_bayar_path' => $path,
            'file_hash' => $fileHash,
            'upload_ip' => $request->ip(),
            'uploaded_at' => now(),
            'catatan_verifikasi' => null,
        ]);

        AuditLogService::record(
            'pembayaran_spp',
            $tagihan->id,
            'UPLOAD_BUKTI_WALI',
            $nilaiLama,
            ['status' => 'menunggu_verifikasi', 'metode_bayar' => $data['metode_bayar'], 'file_hash' => $fileHash],
            'Wali santri mengunggah bukti pembayaran via Magic Link (menunggu verifikasi bendahara)'
        );

        return back()->with('success', 'Alhamdulillah, bukti pembayaran berhasil dikirim! Mohon tunggu verifikasi mutasi rekening oleh Bendahara PP Al-Maliki 2.');
    }

    /**
     * Unduh E-Kuitansi PDF ber-QR Code SHA-256 (Akses Wali via Magic Link).
     */
    public function kuitansiPdf(string $magicToken)
    {
        $spp = PembayaranSpp::with(['santri.tahunAjaran', 'verifikator'])
            ->where('magic_token', $magicToken)
            ->firstOrFail();

        return $this->renderKuitansiPdf($spp);
    }

    /**
     * Unduh E-Kuitansi PDF ber-QR Code SHA-256 (Akses Bendahara & Pengasuh).
     */
    public function kuitansiPdfAdmin(PembayaranSpp $pembayaranSpp)
    {
        $pembayaranSpp->load(['santri.tahunAjaran', 'verifikator']);

        return $this->renderKuitansiPdf($pembayaranSpp);
    }

    /**
     * Unduh Laporan Rekap SPP Semester/Tahunan (PDF) untuk Wali Santri via Magic Link.
     */
    public function rekapPdf(Request $request, string $magicToken)
    {
        $tagihan = PembayaranSpp::with(['santri.tahunAjaran'])
            ->where('magic_token', $magicToken)
            ->firstOrFail();

        $tahunFilter = $request->input('tahun');

        $query = PembayaranSpp::where('santri_id', $tagihan->santri_id)
            ->orderBy('tahun')
            ->orderBy('bulan');

        if ($tahunFilter) {
            $query->where('tahun', $tahunFilter);
        }

        $riwayatSpp = $query->get();
        $totalLunas = $riwayatSpp->where('status', 'lunas')->where('is_void', false)->sum('nominal');
        $totalTunggakan = $riwayatSpp->whereIn('status', ['belum_lunas', 'ditolak'])->where('is_void', false)->sum('nominal');
        $daftarBulan = PembayaranSppController::$daftarBulan;

        $pdf = Pdf::loadView('pdf.rekap_spp_wali', [
            'santri' => $tagihan->santri,
            'riwayatSpp' => $riwayatSpp,
            'totalLunas' => $totalLunas,
            'totalTunggakan' => $totalTunggakan,
            'tahunFilter' => $tahunFilter,
            'daftarBulan' => $daftarBulan,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('Rekap-SPP-' . $tagihan->santri->nis . '.pdf');
    }

    /**
     * Halaman Verifikasi Keaslian E-Kuitansi Publik (/verifikasi/{qr_hash}) — Single Source of Truth.
     */
    public function verifikasi(string $qrHash)
    {
        $spp = PembayaranSpp::with(['santri.tahunAjaran', 'verifikator'])
            ->where('qr_hash', $qrHash)
            ->where('status', 'lunas')
            ->where('is_void', false)
            ->first();

        $daftarBulan = PembayaranSppController::$daftarBulan;

        return view('wali.verifikasi', compact('spp', 'qrHash', 'daftarBulan'));
    }

    private function renderKuitansiPdf(PembayaranSpp $spp)
    {
        if ($spp->status !== 'lunas' || ! $spp->qr_hash || $spp->is_void) {
            abort(403, 'E-Kuitansi hanya tersedia untuk tagihan yang sah berstatus LUNAS.');
        }

        $verifikasiUrl = route('verifikasi.kuitansi', $spp->qr_hash);
        $qrBase64 = QrCodeService::generateBase64Svg($verifikasiUrl, 130);
        $daftarBulan = PembayaranSppController::$daftarBulan;

        $pdf = Pdf::loadView('pdf.kuitansi_spp', [
            'spp' => $spp,
            'qrBase64' => $qrBase64,
            'verifikasiUrl' => $verifikasiUrl,
            'daftarBulan' => $daftarBulan,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('E-Kuitansi-' . $spp->kode_kuitansi . '.pdf');
    }
}