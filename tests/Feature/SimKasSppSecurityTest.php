<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\KasOperasional;
use App\Models\KategoriKas;
use App\Models\PembayaranSpp;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class SimKasSppSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $bendahara;
    private User $pengasuh;
    private TahunAjaran $tahunAjaran;
    private KategoriKas $kategoriSpp;
    private KategoriKas $kategoriKeluar;

    /**
     * Dijalankan otomatis sebelum setiap skenario tes di memori sementara.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Matikan antrean WA sungguhan agar tes tidak mengirim pesan ke Fonnte
        Queue::fake();

        $this->bendahara = User::create([
            'name' => 'Bendahara Uji',
            'username' => 'bendahara_test',
            'email' => 'bendahara.test@almaliki2.ponpes.id',
            'password' => Hash::make('password123'),
            'role' => 'bendahara',
            'no_wa' => '6281111111111',
        ]);

        $this->pengasuh = User::create([
            'name' => 'Pengasuh Uji',
            'username' => 'pengasuh_test',
            'email' => 'pengasuh.test@almaliki2.ponpes.id',
            'password' => Hash::make('password123'),
            'role' => 'pengasuh',
            'no_wa' => '6282222222222',
        ]);

        $this->tahunAjaran = TahunAjaran::create([
            'tahun' => '2026/2027',
            'nama_golongan' => 'Reguler',
            'nominal_spp' => 450000,
            'is_aktif' => true,
        ]);

        $this->kategoriSpp = KategoriKas::create([
            'kode_kategori' => 'KM-01',
            'nama_kategori' => 'Pembayaran SPP Santri',
            'jenis' => 'masuk',
        ]);

        $this->kategoriKeluar = KategoriKas::create([
            'kode_kategori' => 'KK-01',
            'nama_kategori' => 'Belanja Dapur',
            'jenis' => 'keluar',
        ]);
    }

    private function buatSantriDanTagihan(string $nis, string $nama): array
    {
        $santri = Santri::create([
            'tahun_ajaran_id' => $this->tahunAjaran->id,
            'nis' => $nis,
            'nama_santri' => $nama,
            'kamar_asrama' => 'Al-Maliki A1',
            'nama_wali' => 'Wali ' . $nama,
            'no_wa_wali' => '6281234567890',
            'status_santri' => 'aktif',
        ]);

        $spp = PembayaranSpp::create([
            'santri_id' => $santri->id,
            'kode_kuitansi' => "SPP-202612-{$nis}",
            'bulan' => 12,
            'tahun' => 2026,
            'nominal' => 450000,
            'status' => 'belum_lunas',
            'magic_token' => Str::random(64),
        ]);

        return [$santri, $spp];
    }

    /**
     * Skenario 1: Pemisahan Hak Akses (RBAC 403 Forbidden)
     */
    public function test_pemisahan_hak_akses_bendahara_dan_pengasuh(): void
    {
        // Pengasuh tidak boleh mengakses menu Data Master milik Bendahara
        $this->actingAs($this->pengasuh)
            ->get(route('santri.index'))
            ->assertForbidden();

        $this->actingAs($this->pengasuh)
            ->get(route('tahun-ajaran.index'))
            ->assertForbidden();

        $this->actingAs($this->pengasuh)
            ->get(route('kategori-kas.index'))
            ->assertForbidden();

        // Bendahara tidak boleh mengesahkan Rekonsiliasi Tutup Buku milik Pengasuh
        $this->actingAs($this->bendahara)
            ->post(route('audit.rekonsiliasi.store'), [
                'periode' => 'Tutup Buku Desember 2026',
                'uang_fisik' => 0,
                'saldo_bank' => 0,
                'saldo_qris' => 0,
            ])
            ->assertForbidden();

        // Pengasuh berhak mengakses Dashboard, Audit, dan Laporan
        $this->actingAs($this->pengasuh)
            ->get(route('audit.index'))
            ->assertOk();
    }

    /**
     * Skenario 2: Proteksi Audit Kas No Hard Delete (KasOperasional & PembayaranSpp)
     */
    public function test_proteksi_no_hard_delete_pada_kas_dan_spp(): void
    {
        [, $spp] = $this->buatSantriDanTagihan('2026901', 'Ahmad Uji');

        $kas = KasOperasional::create([
            'kategori_kas_id' => $this->kategoriKeluar->id,
            'user_id' => $this->bendahara->id,
            'kode_transaksi' => 'KK-TEST-001',
            'tanggal_transaksi' => now()->toDateString(),
            'jenis' => 'keluar',
            'nominal' => 150000,
            'uraian' => 'Belanja uji proteksi hard delete',
        ]);

        // Percobaan hapus permanen PembayaranSpp wajib melempar LogicException
        $sppDitolak = false;
        try {
            $spp->delete();
        } catch (LogicException) {
            $sppDitolak = true;
        }
        $this->assertTrue($sppDitolak, 'PembayaranSpp tidak boleh bisa dihapus permanen.');
        $this->assertDatabaseHas('pembayaran_spp', ['id' => $spp->id]);

        // Percobaan hapus permanen KasOperasional wajib melempar LogicException
        $kasDitolak = false;
        try {
            $kas->delete();
        } catch (LogicException) {
            $kasDitolak = true;
        }
        $this->assertTrue($kasDitolak, 'KasOperasional tidak boleh bisa dihapus permanen.');
        $this->assertDatabaseHas('kas_operasional', ['id' => $kas->id]);
    }

    /**
     * Skenario 3: Proteksi Immutable Audit Trail (audit_logs tidak bisa diubah atau dihapus)
     */
    public function test_audit_log_bersifat_immutable(): void
    {
        $log = AuditLog::create([
            'user_id' => $this->bendahara->id,
            'nama_tabel' => 'kas_operasional',
            'record_id' => 1,
            'aksi' => 'TEST_IMMUTABLE',
            'nilai_baru' => ['nominal' => 450000],
            'alasan' => 'Pengujian integritas log audit',
            'ip_address' => '127.0.0.1',
        ]);

        // Update harus ditolak
        $updateDitolak = false;
        try {
            $log->update(['alasan' => 'Mencoba memalsukan log']);
        } catch (LogicException) {
            $updateDitolak = true;
        }
        $this->assertTrue($updateDitolak, 'AuditLog tidak boleh bisa diubah (update).');

        // Delete harus ditolak
        $deleteDitolak = false;
        try {
            $log->delete();
        } catch (LogicException) {
            $deleteDitolak = true;
        }
        $this->assertTrue($deleteDitolak, 'AuditLog tidak boleh bisa dihapus (delete).');
        $this->assertDatabaseHas('audit_logs', ['id' => $log->id]);
    }

    /**
     * Skenario 4: Deteksi Duplikasi Bukti Pembayaran (File Hash SHA-256)
     */
    public function test_unggah_bukti_duplikat_ditolak_via_file_hash_sha256(): void
    {
        Storage::fake('public');

        [, $spp1] = $this->buatSantriDanTagihan('2026902', 'Santri Pertama');
        [, $spp2] = $this->buatSantriDanTagihan('2026903', 'Santri Kedua');

        // Berkas PNG 1x1 asli agar valid MIME image/png dan memiliki hash SHA-256 identik
        $pngBinary = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        );

        $filePertama = UploadedFile::fake()->createWithContent('struk-transfer-1.png', $pngBinary);
        $fileDuplikat = UploadedFile::fake()->createWithContent('struk-transfer-copy.png', $pngBinary);

        // Unggahan pertama untuk Santri 1 harus diterima
        $this->actingAs($this->bendahara)
            ->post(route('spp.unggah-bukti', $spp1), [
                'metode_bayar' => 'transfer',
                'bukti_bayar' => $filePertama,
            ])
            ->assertSessionHas('success');

        $spp1->refresh();
        $this->assertSame('menunggu_verifikasi', $spp1->status);
        $this->assertNotNull($spp1->file_hash);

        // Unggahan berkas identik untuk Santri 2 wajib DITOLAK
        $this->actingAs($this->bendahara)
            ->post(route('spp.unggah-bukti', $spp2), [
                'metode_bayar' => 'transfer',
                'bukti_bayar' => $fileDuplikat,
            ])
            ->assertSessionHas('error');

        $spp2->refresh();
        $this->assertSame('belum_lunas', $spp2->status);
    }

    /**
     * Skenario 5: Pelunasan Tunai Sinkron Otomatis ke Buku Kas (KM-01) & Void Menghanguskan QR
     */
    public function test_pelunasan_tunai_sinkron_kas_dan_void_menghanguskan_qr(): void
    {
        [, $spp] = $this->buatSantriDanTagihan('2026904', 'Santri Tunai');

        // 1. Pelunasan Tunai oleh Bendahara
        $this->actingAs($this->bendahara)
            ->post(route('spp.bayar-tunai', $spp), [
                'catatan_verifikasi' => 'Bayar lunas tunai di loket',
            ])
            ->assertSessionHas('success');

        $spp->refresh();
        $this->assertSame('lunas', $spp->status);
        $this->assertNotNull($spp->qr_hash);

        // Pastikan otomatis masuk Buku Kas Umum (KM-01)
        $this->assertDatabaseHas('kas_operasional', [
            'pembayaran_spp_id' => $spp->id,
            'kategori_kas_id' => $this->kategoriSpp->id,
            'jenis' => 'masuk',
            'nominal' => 450000,
            'is_void' => false,
        ]);

        // 2. Verifikasi QR Hash Asli vs Palsu (Anti-Manipulasi Kuitansi)
        $qrAsli = $spp->qr_hash;
        $this->get(route('verifikasi.kuitansi', $qrAsli))
            ->assertOk()
            ->assertSee('E-KUITANSI ASLI');

        $this->get(route('verifikasi.kuitansi', $qrAsli . 'x'))
            ->assertOk()
            ->assertSee('E-KUITANSI TIDAK VALID');

        // 3. Void Pelunasan -> Kas menjadi VOID & QR Hash lama otomatis tidak valid
        $this->actingAs($this->bendahara)
            ->post(route('spp.void', $spp), [
                'void_reason' => 'Salah pilih nama santri saat input tunai',
            ])
            ->assertSessionHas('success');

        $spp->refresh();
        $this->assertSame('belum_lunas', $spp->status);
        $this->assertNull($spp->qr_hash);

        $this->assertDatabaseHas('kas_operasional', [
            'pembayaran_spp_id' => $spp->id,
            'is_void' => true,
        ]);

        // QR lama yang sudah dicetak kini wajib terdeteksi TIDAK VALID
        $this->get(route('verifikasi.kuitansi', $qrAsli))
            ->assertOk()
            ->assertSee('E-KUITANSI TIDAK VALID');
    }

    /**
     * Skenario 6: Portal Wali Magic Link Dapat Diakses Publik Tanpa Login
     */
    public function test_portal_wali_magic_link_dapat_diakses_tanpa_login(): void
    {
        [$santri, $spp] = $this->buatSantriDanTagihan('2026905', 'Santri Portal');

        $this->get(route('wali.tagihan', $spp->magic_token))
            ->assertOk()
            ->assertSee($santri->nama_santri)
            ->assertSee($spp->kode_kuitansi);
    }
}