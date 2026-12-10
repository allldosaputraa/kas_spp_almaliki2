<?php

namespace App\Http\Controllers;

use App\Jobs\SendWhatsappJob;
use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Services\AuditLogService;
use App\Services\WhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PembayaranSppController extends Controller
{
    public static array $daftarBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public function index(Request $request)
    {
        $bulan = (int) $request->input('bulan', date('n'));
        $tahun = (int) $request->input('tahun', date('Y'));
        $status = $request->input('status');
        $metode = $request->input('metode');

        $query = PembayaranSpp::with(['santri.tahunAjaran', 'verifikator'])
            ->where('bulan', $bulan)
            ->where('tahun', $tahun)
            ->orderByRaw("CASE WHEN status = 'menunggu_verifikasi' THEN 0 ELSE 1 END")
            ->latest();

        if ($status) {
            $query->where('status', $status);
        }

        if ($metode) {
            $query->where('metode_bayar', $metode);
        }

        if ($request->filled('search')) {
            $keyword = $request->search;
            $query->whereHas('santri', function ($q) use ($keyword) {
                $q->where('nama_santri', 'like', "%{$keyword}%")
                  ->orWhere('nis', 'like', "%{$keyword}%");
            });
        }

        $tagihan = $query->paginate(15)->withQueryString();

        // Deteksi duplikasi file_hash SHA-256 pada data yang tampil
        $hashes = $tagihan->getCollection()->pluck('file_hash')->filter()->unique()->values();
        $duplicateHashes = [];
        if ($hashes->isNotEmpty()) {
            $duplicateHashes = PembayaranSpp::select('file_hash')
                ->whereIn('file_hash', $hashes)
                ->groupBy('file_hash')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('file_hash')
                ->all();
        }

        $ringkasan = [
            'total_tagihan' => PembayaranSpp::where('bulan', $bulan)->where('tahun', $tahun)->where('is_void', false)->sum('nominal'),
            'total_lunas' => PembayaranSpp::where('bulan', $bulan)->where('tahun', $tahun)->where('status', 'lunas')->where('is_void', false)->sum('nominal'),
            'jumlah_lunas' => PembayaranSpp::where('bulan', $bulan)->where('tahun', $tahun)->where('status', 'lunas')->where('is_void', false)->count(),
            'jumlah_verifikasi' => PembayaranSpp::where('bulan', $bulan)->where('tahun', $tahun)->where('status', 'menunggu_verifikasi')->where('is_void', false)->count(),
            'jumlah_belum' => PembayaranSpp::where('bulan', $bulan)->where('tahun', $tahun)->whereIn('status', ['belum_lunas', 'ditolak'])->where('is_void', false)->count(),
        ];

        $daftarBulan = self::$daftarBulan;

        return view('spp.index', compact(
            'tagihan',
            'bulan',
            'tahun',
            'status',
            'metode',
            'duplicateHashes',
            'ringkasan',
            'daftarBulan'
        ));
    }

    public function generate(Request $request)
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'between:1,12'],
            'tahun' => ['required', 'integer', 'min:2024', 'max:2100'],
            'kirim_wa' => ['nullable', 'boolean'],
        ]);

        $santriAktif = Santri::with('tahunAjaran')
            ->where('status_santri', 'aktif')
            ->get();

        if ($santriAktif->isEmpty()) {
            return back()->with('error', 'Tidak ada santri berstatus aktif untuk dibuatkan tagihan.');
        }

        $dibuat = 0;
        $dilewati = 0;
        $tagihanBaru = [];

        DB::transaction(function () use ($santriAktif, $data, &$dibuat, &$dilewati, &$tagihanBaru) {
            foreach ($santriAktif as $santri) {
                $sudahAda = PembayaranSpp::where('santri_id', $santri->id)
                    ->where('bulan', $data['bulan'])
                    ->where('tahun', $data['tahun'])
                    ->exists();

                if ($sudahAda) {
                    $dilewati++;
                    continue;
                }

                $spp = PembayaranSpp::create([
                    'santri_id' => $santri->id,
                    'kode_kuitansi' => sprintf('SPP-%04d%02d-%s', $data['tahun'], $data['bulan'], $santri->nis),
                    'bulan' => $data['bulan'],
                    'tahun' => $data['tahun'],
                    'nominal' => $santri->tahunAjaran->nominal_spp ?? 0,
                    'status' => 'belum_lunas',
                    'magic_token' => Str::random(64),
                ]);

                AuditLogService::record(
                    'pembayaran_spp',
                    $spp->id,
                    'CREATE_TAGIHAN',
                    null,
                    ['kode_kuitansi' => $spp->kode_kuitansi, 'nominal' => $spp->nominal, 'status' => 'belum_lunas'],
                    'Generate tagihan SPP periode ' . self::$daftarBulan[$data['bulan']] . ' ' . $data['tahun']
                );

                $tagihanBaru[] = $spp;
                $dibuat++;
            }
        });

        $infoWa = '';
        if ($request->boolean('kirim_wa') && count($tagihanBaru) > 0) {
            $delay = 0;
            foreach ($tagihanBaru as $spp) {
                $spp->loadMissing('santri');
                if (! empty($spp->santri->no_wa_wali)) {
                    SendWhatsappJob::dispatch(
                        nomorWa: $spp->santri->no_wa_wali,
                        isiPesan: WhatsappService::templateTagihan($spp),
                        tipePesan: 'tagihan',
                        pembayaranSppId: $spp->id
                    )->delay(now()->addSeconds($delay));
                    $delay += random_int(5, 10);
                }
            }
            $infoWa = ' Notifikasi tagihan WA dijadwalkan ke antrean Queue.';
        }

        return redirect()->route('spp.index', ['bulan' => $data['bulan'], 'tahun' => $data['tahun']])
            ->with('success', "Generate selesai: {$dibuat} tagihan baru dibuat, {$dilewati} santri dilewati karena tagihan sudah ada.{$infoWa}");
    }

    public function bayarTunai(Request $request, PembayaranSpp $pembayaranSpp)
    {
        if ($pembayaranSpp->status === 'lunas' || $pembayaranSpp->is_void) {
            return back()->with('error', 'Tagihan ini sudah berstatus lunas atau dibatalkan.');
        }

        $request->validate([
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $pembayaranSpp) {
            $nilaiLama = $pembayaranSpp->only(['status', 'metode_bayar', 'tanggal_bayar']);

            $qrHash = hash('sha256', implode('|', [
                $pembayaranSpp->kode_kuitansi,
                $pembayaranSpp->santri_id,
                $pembayaranSpp->nominal,
                now()->timestamp,
                Str::random(16),
                config('app.key'),
            ]));

            $pembayaranSpp->update([
                'status' => 'lunas',
                'metode_bayar' => 'tunai',
                'qr_hash' => $qrHash,
                'verified_by' => Auth::id(),
                'tanggal_bayar' => now(),
                'catatan_verifikasi' => $request->catatan_verifikasi ?: 'Pembayaran tunai di loket bendahara.',
            ]);

            $this->sinkronkanKeKas($pembayaranSpp);

            AuditLogService::record(
                'pembayaran_spp',
                $pembayaranSpp->id,
                'BAYAR_TUNAI',
                $nilaiLama,
                $pembayaranSpp->only(['status', 'metode_bayar', 'qr_hash', 'tanggal_bayar']),
                'Pelunasan tunai oleh bendahara & sinkronisasi otomatis ke Buku Kas Umum'
            );
        });

        $pembayaranSpp->refresh()->load('santri');
        if (! empty($pembayaranSpp->santri->no_wa_wali)) {
            SendWhatsappJob::dispatch(
                nomorWa: $pembayaranSpp->santri->no_wa_wali,
                isiPesan: WhatsappService::templateKuitansiLunas($pembayaranSpp),
                tipePesan: 'kuitansi',
                pembayaranSppId: $pembayaranSpp->id
            );
        }

        return back()->with('success', "Pembayaran tunai {$pembayaranSpp->kode_kuitansi} berhasil dilunaskan, masuk Buku Kas Umum, dan E-Kuitansi WA dijadwalkan terkirim.");
    }

    public function unggahBukti(Request $request, PembayaranSpp $pembayaranSpp)
    {
        if ($pembayaranSpp->status === 'lunas' || $pembayaranSpp->is_void) {
            return back()->with('error', 'Tagihan ini sudah lunas atau dibatalkan.');
        }

        $data = $request->validate([
            'metode_bayar' => ['required', 'in:transfer,qris'],
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'bukti_bayar.required' => 'Berkas bukti transfer/QRIS wajib diunggah.',
            'bukti_bayar.mimes' => 'Format bukti harus JPG, PNG, atau PDF.',
            'bukti_bayar.max' => 'Ukuran berkas maksimal 2 MB.',
        ]);

        $file = $request->file('bukti_bayar');
        $fileHash = hash_file('sha256', $file->getRealPath());

        $duplikat = PembayaranSpp::where('file_hash', $fileHash)
            ->where('id', '!=', $pembayaranSpp->id)
            ->first();

        if ($duplikat) {
            return back()->with('error', "DITOLAK (Deteksi Duplikasi Berkas): Foto/file bukti bayar ini identik dengan struk yang sudah pernah dipakai pada tagihan {$duplikat->kode_kuitansi}!");
        }

        $path = $file->store('bukti_spp', 'public');
        $nilaiLama = $pembayaranSpp->only(['status', 'metode_bayar', 'bukti_bayar_path', 'file_hash']);

        $pembayaranSpp->update([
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
            $pembayaranSpp->id,
            'UPLOAD_BUKTI',
            $nilaiLama,
            ['status' => 'menunggu_verifikasi', 'metode_bayar' => $data['metode_bayar'], 'file_hash' => $fileHash],
            'Unggah bukti transfer/QRIS menunggu verifikasi mutasi rekening pondok'
        );

        return back()->with('success', "Bukti pembayaran {$pembayaranSpp->kode_kuitansi} berhasil diunggah. Status kini Menunggu Verifikasi Bendahara.");
    }

    public function verifikasi(Request $request, PembayaranSpp $pembayaranSpp)
    {
        if ($pembayaranSpp->status !== 'menunggu_verifikasi' || $pembayaranSpp->is_void) {
            return back()->with('error', 'Hanya tagihan berstatus Menunggu Verifikasi yang dapat diproses.');
        }

        $data = $request->validate([
            'keputusan' => ['required', 'in:setujui,tolak'],
            'catatan_verifikasi' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:500'],
        ], [
            'catatan_verifikasi.required_if' => 'Alasan penolakan wajib diisi jika bukti pembayaran ditolak.',
        ]);

        if ($data['keputusan'] === 'setujui') {
            DB::transaction(function () use ($data, $pembayaranSpp) {
                $nilaiLama = $pembayaranSpp->only(['status', 'verified_by', 'tanggal_bayar']);

                $qrHash = hash('sha256', implode('|', [
                    $pembayaranSpp->kode_kuitansi,
                    $pembayaranSpp->santri_id,
                    $pembayaranSpp->nominal,
                    now()->timestamp,
                    Str::random(16),
                    config('app.key'),
                ]));

                $pembayaranSpp->update([
                    'status' => 'lunas',
                    'qr_hash' => $qrHash,
                    'verified_by' => Auth::id(),
                    'tanggal_bayar' => now(),
                    'catatan_verifikasi' => $data['catatan_verifikasi'] ?: 'Terverifikasi sesuai mutasi rekening/QRIS pondok.',
                ]);

                $this->sinkronkanKeKas($pembayaranSpp);

                AuditLogService::record(
                    'pembayaran_spp',
                    $pembayaranSpp->id,
                    'VERIFY_SPP',
                    $nilaiLama,
                    $pembayaranSpp->only(['status', 'qr_hash', 'verified_by', 'tanggal_bayar']),
                    'Bukti transfer/QRIS disetujui bendahara & disinkronkan ke Buku Kas Umum'
                );
            });

            $pembayaranSpp->refresh()->load('santri');
            if (! empty($pembayaranSpp->santri->no_wa_wali)) {
                SendWhatsappJob::dispatch(
                    nomorWa: $pembayaranSpp->santri->no_wa_wali,
                    isiPesan: WhatsappService::templateKuitansiLunas($pembayaranSpp),
                    tipePesan: 'kuitansi',
                    pembayaranSppId: $pembayaranSpp->id
                );
            }

            return back()->with('success', "Verifikasi disetujui! {$pembayaranSpp->kode_kuitansi} resmi LUNAS, masuk Buku Kas Umum, dan E-Kuitansi WA dijadwalkan terkirim.");
        }

        $nilaiLama = $pembayaranSpp->only(['status', 'catatan_verifikasi']);

        $pembayaranSpp->update([
            'status' => 'ditolak',
            'verified_by' => Auth::id(),
            'catatan_verifikasi' => $data['catatan_verifikasi'],
        ]);

        AuditLogService::record(
            'pembayaran_spp',
            $pembayaranSpp->id,
            'REJECT_SPP',
            $nilaiLama,
            ['status' => 'ditolak', 'catatan_verifikasi' => $data['catatan_verifikasi']],
            'Bukti pembayaran ditolak oleh bendahara: ' . $data['catatan_verifikasi']
        );

        $pembayaranSpp->refresh()->load('santri');
        if (! empty($pembayaranSpp->santri->no_wa_wali)) {
            SendWhatsappJob::dispatch(
                nomorWa: $pembayaranSpp->santri->no_wa_wali,
                isiPesan: WhatsappService::templateBuktiDitolak($pembayaranSpp),
                tipePesan: 'penolakan_bukti',
                pembayaranSppId: $pembayaranSpp->id
            );
        }

        return back()->with('success', "Bukti pembayaran {$pembayaranSpp->kode_kuitansi} ditolak dan notifikasi WA pemberitahuan dijadwalkan ke wali santri.");
    }

    public function voidPelunasan(Request $request, PembayaranSpp $pembayaranSpp)
    {
        if ($pembayaranSpp->status !== 'lunas') {
            return back()->with('error', 'Hanya tagihan berstatus LUNAS yang dapat dilakukan Void/Pembatalan pelunasan.');
        }

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'void_reason.required' => 'Alasan pembatalan (Void) wajib diisi untuk jejak audit.',
            'void_reason.min' => 'Alasan pembatalan minimal 5 karakter agar jelas saat diaudit Pengasuh.',
        ]);

        DB::transaction(function () use ($data, $pembayaranSpp) {
            $nilaiLama = $pembayaranSpp->only([
                'status', 'metode_bayar', 'qr_hash', 'verified_by', 'tanggal_bayar',
            ]);

            $kasTerkait = KasOperasional::where('pembayaran_spp_id', $pembayaranSpp->id)
                ->where('is_void', false)
                ->get();

            foreach ($kasTerkait as $kas) {
                $kasLama = $kas->only(['is_void', 'nominal', 'kode_transaksi']);

                $kas->update([
                    'is_void' => true,
                    'void_reason' => "Void otomatis dari pembatalan pelunasan {$pembayaranSpp->kode_kuitansi}: {$data['void_reason']}",
                    'voided_by' => Auth::id(),
                    'voided_at' => now(),
                ]);

                AuditLogService::record(
                    'kas_operasional',
                    $kas->id,
                    'VOID_KAS_SPP',
                    $kasLama,
                    ['is_void' => true, 'void_reason' => $kas->void_reason],
                    "Pembatalan otomatis kas masuk SPP {$pembayaranSpp->kode_kuitansi}"
                );
            }

            $pembayaranSpp->update([
                'status' => 'belum_lunas',
                'metode_bayar' => null,
                'qr_hash' => null,
                'verified_by' => null,
                'tanggal_bayar' => null,
                'void_reason' => $data['void_reason'],
                'voided_by' => Auth::id(),
                'voided_at' => now(),
                'catatan_verifikasi' => 'Pelunasan sebelumnya dibatalkan (VOID): ' . $data['void_reason'],
            ]);

            AuditLogService::record(
                'pembayaran_spp',
                $pembayaranSpp->id,
                'VOID_PELUNASAN_SPP',
                $nilaiLama,
                ['status' => 'belum_lunas', 'qr_hash' => null, 'void_reason' => $data['void_reason']],
                'Pembatalan (Void) pelunasan SPP: ' . $data['void_reason']
            );
        });

        return back()->with('success', "Pelunasan {$pembayaranSpp->kode_kuitansi} berhasil di-VOID. Saldo Buku Kas Umum otomatis dikoreksi dan QR kuitansi lama telah dihanguskan.");
    }

    private function sinkronkanKeKas(PembayaranSpp $pembayaranSpp): void
    {
        $kategoriSpp = KategoriKas::where('kode_kategori', 'KM-01')->firstOrFail();
        $pembayaranSpp->loadMissing('santri');
        $namaBulan = self::$daftarBulan[$pembayaranSpp->bulan] ?? $pembayaranSpp->bulan;

        $kas = KasOperasional::create([
            'kategori_kas_id' => $kategoriSpp->id,
            'pembayaran_spp_id' => $pembayaranSpp->id,
            'user_id' => Auth::id(),
            'kode_transaksi' => 'KM-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4)),
            'tanggal_transaksi' => now()->toDateString(),
            'jenis' => 'masuk',
            'nominal' => $pembayaranSpp->nominal,
            'uraian' => sprintf(
                'Pelunasan SPP %s %d — %s (NIS: %s) via %s [%s]',
                $namaBulan,
                $pembayaranSpp->tahun,
                $pembayaranSpp->santri->nama_santri,
                $pembayaranSpp->santri->nis,
                strtoupper($pembayaranSpp->metode_bayar),
                $pembayaranSpp->kode_kuitansi
            ),
            'bukti_nota_path' => $pembayaranSpp->bukti_bayar_path,
        ]);

        AuditLogService::record(
            'kas_operasional',
            $kas->id,
            'AUTO_SYNC_SPP',
            null,
            $kas->only(['kode_transaksi', 'jenis', 'nominal', 'pembayaran_spp_id']),
            'Sinkronisasi otomatis dari pelunasan SPP ' . $pembayaranSpp->kode_kuitansi
        );
    }
}