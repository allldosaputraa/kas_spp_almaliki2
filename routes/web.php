<?php

use App\Http\Controllers\AuditRekonsiliasiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasOperasionalController;
use App\Http\Controllers\KategoriKasController;
use App\Http\Controllers\PembayaranSppController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\TahunAjaranController;
use App\Http\Controllers\WaliPortalController;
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

    // Akses Lihat & Cetak (Bendahara & Pengasuh)
    Route::get('/spp', [PembayaranSppController::class, 'index'])->name('spp.index');
    Route::get('/spp/{pembayaranSpp}/kuitansi-pdf', [WaliPortalController::class, 'kuitansiPdfAdmin'])->name('spp.kuitansi.pdf');
    Route::get('/kas', [KasOperasionalController::class, 'index'])->name('kas.index');
    Route::get('/audit', [AuditRekonsiliasiController::class, 'index'])->name('audit.index');

    // Akses Pengesahan Rekonsiliasi Tutup Buku (Khusus Pengasuh)
    Route::middleware('role:pengasuh')->group(function () {
        Route::post('/audit/rekonsiliasi', [AuditRekonsiliasiController::class, 'storeRekonsiliasi'])->name('audit.rekonsiliasi.store');
    });

    // Akses Kelola Transaksi, Master & Void (Khusus Bendahara)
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
    });
});