<?php

namespace Tests\Feature\Api;

use App\Models\Lead;
use App\Models\Tenant;
use Tests\TestCase;

class TenantWebhookIdempotencyTest extends TestCase
{
    public function test_identical_webhook_payload_within_window_is_processed_once(): void
    {
        $tenant = Tenant::factory()->create([
            'webhook_secret' => 'whsec_test_idempotent',
        ]);

        $body = [
            'event' => 'lead.created',
            'data' => [
                'name' => 'Webhook Dup',
                'email' => 'webhook-dup@example.com',
            ],
        ];

        $headers = ['X-Webhook-Secret' => 'whsec_test_idempotent'];

        $first = $this->postJson("/api/v1/webhooks/{$tenant->id}", $body, $headers);
        $first->assertOk();
        $first->assertJsonPath('success', true);

        $second = $this->postJson("/api/v1/webhooks/{$tenant->id}", $body, $headers);
        $second->assertOk();
        $second->assertJsonPath('message', 'Duplicate webhook ignored');

        $this->assertSame(
            1,
            Lead::where('tenant_id', $tenant->id)->where('email', 'webhook-dup@example.com')->count()
        );
    }
}
