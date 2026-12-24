<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Hapus jadwal 7 hari yang sudah lewat + notifikasi admin.
        $schedule->command('schedules:purge-expired')->dailyAt('00:10');

        // Nonaktifkan paket member yang masa aktifnya sudah habis.
        $schedule->command('packages:expire')->hourly();

        // Mulai/akhiri sesi otomatis + tandai tidak hadir 15 menit setelah jam selesai tanpa feedback/progress.
        $schedule->command('workouts:sync-lifecycle')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
