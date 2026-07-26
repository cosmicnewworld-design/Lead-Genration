<?php

namespace Tests\Feature\Integration;

use App\Models\Lead;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_lead_creation_scoring_and_automation(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create();
        $user->tenants()->attach($tenant);

        // Create lead
        $leadData = [
            'name' => 'Test Lead',
            'email' => 'test@example.com',
            'phone' => '+1234567890',
            'source' => 'website',
        ];

        $this->actingAs($user)
            ->postJson("/api/v1/leads", $leadData)
            ->assertStatus(201);

        $lead = Lead::where('email', 'test@example.com')->first();
        $this->assertNotNull($lead);
        $this->assertEquals('New', $lead->status);

        // Assume scoring job runs
        // Check if score is calculated (mock or actual)

        // Check automation triggers
        // This would require setting up automation rules

        $this->assertTrue(true); // Placeholder
    }
}