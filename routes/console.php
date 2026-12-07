<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// =========================================================
// Self Service API Sync Schedules (Smart Catch-Up)
// =========================================================
// 1. Sync otomatis setiap 30 menit (otomatis mengejar tanggal yang terlewat s/d hari ini)
Schedule::command('sync:selfservice-api --auto --type=DAILY')
    ->everyThirtyMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/selfservice-sync.log'));

// 2. Sync penuh harian pukul 02:00 WIB (memastikan data H-2 s/d hari ini lengkap)
Schedule::command('sync:selfservice-api --days=3 --type=DAILY')
    ->dailyAt('02:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/selfservice-sync.log'));

// =========================================================
// Biometric Monitoring API Sync (Registrasi, Kunjungan, Portir, SPPN)
// =========================================================
// 1. Sync otomatis setiap 30 menit (smart catch-up semua 4 modul)
Schedule::command('sync:biometric-api all --auto --type=DAILY')
    ->everyThirtyMinutes()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/biometric-sync.log'));

// 2. Sync penuh harian pukul 02:15 WIB (H-2 s/d hari ini untuk semua 4 modul)
Schedule::command('sync:biometric-api all --days=3 --type=DAILY')
    ->dailyAt('02:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/biometric-sync.log'));
