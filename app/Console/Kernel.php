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
        // Register the fleet contract check command to run at midnight (00:00)
        $schedule->command('fleet:check-expired-contracts')->dailyAt('00:00')->withoutOverlapping();
        // Register the expired policies notification command to run daily at 01:00
        $schedule->command('notify:expired-policies')->dailyAt('01:00')->withoutOverlapping();
        // Register the maintenance schedule notification command to run daily at 02:00
        $schedule->command('notify:maintenance')->dailyAt('02:00')->withoutOverlapping();
        $schedule->command('sync:yango-trips')->dailyAt('03:00')->withoutOverlapping();
        $schedule->command('sync:tracksafe-gps')->everyTwoMinutes()->withoutOverlapping();
        $schedule->command('sync:optimum-gps')->everyThreeMinutes()->withoutOverlapping();
        $schedule->command('sync:fleeti-gps')->everyFourMinutes()->withoutOverlapping();
        $schedule->command('sync:okontrol-gps')->everyFiveMinutes()->withoutOverlapping();
        $schedule->command('notify:speed-limit')->everyTenMinutes()->withoutOverlapping();
        $schedule->command('notify:vehicles-outside-zone')->everyFifteenMinutes()->withoutOverlapping();
        $schedule->command('notify:vehicles-outside-parking-zone')->everyTwentyMinutes()->withoutOverlapping();
        $schedule->command('notify:working-hours-violations')->everyThirtyMinutes()->withoutOverlapping();
        $schedule->command('notify:absent-drivers')->dailyAt('11:00')->withoutOverlapping();
        $schedule->command('notify:vehicle-without-driver')->dailyAt('10:00')->withoutOverlapping();
        $schedule->command('notify:vehicle-without-gps-data')->everyFifteenMinutes()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }

}
