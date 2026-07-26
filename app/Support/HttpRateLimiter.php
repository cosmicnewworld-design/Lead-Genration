<?php

namespace App\Support;

use App\Exceptions\RateLimitExceededException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class HttpRateLimiter
{
    /**
     * GET with exponential backoff on HTTP 429 (and optional Retry-After).
     *
     * @throws RateLimitExceededException when retries exhausted
     */
    public static function get(string $url, array $query = [], int $maxAttempts = 5): Response
    {
        return self::sendRequest(fn (PendingRequest $pending) => $pending->get($url, $query), $maxAttempts);
    }

    /**
     * @param callable(PendingRequest): Response $callback
     */
    public static function sendRequest(callable $callback, int $maxAttempts = 5): Response
    {
        $attempt = 0;
        $response = null;

        while ($attempt < $maxAttempts) {
            $pending = Http::timeout(45)->connectTimeout(10);
            $response = $callback($pending);

            if ($response->status() !== 429) {
                return $response;
            }

            $sleepMs = (int) min(30_000, 250 * (2 ** $attempt));
            $retryAfter = $response->header('Retry-After');
            if ($retryAfter !== null && $retryAfter !== '' && is_numeric($retryAfter)) {
                $sleepMs = (int) min(30_000, max(0, (float) $retryAfter) * 1000);
            }

            usleep(max(1, $sleepMs) * 1000);
            $attempt++;
        }

        $last = $response ?? null;
        $status = $last ? $last->status() : 0;

        throw new RateLimitExceededException(
            'Upstream rate limit (HTTP ' . $status . ') after ' . $maxAttempts . ' attempts.',
            $last ? self::parseRetryAfterSeconds($last) : 120
        );
    }

    private static function parseRetryAfterSeconds(Response $response): int
    {
        $header = $response->header('Retry-After');
        if ($header !== null && $header !== '' && is_numeric($header)) {
            return max(1, min(3600, (int) $header));
        }

        return 120;
    }
}
