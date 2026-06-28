<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(\Illuminate\Console\Scheduling\Schedule $schedule)
    {
        // ping otomatis tiap 5 menit
        $schedule->command('ping:switches')->everyMinute();

        $schedule->command('summary:build')
             ->dailyAt('00:05')
             ->withoutOverlapping()
             ->runInBackground();

        $schedule->command('summary:build --date=' . now()->toDateString())
             ->hourly()
             ->withoutOverlapping()
             ->runInBackground();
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
