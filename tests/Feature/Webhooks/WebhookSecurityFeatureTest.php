<?php

namespace Tests\Feature\Webhooks;

use App\Models\Call;
use App\Models\Lead;
use App\Models\Tenant;
use App\Models\TenantChannelCredential;
use Tests\TestCase;

class WebhookSecurityFeatureTest extends TestCase
{
    public function test_twilio_twiml_rejects_request_without_signature(): void
    {
        $tenant = Tenant::factory()->create();

        $lead = Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'Webhook Lead',
            'email' => 'webhooklead@example.com',
            'status' => 'New',
        ]);

        $call = Call::create([
            'tenant_id' => $tenant->id,
            'lead_id' => $lead->id,
            'provider' => 'twilio',
            'to' => '+911234567890',
            'from' => '+919999999999',
            'status' => 'queued',
        ]);

        $this->get("/twilio/twiml/{$call->id}")
            ->assertStatus(403);
    }

    public function test_whatsapp_verify_accepts_valid_verify_token(): void
    {
        config()->set('services.whatsapp.verify_token', 'test-verify-token');

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=test-verify-token&hub_challenge=12345')
            ->assertOk()
            ->assertSee('12345');
    }

    public function test_whatsapp_verify_accepts_workspace_verify_token(): void
    {
        config()->set('services.whatsapp.verify_token', '');

        $tenant = Tenant::factory()->create();
        TenantChannelCredential::create([
            'tenant_id' => (string) $tenant->id,
            'whatsapp_verify_token' => 'per-tenant-verify',
        ]);

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=per-tenant-verify&hub_challenge=999')
            ->assertOk()
            ->assertSee('999');
    }

    public function test_whatsapp_handle_rejects_invalid_signature_when_secret_configured(): void
    {
        config()->set('services.whatsapp.app_secret', 'secret-key');

        $payload = [
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    ['type' => 'text', 'from' => '911234567890', 'text' => ['body' => 'hello']],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this->postJson('/api/whatsapp/webhook', $payload, [
            'X-Hub-Signature-256' => 'sha256=invalidsignature',
        ])->assertStatus(403);
    }
}
