<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Self Service API Sync Schedules
// Sync harian full (kemarin + hari ini) jam 02:00 WIB
Schedule::command('sync:selfservice-api --days=2 --type=DAILY')
    ->dailyAt('02:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/selfservice-sync.log'));

// Sync ringan setiap 2 jam (jam kerja 08-17) untuk data hari ini saja
Schedule::command('sync:selfservice-api --days=1 --type=DAILY')
    ->cron('0 8-17/2 * * *')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/selfservice-sync.log'));
