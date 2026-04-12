<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\ScraperService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class FindLeadLinkedInProfileJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 90;

    protected $lead;

    /**
     * Create a new job instance.
     *
     * @param Lead $lead
     * @return void
     */
    public function __construct(Lead $lead)
    {
        $this->lead = $lead;
    }

    /**
     * Execute the job.
     *
     * @param ScraperService $scraperService
     * @return void
     */
    public function handle(ScraperService $scraperService): void
    {
        if (empty($this->lead->name) || empty($this->lead->company)) {
            return;
        }

        try {
            Log::info("Finding LinkedIn profile for lead: {$this->lead->id}");
            $profileUrl = $scraperService->findLinkedInProfile($this->lead->name, $this->lead->company);

            if ($profileUrl) {
                $enrichment = $this->lead->enrichment_data ?? [];
                $enrichment['linkedin_profile'] = $profileUrl;

                $this->lead->update(['enrichment_data' => $enrichment]);
                Log::info("LinkedIn profile found for lead: {$this->lead->id}");
            }
        } catch (\Exception $e) {
            Log::error("LinkedIn profile lookup failed for lead: {$this->lead->id}. Error: " . $e->getMessage());
        }
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }
}
