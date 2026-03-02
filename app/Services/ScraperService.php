<?php

namespace App\Services;

use App\Jobs\ScrapeGooglePlacesJob;
use App\Models\Lead;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ScraperService
{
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
            'tenant_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        $tenantId = $validated['tenant_id'] ?? auth()->user()?->tenant_id;

        ScrapeGooglePlacesJob::dispatch($tenantId, $validated['query']);
    }

    /**
     * Use Google Places Text Search API to find businesses and create leads.
     */
    public function searchPlaces(?int $tenantId, string $query): void
    {
        if (!$tenantId) {
            Log::warning('searchPlaces called without tenantId');
            return;
        }

        $apiKey = config('services.google.places_key') ?? env('GOOGLE_PLACES_API_KEY');

        if (!$apiKey) {
            Log::warning('Google Places API key not configured.');
            return;
        }

        $response = Http::get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
            'query' => $query,
            'key' => $apiKey,
        ]);

        if (!$response->successful()) {
            Log::error('Google Places API request failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return;
        }

        $results = $response->json('results', []);

        foreach ($results as $place) {
            $name = $place['name'] ?? null;
            if (!$name) {
                continue;
            }

            $address = $place['formatted_address'] ?? null;
            $phone = null;
            $email = null;

            Lead::updateOrCreate(
                [
                    'tenant_id' => $tenantId,
                    'name' => $name,
                    'email' => $email,
                ],
                [
                    'phone' => $phone,
                    'status' => 'New',
                    'source' => 'google_places:' . $query,
                ]
            );
        }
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
