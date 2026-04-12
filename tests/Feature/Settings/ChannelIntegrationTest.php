<?php

namespace Tests\Feature\Settings;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Models\Tenant;
use App\Models\TenantChannelCredential;
use App\Models\User;
use Tests\TestCase;

class ChannelIntegrationTest extends TestCase
{
    public function test_manager_can_save_twilio_credentials_via_post(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'manager',
        ]);

        $this->actingAs($user)->post(route('settings.channels.update-twilio'), [
            'twilio_account_sid' => 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
            'twilio_auth_token' => 'my_auth_token',
            'twilio_from_number' => '+15551234567',
        ])->assertRedirect(route('settings.channels'));

        $cred = TenantChannelCredential::forTenant((string) $tenant->id);
        $this->assertNotNull($cred);
        $this->assertSame('ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx', $cred->twilio_account_sid);
        $this->assertSame('my_auth_token', $cred->twilio_auth_token);
        $this->assertSame('+15551234567', $cred->twilio_from_number);
    }

    public function test_sales_rep_cannot_open_channel_settings(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'sales_rep',
        ]);

        $this->actingAs($user)->get(route('settings.channels'))->assertForbidden();
    }

    public function test_clear_twilio_removes_saved_credentials(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        TenantChannelCredential::create([
            'tenant_id' => (string) $tenant->id,
            'twilio_account_sid' => 'ACold',
            'twilio_auth_token' => 'oldtoken',
            'twilio_from_number' => '+10000000000',
        ]);

        $this->actingAs($user)->post(route('settings.channels.update-twilio'), [
            'clear_twilio' => '1',
        ])->assertRedirect(route('settings.channels'));

        $cred = TenantChannelCredential::forTenant((string) $tenant->id);
        $this->assertNotNull($cred);
        $this->assertNull($cred->twilio_account_sid);
        $this->assertNull($cred->twilio_auth_token);
        $this->assertNull($cred->twilio_from_number);
    }
}
