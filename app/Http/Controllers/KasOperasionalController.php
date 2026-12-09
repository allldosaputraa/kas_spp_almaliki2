<?php

namespace App\Http\Controllers;

use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class KasOperasionalController extends Controller
{
    public function index(Request $request)
    {
        $bulan = $request->input('bulan');
        $tahun = $request->input('tahun', date('Y'));
        $jenis = $request->input('jenis');

        $query = KasOperasional::with(['kategoriKas', 'pencatat', 'pembatal', 'transaksiAsal', 'pembayaranSpp.santri'])
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        if ($tahun) {
            $query->whereYear('tanggal_transaksi', $tahun);
        }

        if ($bulan) {
            $query->whereMonth('tanggal_transaksi', $bulan);
        }

        if ($jenis) {
            $query->where('jenis', $jenis);
        }

        $transaksi = $query->paginate(15)->withQueryString();

        $baseSummary = KasOperasional::where('is_void', false);
        if ($tahun) {
            $baseSummary->whereYear('tanggal_transaksi', $tahun);
        }
        if ($bulan) {
            $baseSummary->whereMonth('tanggal_transaksi', $bulan);
        }

        $totalMasukPeriode = (clone $baseSummary)->where('jenis', 'masuk')->sum('nominal');
        $totalKeluarPeriode = (clone $baseSummary)->where('jenis', 'keluar')->sum('nominal');
        $saldoPeriode = $totalMasukPeriode - $totalKeluarPeriode;

        $saldoKeseluruhan = KasOperasional::where('is_void', false)->where('jenis', 'masuk')->sum('nominal')
            - KasOperasional::where('is_void', false)->where('jenis', 'keluar')->sum('nominal');

        $kategoriMasuk = KategoriKas::where('jenis', 'masuk')->where('kode_kategori', '!=', 'KM-01')->get();
        $kategoriKeluar = KategoriKas::where('jenis', 'keluar')->get();
        $daftarBulan = PembayaranSppController::$daftarBulan;

        return view('kas.index', compact(
            'transaksi',
            'bulan',
            'tahun',
            'jenis',
            'totalMasukPeriode',
            'totalKeluarPeriode',
            'saldoPeriode',
            'saldoKeseluruhan',
            'kategoriMasuk',
            'kategoriKeluar',
            'daftarBulan'
        ));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'jenis' => ['required', 'in:masuk,keluar'],
            'kategori_kas_id' => ['required', 'exists:kategori_kas,id'],
            'tanggal_transaksi' => ['required', 'date'],
            'nominal' => ['required', 'integer', 'min:100'],
            'uraian' => ['required', 'string', 'max:500'],
            'bukti_nota' => ['required_if:jenis,keluar', 'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'bukti_nota.required_if' => 'Kewajiban Audit (Vouching): Setiap transaksi KAS KELUAR wajib melampirkan foto/PDF nota fisik.',
            'bukti_nota.mimes' => 'Bukti nota harus berformat JPG, PNG, atau PDF.',
            'bukti_nota.max' => 'Ukuran berkas nota maksimal 2 MB.',
        ]);

        $kategori = KategoriKas::findOrFail($data['kategori_kas_id']);
        if ($kategori->jenis !== $data['jenis']) {
            return back()->with('error', 'Kategori kas yang dipilih tidak sesuai dengan jenis transaksi.');
        }

        if ($kategori->kode_kategori === 'KM-01') {
            return back()->with('error', 'Kategori KM-01 hanya diisi otomatis oleh sistem saat pelunasan SPP.');
        }

        $notaPath = null;
        if ($request->hasFile('bukti_nota')) {
            $notaPath = $request->file('bukti_nota')->store('nota_kas', 'public');
        }

        DB::transaction(function () use ($data, $notaPath) {
            $prefix = $data['jenis'] === 'masuk' ? 'KM-' : 'KK-';

            $kas = KasOperasional::create([
                'kategori_kas_id' => $data['kategori_kas_id'],
                'user_id' => Auth::id(),
                'kode_transaksi' => $prefix . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
                'tanggal_transaksi' => $data['tanggal_transaksi'],
                'jenis' => $data['jenis'],
                'nominal' => $data['nominal'],
                'uraian' => $data['uraian'],
                'bukti_nota_path' => $notaPath,
            ]);

            AuditLogService::record(
                'kas_operasional',
                $kas->id,
                $data['jenis'] === 'masuk' ? 'CREATE_KAS_MASUK' : 'CREATE_KAS_KELUAR',
                null,
                $kas->only(['kode_transaksi', 'tanggal_transaksi', 'jenis', 'nominal', 'uraian', 'bukti_nota_path']),
                'Pencatatan kas operasional manual oleh bendahara'
            );
        });

        return redirect()->route('kas.index')
            ->with('success', 'Transaksi kas ' . $data['jenis'] . ' berhasil dicatat pada Buku Kas Umum.');
    }

    /**
     * Mekanisme Audit No Hard Delete: Void murni atau Jurnal Koreksi (Reversal) dengan nominal pengganti.
     */
    public function void(Request $request, KasOperasional $kasOperasional)
    {
        if ($kasOperasional->is_void) {
            return back()->with('error', 'Transaksi kas ini sudah berstatus VOID.');
        }

        if ($kasOperasional->pembayaran_spp_id) {
            return back()->with('error', 'Transaksi ini berasal dari sinkronisasi otomatis SPP. Lakukan pembatalan (Void) melalui menu Pembayaran SPP agar kuitansi santri ikut sinkron.');
        }

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:500'],
            'nominal_koreksi' => ['nullable', 'integer', 'min:100'],
        ], [
            'void_reason.required' => 'Alasan pembatalan/koreksi wajib diisi untuk jejak audit.',
            'void_reason.min' => 'Alasan minimal 5 karakter.',
        ]);

        DB::transaction(function () use ($data, $kasOperasional) {
            $nilaiLama = $kasOperasional->only(['kode_transaksi', 'jenis', 'nominal', 'is_void']);

            // 1. Tandai transaksi lama sebagai VOID (tidak dihapus dari database)
            $kasOperasional->update([
                'is_void' => true,
                'void_reason' => $data['void_reason'],
                'voided_by' => Auth::id(),
                'voided_at' => now(),
            ]);

            AuditLogService::record(
                'kas_operasional',
                $kasOperasional->id,
                'VOID_KAS',
                $nilaiLama,
                ['is_void' => true, 'void_reason' => $data['void_reason']],
                'Pembatalan (Void) kas operasional: ' . $data['void_reason']
            );

            // 2. Jika diisi Nominal Koreksi, buat transaksi pengganti yang tertaut via reversal_of_id
            if (! empty($data['nominal_koreksi'])) {
                $prefix = $kasOperasional->jenis === 'masuk' ? 'KM-KOR-' : 'KK-KOR-';

                $koreksi = KasOperasional::create([
                    'kategori_kas_id' => $kasOperasional->kategori_kas_id,
                    'user_id' => Auth::id(),
                    'kode_transaksi' => $prefix . now()->format('YmdHis') . '-' . Str::upper(Str::random(3)),
                    'tanggal_transaksi' => $kasOperasional->tanggal_transaksi,
                    'jenis' => $kasOperasional->jenis,
                    'nominal' => $data['nominal_koreksi'],
                    'uraian' => "[KOREKSI dari {$kasOperasional->kode_transaksi}] {$kasOperasional->uraian}",
                    'bukti_nota_path' => $kasOperasional->bukti_nota_path,
                    'reversal_of_id' => $kasOperasional->id,
                ]);

                AuditLogService::record(
                    'kas_operasional',
                    $koreksi->id,
                    'REVERSAL_KOREKSI_KAS',
                    ['nominal_lama' => $kasOperasional->nominal, 'kode_asal' => $kasOperasional->kode_transaksi],
                    $koreksi->only(['kode_transaksi', 'nominal', 'reversal_of_id']),
                    'Jurnal koreksi nominal dari ' . $kasOperasional->kode_transaksi . ': ' . $data['void_reason']
                );
            }
        });

        $pesan = ! empty($data['nominal_koreksi'])
            ? "Transaksi {$kasOperasional->kode_transaksi} berhasil di-VOID dan diganti jurnal koreksi senilai Rp " . number_format($data['nominal_koreksi'], 0, ',', '.') . '.'
            : "Transaksi {$kasOperasional->kode_transaksi} berhasil di-VOID tanpa menghapus riwayat audit.";

        return back()->with('success', $pesan);
    }
}