<?php

namespace Tests\Feature\Integration;

use App\Models\Campaign;
use App\Models\Tenant;
use App\Models\TenantChannelCredential;
use App\Models\User;
use App\Services\WhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Integration Test: BYOK WhatsApp (Multi-Tenant)
 *
 * Test that:
 * 1. WhatsAppService::sendTextForTenant() respects tenant BYOK credentials
 * 2. EscalateCampaignAlertsCommand uses per-tenant credentials
 * 3. Fallback to global .env when tenant has no credentials
 * 4. app:preflight detects BYOK setup correctly
 */
class BYOKWhatsAppIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Tenant $tenant1;
    protected Tenant $tenant2;
    protected User $user1;
    protected Campaign $campaign1;

    protected function setUp(): void
    {
        parent::setUp();

        // Create two tenants with separate configs
        $this->tenant1 = Tenant::factory()->create(['name' => 'Tenant 1']);
        $this->tenant2 = Tenant::factory()->create(['name' => 'Tenant 2']);

        $this->user1 = User::factory()->create([
            'tenant_id' => $this->tenant1->id,
            'role' => 'admin',
        ]);

        $this->campaign1 = Campaign::factory()->create([
            'tenant_id' => $this->tenant1->id,
        ]);

        Http::fake([
            'https://graph.facebook.com/*' => Http::response(
                ['messages' => [['id' => 'wamid.123']]],
                200
            ),
        ]);
    }

    /**
     * Test: sendTextForTenant uses tenant BYOK credentials
     */
    public function test_send_text_for_tenant_uses_byok_token(): void
    {
        // Tenant 1 has BYOK credentials
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'tenant1-token-12345',
            'whatsapp_phone_number_id' => '111111111',
            'whatsapp_verify_token' => 'verify1',
            'whatsapp_app_secret' => 'secret1',
        ]);

        $service = app(WhatsAppService::class);
        $result = $service->sendTextForTenant(
            $this->tenant1->id,
            '919876543210',
            'Hello from Tenant 1'
        );

        $this->assertTrue($result);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/111111111/messages')
                && $request->hasHeader('Authorization', 'Bearer tenant1-token-12345');
        });
    }

    /**
     * Test: sendTextForTenant falls back to global .env when no BYOK
     */
    public function test_send_text_for_tenant_fallback_to_env(): void
    {
        // Tenant 2 has NO BYOK credentials
        config(['services.whatsapp.token' => 'global-env-token']);
        config(['services.whatsapp.phone_number_id' => '999999999']);

        $service = app(WhatsAppService::class);
        $result = $service->sendTextForTenant(
            $this->tenant2->id,
            '919876543210',
            'Hello from Tenant 2 (using global)'
        );

        $this->assertTrue($result);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/999999999/messages')
                && $request->hasHeader('Authorization', 'Bearer global-env-token');
        });
    }

    /**
     * Test: Different tenants can have completely different WhatsApp accounts
     */
    public function test_multiple_tenants_isolated_whatsapp_accounts(): void
    {
        // Tenant 1
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'token_tenant1',
            'whatsapp_phone_number_id' => '111',
            'whatsapp_verify_token' => 'verify1',
            'whatsapp_app_secret' => 'secret1',
        ]);

        // Tenant 2
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant2->id,
            'whatsapp_access_token' => 'token_tenant2',
            'whatsapp_phone_number_id' => '222',
            'whatsapp_verify_token' => 'verify2',
            'whatsapp_app_secret' => 'secret2',
        ]);

        $service = app(WhatsAppService::class);

        // Send from Tenant 1
        $result1 = $service->sendTextForTenant($this->tenant1->id, '+919876543210', 'T1');
        $this->assertTrue($result1);

        // Send from Tenant 2
        $result2 = $service->sendTextForTenant($this->tenant2->id, '+919876543211', 'T2');
        $this->assertTrue($result2);

        // Verify different tokens were used
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/111/messages')
                && $request->hasHeader('Authorization', 'Bearer token_tenant1');
        });

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/222/messages')
                && $request->hasHeader('Authorization', 'Bearer token_tenant2');
        });
    }

    /**
     * Test: EscalateCampaignAlertsCommand uses per-tenant WhatsApp
     */
    public function test_escalate_alerts_command_uses_tenant_whatsapp(): void
    {
        // Setup campaign with alerts
        $this->campaign1->update([
            'status' => 'active',
            'alerts_enabled' => true,
        ]);

        // Tenant 1 has WhatsApp
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'escalate-token',
            'whatsapp_phone_number_id' => '333',
            'whatsapp_verify_token' => 'verify',
            'whatsapp_app_secret' => 'secret',
        ]);

        // Mock WhatsAppService to track calls
        $whatsappMock = $this->mock(WhatsAppService::class);
        $whatsappMock->shouldReceive('sendTextForTenant')
            ->once()
            ->with($this->tenant1->id, env('ALERT_ESCALATION_WHATSAPP_TO'), \Mockery::any())
            ->andReturn(true);

        $this->artisan('campaigns:escalate-alerts --minutes=1')
            ->assertExitCode(0);

        $whatsappMock->shouldHaveReceived('sendTextForTenant');
    }

    /**
     * Test: app:preflight checks BYOK credentials in DB
     */
    public function test_preflight_detects_byok_whatsapp(): void
    {
        // Clear global env WhatsApp config
        config(['services.whatsapp.token' => '']);
        config(['services.whatsapp.phone_number_id' => '']);
        config(['services.whatsapp.verify_token' => '']);

        // But tenant has BYOK setup
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'preflight-token',
            'whatsapp_phone_number_id' => '444',
            'whatsapp_verify_token' => 'verify',
            'whatsapp_app_secret' => 'secret',
        ]);

        // preflight should pass because BYOK exists
        $this->artisan('app:preflight')
            ->assertExitCode(0);
    }

    /**
     * Test: WhatsApp phone_number_id is globally unique across tenants
     */
    public function test_whatsapp_phone_number_id_globally_unique(): void
    {
        TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_phone_number_id' => '555',
            'whatsapp_access_token' => 'token1',
        ]);

        // Trying to use same phone_number_id for Tenant 2 should fail
        $this->expectException(\Illuminate\Database\QueryException::class);

        TenantChannelCredential::create([
            'tenant_id' => $this->tenant2->id,
            'whatsapp_phone_number_id' => '555', // Duplicate!
            'whatsapp_access_token' => 'token2',
        ]);
    }

    /**
     * Test: Credentials are encrypted in database
     */
    public function test_whatsapp_credentials_encrypted_in_db(): void
    {
        $credential = TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'secret_plaintext_token',
            'whatsapp_app_secret' => 'secret_app_secret',
            'whatsapp_phone_number_id' => '666',
        ]);

        // Raw DB query shows encrypted data
        $raw = \DB::table('tenant_channel_credentials')
            ->where('tenant_id', $this->tenant1->id)
            ->first();

        // Encrypted fields should NOT match plaintext
        $this->assertNotEquals('secret_plaintext_token', $raw->whatsapp_access_token);
        $this->assertNotEquals('secret_app_secret', $raw->whatsapp_app_secret);

        // Plain field (phone_number_id) should be readable
        $this->assertEquals('666', $raw->whatsapp_phone_number_id);

        // But model should decrypt on access
        $credential->refresh();
        $this->assertEquals('secret_plaintext_token', $credential->whatsapp_access_token);
    }

    /**
     * Test: hasWhatsApp() validation
     */
    public function test_has_whatsapp_validation(): void
    {
        // Incomplete setup (missing phone_number_id)
        $credential = TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'token_only',
        ]);

        $this->assertFalse($credential->hasWhatsApp());

        // Complete setup
        $complete = TenantChannelCredential::create([
            'tenant_id' => $this->tenant2->id,
            'whatsapp_access_token' => 'token',
            'whatsapp_phone_number_id' => '777',
        ]);

        $this->assertTrue($complete->hasWhatsApp());
    }

    /**
     * Test: Clear WhatsApp credentials
     */
    public function test_clear_whatsapp_credentials(): void
    {
        $credential = TenantChannelCredential::create([
            'tenant_id' => $this->tenant1->id,
            'whatsapp_access_token' => 'token',
            'whatsapp_phone_number_id' => '888',
            'whatsapp_verify_token' => 'verify',
            'whatsapp_app_secret' => 'secret',
        ]);

        $this->assertTrue($credential->hasWhatsApp());

        $credential->clearWhatsApp();

        $this->assertFalse($credential->hasWhatsApp());
        $this->assertNull($credential->whatsapp_access_token);
        $this->assertNull($credential->whatsapp_phone_number_id);
    }
}
