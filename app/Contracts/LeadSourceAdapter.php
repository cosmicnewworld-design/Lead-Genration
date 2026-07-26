<?php

namespace App\Contracts;

interface LeadSourceAdapter
{
    /**
     * Fetch raw leads from external provider.
     *
     * @return iterable<array<string, mixed>>
     */
    public function fetch(array $params): iterable;

    /**
     * Normalize raw provider payload to internal lead shape.
     *
     * @return array<string, mixed>
     */
    public function normalize(array $raw, array $context = []): array;

    /**
     * Stable source key used in request payloads.
     */
    public function sourceKey(): string;
}
