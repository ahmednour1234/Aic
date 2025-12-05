<?php
namespace App\Console;
use App\Console\Commands\ImportJsonTranslations;
use App\Jobs\AutoLockSubmissions;
use App\Models\Audit;
use Carbon\Carbon;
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
        ImportJsonTranslations::class,
    ];
    
    protected function schedule(Schedule $schedule): void
    {
        $schedule->job(new AutoLockSubmissions)->everyMinute();
    }
}
