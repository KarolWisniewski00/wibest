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
        $schedule->job(new \App\Jobs\SendStartWork)->dailyAt('00:01');
        $schedule->command('rcp:auto-stop')->everyMinute()->withoutOverlapping(10);
        $schedule->job(new \App\Jobs\SendSaturdayHolidayReminders)->dailyAt('09:00')->timezone('Europe/Warsaw');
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
