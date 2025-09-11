<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Http\Controllers\SalesController;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Update total sales setiap hari untuk bulan ini
        $schedule->call(function () {
            $salesController = new SalesController();
            $salesController->updateMonthlySales();
        })->daily();

        // Tetap jalanin autodelete
        $schedule->command('orders:autodelete')->cron('0 0 1,15 * *');
    }
    
    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }

    /**
     * Daftar semua custom commands.
     */
    protected $commands = [
        \App\Console\Commands\AutoDeleteOldOrders::class,
    ];
}
