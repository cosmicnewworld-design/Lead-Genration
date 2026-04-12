<?php

namespace Tests\Feature\Api;

use App\Models\Lead;
use App\Models\Tenant;
use App\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class LeadApiTenantIsolationTest extends TestCase
{
    public function test_api_index_returns_only_authenticated_users_tenant_leads(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = User::factory()->create(['tenant_id' => $tenantA->id]);

        $leadA = Lead::create([
            'tenant_id' => $tenantA->id,
            'name' => 'Tenant A Lead',
            'email' => 'lead-a@example.com',
            'status' => 'New',
            'score' => 65,
        ]);

        Lead::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Tenant B Lead',
            'email' => 'lead-b@example.com',
            'status' => 'New',
            'score' => 72,
        ]);

        Sanctum::actingAs($userA);

        $response = $this->getJson('/api/v1/leads');

        $response->assertOk();
        $response->assertJsonPath('success', true);
        $response->assertJsonFragment(['id' => $leadA->id, 'name' => 'Tenant A Lead']);
        $response->assertJsonMissing(['name' => 'Tenant B Lead']);
    }

    public function test_api_show_returns_404_for_other_tenant_lead(): void
    {
        $tenantA = Tenant::factory()->create();
        $tenantB = Tenant::factory()->create();

        $userA = User::factory()->create(['tenant_id' => $tenantA->id]);

        $leadB = Lead::create([
            'tenant_id' => $tenantB->id,
            'name' => 'Other Tenant Lead',
            'email' => 'other-tenant@example.com',
            'status' => 'New',
            'score' => 15,
        ]);

        Sanctum::actingAs($userA);

        $response = $this->getJson("/api/v1/leads/{$leadB->id}");

        $response->assertStatus(404);
    }
}
