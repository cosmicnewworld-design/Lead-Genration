<?php

namespace Tests\Feature\Api;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class WebhookReplayTest extends TestCase
{
    use RefreshDatabase;

    public function test_webhook_idempotency_with_key(): void
    {
        $tenant = Tenant::factory()->create(['webhook_secret' => 'secret123']);

        $payload = [
            'event' => 'lead.created',
            'data' => ['name' => 'Test'],
        ];

        // First request
        $response = $this->postJson("/api/v1/webhooks/{$tenant->id}", $payload, [
            'X-Webhook-Secret' => 'secret123',
            'Idempotency-Key' => 'test-key-123',
        ]);
        $response->assertStatus(200);

        // Duplicate request
        $response = $this->postJson("/api/v1/webhooks/{$tenant->id}", $payload, [
            'X-Webhook-Secret' => 'secret123',
            'Idempotency-Key' => 'test-key-123',
        ]);
        $response->assertStatus(200)
            ->assertJson(['message' => 'Duplicate webhook ignored']);
    }
}