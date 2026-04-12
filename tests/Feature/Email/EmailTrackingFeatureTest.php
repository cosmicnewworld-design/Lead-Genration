<?php

namespace Tests\Feature\Email;

use App\Models\Campaign;
use App\Models\Lead;
use App\Models\Tenant;
use Tests\TestCase;

class EmailTrackingFeatureTest extends TestCase
{
    private function makeToken(array $payload, string $secret): string
    {
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);
        $sig = hash_hmac('sha256', $json, $secret);
        $b64 = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        return $b64 . '.' . $sig;
    }

    public function test_open_tracking_updates_campaign_lead_pivot(): void
    {
        putenv('EMAIL_TRACKING_SECRET=test-secret');
        $_ENV['EMAIL_TRACKING_SECRET'] = 'test-secret';
        $_SERVER['EMAIL_TRACKING_SECRET'] = 'test-secret';

        $tenant = Tenant::factory()->create();

        $lead = Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'Open Lead',
            'email' => 'open.lead@example.com',
            'status' => 'New',
        ]);

        $campaign = Campaign::create([
            'tenant_id' => $tenant->id,
            'name' => 'Open Campaign',
            'description' => 'test',
            'status' => 'active',
        ]);

        $campaign->leads()->attach($lead->id, [
            'status' => 'sent',
            'current_step_id' => null,
            'processed_at' => now(),
        ]);

        $token = $this->makeToken([
            'event' => 'open',
            'tenant_id' => $tenant->id,
            'campaign_id' => $campaign->id,
            'lead_id' => $lead->id,
            'campaign_step_id' => 1,
            'ts' => now()->timestamp,
        ], 'test-secret');

        $this->get("/email/track/open/{$token}")
            ->assertOk();

        $pivot = $campaign->leads()->where('leads.id', $lead->id)->first()->pivot;
        $this->assertNotNull($pivot->opened_at);
    }

    public function test_click_tracking_redirects_and_updates_clicked_at(): void
    {
        putenv('EMAIL_TRACKING_SECRET=test-secret');
        $_ENV['EMAIL_TRACKING_SECRET'] = 'test-secret';
        $_SERVER['EMAIL_TRACKING_SECRET'] = 'test-secret';

        $tenant = Tenant::factory()->create();

        $lead = Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'Click Lead',
            'email' => 'click.lead@example.com',
            'status' => 'New',
        ]);

        $campaign = Campaign::create([
            'tenant_id' => $tenant->id,
            'name' => 'Click Campaign',
            'description' => 'test',
            'status' => 'active',
        ]);

        $campaign->leads()->attach($lead->id, [
            'status' => 'sent',
            'current_step_id' => null,
            'processed_at' => now(),
        ]);

        $token = $this->makeToken([
            'event' => 'click',
            'tenant_id' => $tenant->id,
            'campaign_id' => $campaign->id,
            'lead_id' => $lead->id,
            'campaign_step_id' => 1,
            'dest' => 'https://example.com/pricing',
            'ts' => now()->timestamp,
        ], 'test-secret');

        $this->get("/email/track/click/{$token}")
            ->assertRedirect('https://example.com/pricing');

        $pivot = $campaign->leads()->where('leads.id', $lead->id)->first()->pivot;
        $this->assertNotNull($pivot->clicked_at);
    }

    public function test_unsubscribe_tracking_marks_lead_as_do_not_contact(): void
    {
        putenv('EMAIL_TRACKING_SECRET=test-secret');
        $_ENV['EMAIL_TRACKING_SECRET'] = 'test-secret';
        $_SERVER['EMAIL_TRACKING_SECRET'] = 'test-secret';

        $tenant = Tenant::factory()->create();

        $lead = Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'Unsub Lead',
            'email' => 'unsub.lead@example.com',
            'status' => 'New',
        ]);

        $token = $this->makeToken([
            'event' => 'unsubscribe',
            'tenant_id' => $tenant->id,
            'campaign_id' => 0,
            'lead_id' => $lead->id,
            'campaign_step_id' => 0,
            'ts' => now()->timestamp,
        ], 'test-secret');

        $this->get("/email/track/unsubscribe/{$token}")
            ->assertOk()
            ->assertSee('unsubscribed', false);

        $lead->refresh();
        $this->assertTrue((bool) $lead->do_not_contact);
        $this->assertNotNull($lead->unsubscribed_at);
        $this->assertSame('Unsubscribed', $lead->status);
    }
}

