<?php

use App\Http\Controllers\AuditRekonsiliasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasOperasionalController;
use App\Http\Controllers\KategoriKasController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\PembayaranSppController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\WaliPortalController;
use App\Http\Controllers\WhatsappController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// =========================================================================
// RUTE PUBLIK (TANPA LOGIN): PORTAL MAGIC LINK WALI & VERIFIKASI QR CODE
// =========================================================================
Route::get('/wali/tagihan/{magic_token}', [WaliPortalController::class, 'tagihan'])->name('wali.tagihan');
Route::post('/wali/tagihan/{magic_token}/unggah-bukti', [WaliPortalController::class, 'unggahBukti'])->name('wali.unggah-bukti');
Route::get('/wali/kuitansi/{magic_token}/pdf', [WaliPortalController::class, 'kuitansiPdf'])->name('wali.kuitansi.pdf');
Route::get('/wali/rekap/{magic_token}/pdf', [WaliPortalController::class, 'rekapPdf'])->name('wali.rekap.pdf');
Route::get('/verifikasi/{qr_hash}', [WaliPortalController::class, 'verifikasi'])->name('verifikasi.kuitansi');

// =========================================================================
// AUTENTIKASI PENGURUS (BENDAHARA & PENGASUH)
// =========================================================================
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// =========================================================================
// HALAMAN TERAUTENTIKASI (BENDAHARA & PENGASUH)
// =========================================================================
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profil', [ProfilController::class, 'edit'])->name('profil.edit');
    Route::put('/profil', [ProfilController::class, 'update'])->name('profil.update');

    // Akses Lihat, Audit & Cetak Laporan (Bendahara & Pengasuh)
    Route::get('/spp', [PembayaranSppController::class, 'index'])->name('spp.index');
    Route::get('/spp/{pembayaranSpp}/kuitansi-pdf', [WaliPortalController::class, 'kuitansiPdfAdmin'])->name('spp.kuitansi.pdf');
    Route::get('/kas', [KasOperasionalController::class, 'index'])->name('kas.index');
    Route::get('/audit', [AuditRekonsiliasiController::class, 'index'])->name('audit.index');
    Route::get('/whatsapp', [WhatsappController::class, 'index'])->name('whatsapp.index');

    Route::prefix('laporan')->name('laporan.')->group(function () {
        Route::get('/', [LaporanController::class, 'index'])->name('index');
        Route::get('/buku-besar/pdf', [LaporanController::class, 'bukuBesarPdf'])->name('buku-besar.pdf');
        Route::get('/buku-besar/excel', [LaporanController::class, 'bukuBesarExcel'])->name('buku-besar.excel');
        Route::get('/spp/pdf', [LaporanController::class, 'tunggakanSppPdf'])->name('spp.pdf');
        Route::get('/spp/excel', [LaporanController::class, 'tunggakanSppExcel'])->name('spp.excel');
    });

    // Akses Pengesahan Rekonsiliasi Tutup Buku (Khusus Pengasuh)
    Route::middleware('role:pengasuh')->group(function () {
        Route::post('/audit/rekonsiliasi', [AuditRekonsiliasiController::class, 'storeRekonsiliasi'])->name('audit.rekonsiliasi.store');
    });

    // Akses Kelola Transaksi, Master, Void & WhatsApp Outbound (Khusus Bendahara)
    Route::middleware('role:bendahara')->group(function () {
        Route::prefix('master')->group(function () {
            Route::resource('tahun-ajaran', TahunAjaranController::class)->except(['create', 'show', 'edit']);
            Route::resource('santri', SantriController::class)->except(['create', 'show', 'edit']);
            Route::resource('kategori-kas', KategoriKasController::class)->except(['create', 'show', 'edit']);
        });

        Route::post('/spp/generate', [PembayaranSppController::class, 'generate'])->name('spp.generate');
        Route::post('/spp/{pembayaranSpp}/bayar-tunai', [PembayaranSppController::class, 'bayarTunai'])->name('spp.bayar-tunai');
        Route::post('/spp/{pembayaranSpp}/unggah-bukti', [PembayaranSppController::class, 'unggahBukti'])->name('spp.unggah-bukti');
        Route::post('/spp/{pembayaranSpp}/verifikasi', [PembayaranSppController::class, 'verifikasi'])->name('spp.verifikasi');
        Route::post('/spp/{pembayaranSpp}/void', [PembayaranSppController::class, 'voidPelunasan'])->name('spp.void');

        Route::post('/kas', [KasOperasionalController::class, 'store'])->name('kas.store');
        Route::post('/kas/{kasOperasional}/void', [KasOperasionalController::class, 'void'])->name('kas.void');

        Route::post('/whatsapp/kirim-satuan/{pembayaranSpp}', [WhatsappController::class, 'kirimTagihanSatuan'])->name('whatsapp.kirim-satuan');
        Route::post('/whatsapp/pengingat-massal', [WhatsappController::class, 'jalankanPengingatMassal'])->name('whatsapp.pengingat-massal');
        Route::post('/whatsapp/ringkasan-pengasuh', [WhatsappController::class, 'kirimRingkasanPengasuh'])->name('whatsapp.ringkasan-pengasuh');
        Route::post('/whatsapp/simulasi-webhook', [WhatsappController::class, 'simulasiWebhook'])->name('whatsapp.simulasi-webhook');
    });
});