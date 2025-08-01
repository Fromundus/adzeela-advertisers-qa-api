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
        $schedule->command('api:call')->everyMinute();
        // $schedule->command('inspire')->hourly();

        $schedule->command('api:subscription-payment-reminder')
        ->dailyAt('15:00');
        // ->everyMinute();

        $schedule->command('api:update-expired-subscription')
         ->dailyAt('16:00');


        $schedule->command('app:check-inactive-tv-screens')->everyMinute();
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
