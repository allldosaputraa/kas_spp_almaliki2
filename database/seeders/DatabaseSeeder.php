<?php

namespace Database\Seeders;

use App\Models\KategoriKas;
use App\Models\User;
use App\Services\WhatsappService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Ambil nomor WA dari .env hanya jika valid (minimal 10 digit) agar tidak tersimpan "628"
        $waRaw = trim((string) env('WA_TEST_NUMBER', ''));
        $waClean = $waRaw !== '' ? WhatsappService::formatNomorWa($waRaw) : '';
        $waPengurus = strlen($waClean) >= 10 ? $waClean : null;

        // 1. Akun Login Pengurus Wajib (Bendahara & Pengasuh)
        User::create([
            'name' => 'Bendahara PP Al-Maliki 2',
            'username' => 'bendahara',
            'email' => 'bendahara@almaliki2.ponpes.id',
            'password' => Hash::make('bendahara123'),
            'role' => 'bendahara',
            'no_wa' => $waPengurus,
        ]);

        User::create([
            'name' => "KH. M. Syifa' Malik Hamid, M.Pd.I.",
            'username' => 'pengasuh',
            'email' => 'pengasuh@almaliki2.ponpes.id',
            'password' => Hash::make('pengasuh123'),
            'role' => 'pengasuh',
            'no_wa' => $waPengurus,
        ]);

        // 2. Satu Kategori Wajib Sistem untuk Sinkronisasi Otomatis SPP -> Buku Kas Umum
        KategoriKas::create([
            'kode_kategori' => 'KM-01',
            'nama_kategori' => 'Pembayaran SPP Santri',
            'jenis' => 'masuk',
            'keterangan' => 'Kategori wajib sistem (terisi otomatis saat pelunasan SPP)',
        ]);
    }
}