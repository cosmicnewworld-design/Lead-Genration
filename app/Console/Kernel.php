<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        //
    ];

    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();
        $schedule->command('lead:send-digest')->weekly()->mondays()->at('09:00');
        $schedule->command('campaigns:send-health-digest')->weekly()->mondays()->at('09:15');
        $schedule->command('campaigns:escalate-alerts')->everyThirtyMinutes();
        $schedule->command('queue:health-check --threshold=25')->everyTenMinutes();
        $schedule->command('ops:metrics-report')->hourly();
        $schedule->command('ops:scorecard')->weekly()->mondays()->at('08:00');
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
