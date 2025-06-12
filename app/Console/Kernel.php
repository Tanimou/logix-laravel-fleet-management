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
        $schedule->command('fleet:check-expired-contracts')->dailyAt('00:00');
        // Register the expired policies notification command to run daily at 00:00
        $schedule->command('notify:expired-policies')->dailyAt('00:00');
        // Register the maintenance schedule notification command to run daily at 00:00
        $schedule->command('notify:maintenance')->dailyAt('00:00');
        // Register the Fleeti GPS sync command to run daily every 5 mn
        $schedule->command('sync:fleeti-gps')->everyFiveMinutes();
        // Register the Okontrol GPS sync command to run daily at 00:00
        $schedule->command('sync:okontrol-gps')->dailyAt('00:00');
        $schedule->command('sync:optimum-gps')->everyFourMinutes();
        $schedule->command('notify:speed-limit')->everyTenMinutes();
        $schedule->command('notify:vehicle-without-driver')->everyTenMinutes();
        $schedule->command('notify:vehicle-without-gps-data')->everyTenMinutes();
        $schedule->command('sync:tracksafe-gps')->everyThreeMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }

    /**
     * Bootstrap the application for artisan commands.
     *
     * @return void
     */
    public function bootstrap()
    {
        parent::bootstrap();

        // Run the fleet contract check when server starts
        if ($this->app->runningInConsole()) {
            $this->call('fleet:check-expired-contracts');
            $this->call('notify:expired-policies');
            $this->call('notify:maintenance');
            $this->call('sync:fleeti-gps');
            $this->call('sync:okontrol-gps');
            $this->call('sync:optimum-gps');
            $this->call('notify:speed-limit');
            $this->call('notify:vehicle-without-driver');
            $this->call('notify:vehicle-without-gps-data');
            $this->call('sync:tracksafe-gps');
        }
    }
}
