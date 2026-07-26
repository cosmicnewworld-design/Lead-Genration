<?php

namespace Tests\Feature\Leads;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Models\Lead;
use App\Models\Tenant;
use App\Models\User;
use Tests\TestCase;

class LeadFilterFeatureTest extends TestCase
{
    public function test_web_leads_index_applies_status_source_and_score_filters(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'High Score Web Lead',
            'email' => 'high-web@example.com',
            'status' => 'New',
            'source' => 'website',
            'score' => 88,
        ]);

        Lead::create([
            'tenant_id' => $tenant->id,
            'name' => 'Filtered Out Lead',
            'email' => 'filtered@example.com',
            'status' => 'Contacted',
            'source' => 'manual',
            'score' => 20,
        ]);

        $response = $this->actingAs($user)->get('/leads?status=New&source=website&min_score=50');

        $response->assertOk();
        $response->assertSee('High Score Web Lead');
        $response->assertDontSee('Filtered Out Lead');
    }
}
