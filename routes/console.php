<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Otomatisasi tanda Alfa presensi sholat korlap setiap 10 menit
Schedule::command('absensi:auto-alfa')->everyTenMinutes();

// Pengingat otomatis H-1 agenda kegiatan pondok (setiap hari jam 07:00)
Artisan::command('agenda:ingatkan-h1', function (\App\Services\AgendaReminderService $service) {
    $count = $service->kirimPengingatHMinusSatu();
    $this->info("Pengingat H-1 agenda terkirim: {$count}");
})->purpose('Kirim pengingat H-1 untuk agenda aktif yang jatuh esok hari');

Schedule::command('agenda:ingatkan-h1')->dailyAt('07:00');

