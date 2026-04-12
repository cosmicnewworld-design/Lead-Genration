<?php

namespace App\Services\LeadSources;

use App\Contracts\LeadSourceAdapter;
use App\Support\HttpRateLimiter;
use Illuminate\Http\Client\PendingRequest;

class YelpAdapter implements LeadSourceAdapter
{
    public function sourceKey(): string
    {
        return 'yelp';
    }

    public function fetch(array $params): iterable
    {
        $apiKey = (string) config('services.yelp.api_key');
        $term = (string) ($params['query'] ?? '');
        $location = (string) ($params['location'] ?? '');

        if ($apiKey === '' || $term === '' || $location === '') {
            return [];
        }

        $url = rtrim((string) config('services.yelp.base_url', 'https://api.yelp.com/v3'), '/') . '/businesses/search';
        $query = [
            'term' => $term,
            'location' => $location,
            'limit' => min(50, max(1, (int) ($params['limit'] ?? 20))),
        ];

        $response = HttpRateLimiter::sendRequest(function (PendingRequest $pending) use ($apiKey, $url, $query) {
            return $pending->withToken($apiKey)->acceptJson()->get($url, $query);
        });

        if (! $response->successful()) {
            return [];
        }

        return (array) $response->json('businesses', []);
    }

    public function normalize(array $raw, array $context = []): array
    {
        $term = (string) ($context['query'] ?? '');

        return [
            'name' => (string) ($raw['name'] ?? ''),
            'email' => '',
            'phone' => (string) ($raw['display_phone'] ?? $raw['phone'] ?? ''),
            'website' => (string) ($raw['url'] ?? ''),
            'source' => $term !== '' ? "yelp:{$term}" : 'yelp',
            'status' => 'New',
            'notes' => isset($raw['location']['display_address']) && is_array($raw['location']['display_address'])
                ? implode(', ', $raw['location']['display_address'])
                : null,
            'custom_fields' => array_filter([
                'yelp_id' => $raw['id'] ?? null,
                'rating' => $raw['rating'] ?? null,
                'review_count' => $raw['review_count'] ?? null,
                'categories' => isset($raw['categories']) && is_array($raw['categories'])
                    ? array_values(array_filter(array_map(fn ($category) => $category['title'] ?? null, $raw['categories'])))
                    : [],
            ], fn ($value) => $value !== null && $value !== ''),
        ];
    }
}
