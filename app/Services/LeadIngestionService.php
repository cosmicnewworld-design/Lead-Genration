<?php

namespace App\Services;

use App\Contracts\LeadSourceAdapter;
use App\Events\LeadCreated;
use App\Models\Lead;

class LeadIngestionService
{
    /**
     * @param iterable<array<string,mixed>> $rawItems
     * @return array{created:int,updated:int,skipped:int}
     */
    public function ingestFromAdapter(LeadSourceAdapter $adapter, ?int $tenantId, iterable $rawItems, array $context = []): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0];

        if (!$tenantId) {
            return ['created' => 0, 'updated' => 0, 'skipped' => is_array($rawItems) ? count($rawItems) : 0];
        }

        foreach ($rawItems as $rawItem) {
            $normalized = $adapter->normalize((array) $rawItem, $context);

            $name = trim((string) ($normalized['name'] ?? ''));
            if ($name === '') {
                $stats['skipped']++;
                continue;
            }

            $source = (string) ($normalized['source'] ?? $adapter->sourceKey());
            $email = trim((string) ($normalized['email'] ?? ''));

            $existing = null;
            if ($email !== '') {
                $existing = Lead::where('tenant_id', $tenantId)->where('email', $email)->first();
            }

            if (!$existing) {
                $existing = Lead::where('tenant_id', $tenantId)
                    ->where('name', $name)
                    ->where('source', $source)
                    ->first();
            }

            $payload = array_merge($normalized, [
                'tenant_id' => $tenantId,
                'name' => $name,
                'status' => $normalized['status'] ?? 'New',
                'email' => $email,
            ]);

            if ($existing) {
                $existing->fill($payload);
                $existing->save();
                $stats['updated']++;
                continue;
            }

            $lead = Lead::create($payload);
            event(new LeadCreated($lead));
            $stats['created']++;
        }

        return $stats;
    }
}
