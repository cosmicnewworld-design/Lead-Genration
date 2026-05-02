<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\QueueHealthAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

class QueueHealthCheckCommand extends Command
{
    protected $signature = 'queue:health-check {--threshold=25 : Warn when failed jobs exceed this number}';

    protected $description = 'Check failed queue jobs and emit health warnings';

    public function handle(): int
    {
        if (!Schema::hasTable('failed_jobs')) {
            $this->warn('failed_jobs table not found; skipping queue health check.');
            return self::SUCCESS;
        }

        $failedCount = DB::table('failed_jobs')->count();
        $threshold = (int) $this->option('threshold');

        $this->info("Failed jobs: {$failedCount}");

        if ($failedCount > $threshold) {
            Log::warning('Queue health check threshold exceeded', [
                'failed_jobs_count' => $failedCount,
                'threshold' => $threshold,
            ]);

            // Send alert to admins
            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new QueueHealthAlert($failedCount, $threshold));
            }

            $this->error("Queue health degraded: failed jobs ({$failedCount}) > threshold ({$threshold})");
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
