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
        // $schedule->command('inspire')->hourly();
        $schedule->command('orders:update-status')->daily();
        // Tạm tắt tự động tạo Sale tháng; bỏ comment để bật lại.
        // $schedule->command('monthly-sales:ensure-current')
        //     ->daily()
        //     ->timezone(\App\Services\MonthlySaleService::TIMEZONE)
        //     ->withoutOverlapping();
        // $schedule->command('orders:update-status')->everyMinute();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
