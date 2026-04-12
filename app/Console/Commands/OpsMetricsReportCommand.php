<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OpsMetricsReportCommand extends Command
{
    protected $signature = 'ops:metrics-report';

    protected $description = 'Print operational metrics summary for webhooks and queue health';

    public function handle(): int
    {
        $metrics = [
            'stripe_processed' => (int) Cache::get('ops:metrics:webhook:stripe:processed', 0),
            'stripe_duplicate' => (int) Cache::get('ops:metrics:webhook:stripe:duplicate', 0),
            'stripe_invalid' => (int) Cache::get('ops:metrics:webhook:stripe:invalid', 0),
            'api_processed' => (int) Cache::get('ops:metrics:webhook:v1:processed', 0),
            'api_duplicate' => (int) Cache::get('ops:metrics:webhook:v1:duplicate', 0),
            'api_invalid' => (int) Cache::get('ops:metrics:webhook:v1:invalid', 0),
            'api_unauthorized' => (int) Cache::get('ops:metrics:webhook:v1:unauthorized', 0),
            'api_failed' => (int) Cache::get('ops:metrics:webhook:v1:failed', 0),
        ];

        $failedJobs = 0;
        if (Schema::hasTable('failed_jobs')) {
            $failedJobs = (int) DB::table('failed_jobs')->count();
        }

        $this->info('Operational Metrics Report');
        $this->line('--------------------------');
        foreach ($metrics as $name => $value) {
            $this->line(sprintf('%s: %d', $name, $value));
        }
        $this->line(sprintf('failed_jobs: %d', $failedJobs));

        if (Schema::hasTable('lead_import_runs')) {
            $this->newLine();
            $this->comment('Lead import runs (summary)');
            $completed = (int) DB::table('lead_import_runs')->where('status', 'completed')->count();
            $failed = (int) DB::table('lead_import_runs')->where('status', 'failed')->count();
            $running = (int) DB::table('lead_import_runs')->where('status', 'running')->count();
            $den = max(1, $completed + $failed);
            $this->line(sprintf('import_runs_completed: %d', $completed));
            $this->line(sprintf('import_runs_failed: %d', $failed));
            $this->line(sprintf('import_runs_running: %d', $running));
            $this->line(sprintf('import_success_rate_pct: %d', (int) round(($completed / $den) * 100)));
        }

        return self::SUCCESS;
    }
}
