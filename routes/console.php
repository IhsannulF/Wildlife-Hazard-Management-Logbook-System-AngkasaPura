<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pilar 4: Scheduled inference otomatis setiap pagi
Schedule::command('birdstrike:predict --trigger=terjadwal')
    ->dailyAt('05:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onOneServer();

// PRD v2.1 FR-0.5: Snapshot cuaca bandara tiap 15 menit untuk variabel prediksi bird strike
Schedule::command('weather:snapshot')
    ->everyFifteenMinutes()
    ->withoutOverlapping(10)
    ->onOneServer();

// PRD v2.1 FR-2.8: uji balik bulan lalu tiap tanggal 1 dini hari
Schedule::command('birdstrike:uji-balik')
    ->monthlyOn(1, '02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->onOneServer();

// PRD v2.1 FR-2.3: peluang bird strike per grid per slot dihitung ulang tiap 15 menit, setelah snapshot cuaca
Schedule::command('birdstrike:hitung-peluang')
    ->cron('1,16,31,46 * * * *')
    ->withoutOverlapping(10)
    ->onOneServer();
