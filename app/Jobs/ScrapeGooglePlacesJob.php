<?php

namespace App\Jobs;

use App\Services\ScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class ScrapeGooglePlacesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The search query for Google Places.
     */
    protected string $query;

    /**
     * Tenant ID for which leads will be created.
     */
    protected ?int $tenantId;

    public function __construct(?int $tenantId, string $query)
    {
        $this->tenantId = $tenantId;
        $this->query = $query;
    }

    public function handle(ScraperService $scraperService): void
    {
        try {
            Log::info("Starting Google Places scrape", [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
            ]);

            $scraperService->searchPlaces($this->tenantId, $this->query);

            Log::info("Successfully completed Google Places scrape", [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
            ]);
        } catch (\Exception $e) {
            Log::error("Failed Google Places scrape", [
                'tenant_id' => $this->tenantId,
                'query' => $this->query,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
