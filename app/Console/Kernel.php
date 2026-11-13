<?php

namespace App\Console;

use App\Models\SearchQuery;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Journal des recherches : purge au-delà de 13 mois (SearchQuery::RETENTION_MONTHS).
        $schedule->command('model:prune', ['--model' => [SearchQuery::class]])->daily();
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
