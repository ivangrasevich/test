<?php

declare(strict_types=1);

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use App\Console\Commands\SyncPaymentStatusesCommand;
use App\Console\Commands\ResetStuckStatementRequestsCommand;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('inspire')->hourly();

        $schedule->command(SyncPaymentStatusesCommand::class)
            ->everyFiveMinutes()
            ->withoutOverlapping(10) // release lock after 10 minutes so a crashed worker does not block forever
            ->runInBackground();

        $schedule->command(ResetStuckStatementRequestsCommand::class)
            ->everyFiveMinutes()
            ->withoutOverlapping(5)
            ->runInBackground();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
