<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Jadwal 03 §8.3, dipicu satu cron `schedule:run` tiap menit. Waktu harian
| dalam WIB. Kunci anti-tumpang dibuat berbatas menit: bawaan 24 jam akan
| menghentikan tugas seharian bila hosting membunuh prosesnya.
*/

Schedule::command('tiara:publish-scheduled')
    ->everyFiveMinutes()
    ->withoutOverlapping(10);

// Tanpa manifest rilis (mesin pengembang) cek ini hanya berisik.
Schedule::command('tiara:integrity-check')
    ->everyFifteenMinutes()
    ->environments(['production', 'staging'])
    ->evenInMaintenanceMode()
    ->withoutOverlapping(15);

Schedule::command('tiara:retention')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(120);

Schedule::command('tiara:backup')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping(180);

Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:00')->timezone('Asia/Jakarta');
Schedule::command('auth:clear-resets')->dailyAt('03:00')->timezone('Asia/Jakarta');
// --force: tanpa ini perintah berhenti di konfirmasi pada APP_ENV=production.
Schedule::command('media-library:clean --force')->dailyAt('03:00')->timezone('Asia/Jakarta');

// Alert bila arsip terbaru lebih tua dari satu hari atau tujuan tidak terjangkau.
Schedule::command('backup:monitor')->dailyAt('06:00')->timezone('Asia/Jakarta');

// Terakhir: bisa berjalan sampai 50 detik dan tidak boleh menunda tugas lain.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()
    ->withoutOverlapping(5);
