<?php

namespace App\Jobs;

use App\Models\Lead;
use App\Services\ScraperService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class EnrichLeadJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /**
     * @return list<int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public Lead $lead;

    /**
     * Create a new job instance.
     *
     * @param Lead $lead
     */
    public function __construct(Lead $lead)
    {
        $this->lead = $lead;
    }

    /**
     * Execute the job.
     *
     * This job enriches a lead with additional information, such as their LinkedIn profile, email address, and social media links.
     *
     * @param ScraperService $scraperService
     * @return void
     */
    public function handle(ScraperService $scraperService): void
    {
        $enrichment = $this->lead->enrichment_data ?? [];
        $companyName = $this->lead->company;
        $website = $this->lead->website;

        // LinkedIn lookup
        $linkedinProfile = $scraperService->findLinkedInProfile($this->lead->name, $companyName);
        if ($linkedinProfile) {
            $enrichment['linkedin_profile'] = $linkedinProfile;
        }

        // Email guess + verify
        if (empty($this->lead->email) && $website) {
            $domain = parse_url((string) $website, PHP_URL_HOST) ?: null;
            $email = $scraperService->findEmail($this->lead->name, $domain);
            if ($email && $scraperService->verifyEmail($email)) {
                $this->lead->email = $email;
                $this->lead->email_verified_at = now();
            }
        }

        // Social links extraction
        if ($website) {
            $socials = $scraperService->findSocials((string) $website);
            if (!empty($socials)) {
                $enrichment['socials'] = $socials;
            }
        }

        $this->lead->enrichment_data = $enrichment;
        $this->lead->save();
    }

    public function backoff(): array
    {
        return [60, 180, 600];
    }
}
