<?php

namespace App\Services;

use App\Jobs\ScrapeGooglePlacesJob;
use App\Services\LeadSources\GooglePlacesAdapter;
use App\Services\LeadSources\YelpAdapter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ScraperService
{
    public function __construct(
        private LeadIngestionService $leadIngestionService,
        private GooglePlacesAdapter $googlePlacesAdapter,
        private YelpAdapter $yelpAdapter
    ) {
    }

    /**
     * Validate the query and dispatch the scraping job.
     *
     * @param array $data
     * @return void
     * @throws ValidationException
     */
    public function startScraping(array $data): void
    {
        $validator = Validator::make($data, [
            'query' => 'required|string|min:3|max:255',
            'source' => 'nullable|string|in:google_places,yelp',
            'location' => 'nullable|string|max:255',
            'tenant_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        $tenantId = $validated['tenant_id'] ?? auth()->user()?->tenant_id;
        $source = $validated['source'] ?? 'google_places';
        $location = $validated['location'] ?? null;

        if ($source === 'yelp' && !$location) {
            throw ValidationException::withMessages([
                'location' => ['Location is required when source is Yelp.'],
            ]);
        }

        ScrapeGooglePlacesJob::dispatch($tenantId, $validated['query'], $source, $location);
    }

    /**
     * Use Google Places Text Search API to find businesses and create leads.
     */
    /**
     * @return array{created:int,updated:int,skipped:int}
     */
    public function searchPlaces(?int $tenantId, string $query, string $source = 'google_places', ?string $location = null): array
    {
        if (!$tenantId) {
            Log::warning('searchPlaces called without tenantId');
            return ['created' => 0, 'updated' => 0, 'skipped' => 0];
        }

        $adapter = $this->resolveAdapter($source);
        $params = [
            'query' => $query,
            'location' => $location,
        ];

        $results = $adapter->fetch($params);
        $stats = $this->leadIngestionService->ingestFromAdapter($adapter, $tenantId, $results, $params);

        Log::info('Lead scraping run completed', [
            'tenant_id' => $tenantId,
            'source' => $adapter->sourceKey(),
            'query' => $query,
            'location' => $location,
            'stats' => $stats,
        ]);

        return $stats;
    }

    private function resolveAdapter(string $source): GooglePlacesAdapter|YelpAdapter
    {
        return $source === 'yelp' ? $this->yelpAdapter : $this->googlePlacesAdapter;
    }

    public function findLinkedInProfile(string $name, ?string $companyName = null): ?string
    {
        // Placeholder for future integration with a real enrichment provider.
        return null;
    }

    public function findEmail(string $name, ?string $domain = null): ?string
    {
        // Placeholder – would typically call an external enrichment API.
        return null;
    }

    public function verifyEmail(string $email): bool
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        return true;
    }

    public function findSocials(string $website): array
    {
        // Placeholder for scraping social links from a website.
        return [];
    }
}
