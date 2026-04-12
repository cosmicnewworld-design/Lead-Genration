<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class OpsScorecardCommand extends Command
{
    protected $signature = 'ops:scorecard
                            {--json : Output machine-readable JSON}
                            {--strict : Exit with failure if any alert threshold is breached}';

    protected $description = 'Weekly-style ops scorecard: webhooks, queue, lead imports, alerts';

    public function handle(): int
    {
        $payload = $this->buildPayload();
        $alerts = $this->evaluateAlerts($payload);

        if ($this->option('json')) {
            $this->line(json_encode([
                'generated_at' => now()->toIso8601String(),
                'metrics' => $payload,
                'alerts' => $alerts,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return $this->finish($alerts);
        }

        $this->info('Ops Scorecard — ' . now()->toDateTimeString());
        $this->newLine();

        $w = $payload['webhooks'];
        $this->line(sprintf('%-38s %s', 'Stripe processed', $w['stripe_processed']));
        $this->line(sprintf('%-38s %s', 'Stripe duplicate', $w['stripe_duplicate']));
        $this->line(sprintf('%-38s %s', 'API v1 processed', $w['api_processed']));
        $this->line(sprintf('%-38s %s', 'API v1 failed', $w['api_failed']));
        $this->line(sprintf('%-38s %s', 'Failed jobs (queue)', $payload['queue']['failed_jobs']));

        if (! empty($payload['imports'])) {
            $this->newLine();
            $this->comment('Lead imports');
            foreach ($payload['imports'] as $k => $v) {
                $this->line(sprintf('%-38s %s', $k, (string) $v));
            }
        }

        if ($alerts !== []) {
            $this->newLine();
            foreach ($alerts as $a) {
                $this->warn($a);
            }
            Log::warning('Ops scorecard alerts', ['alerts' => $alerts, 'metrics' => $payload]);
        } else {
            $this->newLine();
            $this->info('No threshold alerts.');
        }

        return $this->finish($alerts);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildPayload(): array
    {
        $webhooks = [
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

        $imports = [];
        if (Schema::hasTable('lead_import_runs')) {
            $total = (int) DB::table('lead_import_runs')->count();
            $completed = (int) DB::table('lead_import_runs')->where('status', 'completed')->count();
            $failed = (int) DB::table('lead_import_runs')->where('status', 'failed')->count();
            $running = (int) DB::table('lead_import_runs')->where('status', 'running')->count();
            $den = max(1, $completed + $failed);
            $imports = [
                'runs_total' => $total,
                'runs_completed' => $completed,
                'runs_failed' => $failed,
                'runs_running' => $running,
                'success_rate_pct' => (int) round(($completed / $den) * 100),
            ];

            $recent = DB::table('lead_import_runs')
                ->where('status', 'completed')
                ->whereNotNull('started_at')
                ->whereNotNull('completed_at')
                ->orderByDesc('id')
                ->limit(30)
                ->get(['started_at', 'completed_at']);

            if ($recent->isNotEmpty()) {
                $seconds = [];
                foreach ($recent as $row) {
                    $start = strtotime((string) $row->started_at);
                    $end = strtotime((string) $row->completed_at);
                    if ($start && $end && $end >= $start) {
                        $seconds[] = $end - $start;
                    }
                }
                if ($seconds !== []) {
                    $imports['avg_duration_seconds_recent_30'] = (int) round(array_sum($seconds) / count($seconds));
                }
            }
        }

        return [
            'webhooks' => $webhooks,
            'queue' => [
                'failed_jobs' => $failedJobs,
            ],
            'imports' => $imports,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return list<string>
     */
    private function evaluateAlerts(array $payload): array
    {
        $alerts = [];
        $failedJobs = (int) ($payload['queue']['failed_jobs'] ?? 0);
        if ($failedJobs > 25) {
            $alerts[] = "ALERT: failed_jobs ({$failedJobs}) > 25 — check queue workers and recent exceptions.";
        }

        $imports = $payload['imports'] ?? [];
        if ($imports !== []) {
            $rate = (int) ($imports['success_rate_pct'] ?? 100);
            if ($rate < 80 && (($imports['runs_completed'] ?? 0) + ($imports['runs_failed'] ?? 0)) >= 5) {
                $alerts[] = "ALERT: import success rate ({$rate}%) < 80% — review Admin Ops Health + API keys / rate limits.";
            }
            if (($imports['runs_running'] ?? 0) > 10) {
                $alerts[] = 'ALERT: many import runs stuck in running — verify workers and stuck jobs.';
            }
        }

        $apiFailed = (int) ($payload['webhooks']['api_failed'] ?? 0);
        $apiProcessed = (int) ($payload['webhooks']['api_processed'] ?? 0);
        if ($apiProcessed + $apiFailed > 50 && $apiFailed > max(5, (int) ($apiProcessed * 0.05))) {
            $alerts[] = 'ALERT: elevated API webhook failure rate — verify signatures and tenant routing.';
        }

        return $alerts;
    }

    /**
     * @param  list<string>  $alerts
     */
    private function finish(array $alerts): int
    {
        if ($this->option('strict') && $alerts !== []) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
