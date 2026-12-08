<?php

namespace Database\Seeders;

use App\Models\KategoriKas;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Pengurus (Bendahara & Pengasuh)
        User::create([
            'name' => 'Bendahara PP Al-Maliki 2',
            'username' => 'bendahara',
            'email' => 'bendahara@almaliki2.ponpes.id',
            'password' => Hash::make('bendahara123'),
            'role' => 'bendahara',
            'no_wa' => '6281234567890',
        ]);

        User::create([
            'name' => "KH. M. Syifa' Malik Hamid, M.Pd.I.",
            'username' => 'pengasuh',
            'email' => 'pengasuh@almaliki2.ponpes.id',
            'password' => Hash::make('pengasuh123'),
            'role' => 'pengasuh',
            'no_wa' => '6281234567891',
        ]);

        // 2. Tahun Ajaran & Golongan Tarif SPP
        $taReguler = TahunAjaran::create([
            'tahun' => '2026/2027',
            'nama_golongan' => 'Reguler',
            'nominal_spp' => 450000,
            'is_aktif' => true,
        ]);

        $taKeringanan = TahunAjaran::create([
            'tahun' => '2026/2027',
            'nama_golongan' => 'Keringanan / Yatim',
            'nominal_spp' => 250000,
            'is_aktif' => true,
        ]);

        // 3. Kategori Kas (Masuk & Keluar)
        $kategoriList = [
            ['kode_kategori' => 'KM-01', 'nama_kategori' => 'Pembayaran SPP Santri', 'jenis' => 'masuk', 'keterangan' => 'Otomatis masuk dari pelunasan SPP'],
            ['kode_kategori' => 'KM-02', 'nama_kategori' => 'Infaq & Donasi Operasional', 'jenis' => 'masuk', 'keterangan' => 'Sumbangan donatur/wali santri'],
            ['kode_kategori' => 'KK-01', 'nama_kategori' => 'Belanja Dapur & Konsumsi', 'jenis' => 'keluar', 'keterangan' => 'Kebutuhan makan santri harian'],
            ['kode_kategori' => 'KK-02', 'nama_kategori' => 'Listrik, Air & Internet', 'jenis' => 'keluar', 'keterangan' => 'Tagihan utilitas asrama'],
            ['kode_kategori' => 'KK-03', 'nama_kategori' => 'Bisyaroh Ustaz & Pengurus', 'jenis' => 'keluar', 'keterangan' => 'Honorarium bulanan pengajar'],
            ['kode_kategori' => 'KK-04', 'nama_kategori' => 'Perawatan & Sarana Asrama', 'jenis' => 'keluar', 'keterangan' => 'Pemeliharaan gedung dan fasilitas'],
        ];

        foreach ($kategoriList as $kat) {
            KategoriKas::create($kat);
        }

        // 4. Sampel Data Santri
        $santriList = [
            ['tahun_ajaran_id' => $taReguler->id, 'nis' => '2026001', 'nama_santri' => 'Ahmad Fauzan', 'kamar_asrama' => 'Al-Maliki A1', 'nama_wali' => 'Bpk. H. Sulaiman', 'no_wa_wali' => '6281200000001'],
            ['tahun_ajaran_id' => $taReguler->id, 'nis' => '2026002', 'nama_santri' => 'Muhammad Rizky Pratama', 'kamar_asrama' => 'Al-Maliki A2', 'nama_wali' => 'Bpk. Hendra Wijaya', 'no_wa_wali' => '6281200000002'],
            ['tahun_ajaran_id' => $taReguler->id, 'nis' => '2026003', 'nama_santri' => 'M. Nabil Al-Farisi', 'kamar_asrama' => 'Al-Maliki B1', 'nama_wali' => 'Ibu Siti Aminah', 'no_wa_wali' => '6281200000003'],
            ['tahun_ajaran_id' => $taKeringanan->id, 'nis' => '2026004', 'nama_santri' => 'Zaki Mubarok', 'kamar_asrama' => 'Al-Maliki B2', 'nama_wali' => 'Ibu Fatimah', 'no_wa_wali' => '6281200000004'],
            ['tahun_ajaran_id' => $taReguler->id, 'nis' => '2026005', 'nama_santri' => 'Bagus Setiawan', 'kamar_asrama' => 'Al-Maliki C1', 'nama_wali' => 'Bpk. Eko Prasetyo', 'no_wa_wali' => '6281200000005'],
        ];

        foreach ($santriList as $s) {
            Santri::create($s);
        }
    }
}