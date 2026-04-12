<?php

namespace App\Services\LeadSources;

use App\Contracts\LeadSourceAdapter;
use App\Support\HttpRateLimiter;

class GooglePlacesAdapter implements LeadSourceAdapter
{
    public function sourceKey(): string
    {
        return 'google_places';
    }

    public function fetch(array $params): iterable
    {
        $query = (string) ($params['query'] ?? '');
        $apiKey = (string) config('services.google.places_key');

        if ($query === '' || $apiKey === '') {
            return [];
        }

        $response = HttpRateLimiter::get('https://maps.googleapis.com/maps/api/place/textsearch/json', [
            'query' => $query,
            'key' => $apiKey,
        ]);

        if (! $response->successful()) {
            return [];
        }

        return (array) $response->json('results', []);
    }

    public function normalize(array $raw, array $context = []): array
    {
        $query = (string) ($context['query'] ?? '');
        $name = (string) ($raw['name'] ?? '');
        $placeId = $raw['place_id'] ?? null;

        $website = $raw['website'] ?? null;
        $phone = $raw['formatted_phone_number'] ?? null;

        if ($placeId && (!$website || !$phone)) {
            $apiKey = (string) config('services.google.places_key');
            if ($apiKey !== '') {
                $detailsResponse = HttpRateLimiter::get('https://maps.googleapis.com/maps/api/place/details/json', [
                    'place_id' => $placeId,
                    'key' => $apiKey,
                    'fields' => 'formatted_phone_number,website,international_phone_number',
                ]);

                if ($detailsResponse->successful()) {
                    $details = (array) $detailsResponse->json('result', []);
                    $phone = $phone ?? ($details['formatted_phone_number'] ?? $details['international_phone_number'] ?? null);
                    $website = $website ?? ($details['website'] ?? null);
                }
            }
        }

        return [
            'name' => $name,
            'email' => '',
            'phone' => $phone,
            'website' => $website,
            'source' => $query !== '' ? "google_places:{$query}" : 'google_places',
            'status' => 'New',
            'notes' => $raw['formatted_address'] ?? null,
            'custom_fields' => array_filter([
                'google_place_id' => $placeId,
                'rating' => $raw['rating'] ?? null,
                'user_ratings_total' => $raw['user_ratings_total'] ?? null,
            ], fn ($value) => $value !== null && $value !== ''),
        ];
    }
}
