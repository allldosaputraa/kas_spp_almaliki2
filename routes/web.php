<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KasOperasionalController;
use App\Http\Controllers\KategoriKasController;
use App\Http\Controllers\PembayaranSppController;
use App\Http\Controllers\SantriController;
use App\Http\Controllers\TahunAjaranController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Akses Lihat (Bendahara & Pengasuh)
    Route::get('/spp', [PembayaranSppController::class, 'index'])->name('spp.index');
    Route::get('/kas', [KasOperasionalController::class, 'index'])->name('kas.index');

    // Akses Kelola (Khusus Bendahara)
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

        Route::post('/kas', [KasOperasionalController::class, 'store'])->name('kas.store');
    });
});