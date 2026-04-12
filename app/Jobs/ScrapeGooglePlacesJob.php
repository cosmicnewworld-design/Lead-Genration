<?php

namespace App\Jobs;

use App\Exceptions\RateLimitExceededException;
use App\Models\LeadImportRun;
use App\Services\ScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

class ScrapeGooglePlacesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 6;

    public int $timeout = 300;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [60, 120, 180, 300, 480];
    }

    protected string $query;

    protected string $source;

    protected ?string $location;

    /**
     * When set, links this run to a prior run (manual retry from ops).
     */
    protected ?int $parentRunId = null;

    protected ?int $tenantId;

    protected ?int $importRunId = null;

    public function __construct(
        ?int $tenantId,
        string $query,
        string $source = 'google_places',
        ?string $location = null,
        ?int $parentRunId = null
    ) {
        $this->tenantId = $tenantId;
        $this->query = $query;
        $this->source = $source;
        $this->location = $location;
        $this->parentRunId = $parentRunId;
    }

    public function handle(ScraperService $scraperService): void
    {
        try {
            $this->startImportRun();

            Log::info('Starting lead source scrape', [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
                'source' => $this->source,
                'location' => $this->location,
                'import_run_id' => $this->importRunId,
            ]);

            $stats = $scraperService->searchPlaces($this->tenantId, $this->query, $this->source, $this->location);
            $this->finishImportRun('completed', $stats, null);

            Log::info('Successfully completed lead source scrape', [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
                'source' => $this->source,
                'location' => $this->location,
            ]);
        } catch (RateLimitExceededException $e) {
            if ($this->attempts() < $this->tries) {
                $delay = $e->retryAfterSeconds();
                Log::warning('Lead source scrape rate limited; releasing job', [
                    'tenant_id' => $this->tenantId,
                    'delay_seconds' => $delay,
                    'attempt' => $this->attempts(),
                ]);
                $this->release($delay);

                return;
            }

            $this->finishImportRun('failed', null, $e->getMessage());
            Log::error('Lead source scrape failed after rate limit retries', [
                'tenant_id' => $this->tenantId,
                'error' => $e->getMessage(),
            ]);
        } catch (\Exception $e) {
            $this->finishImportRun('failed', null, $e->getMessage());
            Log::error('Failed lead source scrape', [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
                'source' => $this->source,
                'location' => $this->location,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function backoff(): array
    {
        return [60, 120, 300, 600, 1200];
    }

    public function failed(\Throwable $exception): void
    {
        $this->finishImportRun('failed', null, $exception->getMessage());
        Log::error('ScrapeGooglePlacesJob permanently failed', [
            'tenant_id' => $this->tenantId,
            'query' => $this->query,
            'source' => $this->source,
            'location' => $this->location,
            'error' => $exception->getMessage(),
        ]);
    }

    private function startImportRun(): void
    {
        if (! Schema::hasTable('lead_import_runs')) {
            return;
        }

        if ($this->importRunId) {
            $run = LeadImportRun::find($this->importRunId);
            if ($run) {
                $run->update([
                    'status' => 'running',
                    'error_message' => null,
                    'completed_at' => null,
                    'started_at' => now(),
                ]);

                return;
            }
        }

        $data = [
            'tenant_id' => $this->tenantId,
            'source' => $this->source,
            'query' => $this->query,
            'location' => $this->location,
            'status' => 'running',
            'started_at' => now(),
        ];

        if (Schema::hasColumn('lead_import_runs', 'parent_run_id')) {
            $data['parent_run_id'] = $this->parentRunId;
        }

        $run = LeadImportRun::create($data);
        $this->importRunId = $run->id;
    }

    /**
     * @param  array{created:int,updated:int,skipped:int}|null  $stats
     */
    private function finishImportRun(string $status, ?array $stats, ?string $errorMessage): void
    {
        if (! $this->importRunId || ! Schema::hasTable('lead_import_runs')) {
            return;
        }

        $run = LeadImportRun::find($this->importRunId);
        if (! $run) {
            return;
        }

        $run->status = $status;
        $run->created_count = (int) ($stats['created'] ?? $run->created_count);
        $run->updated_count = (int) ($stats['updated'] ?? $run->updated_count);
        $run->skipped_count = (int) ($stats['skipped'] ?? $run->skipped_count);
        $run->error_message = $errorMessage ? mb_substr($errorMessage, 0, 2000) : null;
        $run->completed_at = in_array($status, ['completed', 'failed'], true) ? now() : null;
        $run->save();
    }
}
