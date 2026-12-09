<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cron Job Pengingat Tagihan SPP Otomatis (Anti-Pengingat Ganda + Queue Delay 5-10 detik)
Schedule::command('spp:kirim-pengingat')
    ->monthlyOn(10, '08:00')
    ->timezone('Asia/Jakarta');

Schedule::command('spp:kirim-pengingat')
    ->monthlyOn(15, '08:00')
    ->timezone('Asia/Jakarta');

Schedule::command('spp:kirim-pengingat')
    ->monthlyOn(20, '08:00')
    ->timezone('Asia/Jakarta');