<?php

namespace Tests\Unit\Services;

use App\Models\Tenant;
use App\Models\TenantChannelCredential;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppServiceTenantTest extends TestCase
{
    public function test_send_text_for_tenant_uses_byok_credentials(): void
    {
        Http::fake([
            'https://graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200),
        ]);

        $tenant = Tenant::factory()->create();
        TenantChannelCredential::create([
            'tenant_id' => (string) $tenant->id,
            'whatsapp_access_token' => 'tenant-token',
            'whatsapp_phone_number_id' => '123456789',
            'whatsapp_verify_token' => 'v',
            'whatsapp_app_secret' => 's',
        ]);

        $service = app(WhatsAppService::class);
        $ok = $service->sendTextForTenant($tenant->id, '919999999999', 'Hello');

        $this->assertTrue($ok);
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/123456789/messages')
                && $request->hasHeader('Authorization', 'Bearer tenant-token');
        });
    }
}
