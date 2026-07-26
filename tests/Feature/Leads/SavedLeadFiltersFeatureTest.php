<?php

namespace Tests\Feature\Leads;

use App\Http\Middleware\EnsureActiveSubscription;
use App\Models\LeadFilter;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SavedLeadFiltersFeatureTest extends TestCase
{
    public function test_user_can_save_and_apply_filter(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $this->actingAs($user)->post('/leads/filters', [
            'name' => 'Hot Leads',
            'status' => 'New',
            'min_score' => '70',
            'source' => 'website',
        ])->assertRedirect();

        $saved = LeadFilter::where('user_id', $user->id)->where('name', 'Hot Leads')->first();

        $this->assertNotNull($saved);
        $this->assertSame('New', $saved->filters['status'] ?? null);

        $this->actingAs($user)
            ->get("/leads/filters/{$saved->id}/apply")
            ->assertRedirectContains('/leads?');
    }

    public function test_user_can_export_and_import_filters(): void
    {
        $this->withoutMiddleware(EnsureActiveSubscription::class);

        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        LeadFilter::create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'name' => 'Email Leads',
            'filters' => ['source' => 'email', 'status' => 'Contacted'],
        ]);

        $exportResponse = $this->actingAs($user)->get('/leads/filters/export');
        $exportResponse->assertOk();
        $exportResponse->assertHeader('Content-Type', 'application/json');
        $exportResponse->assertSee('Email Leads');

        $json = json_encode([
            'version' => 1,
            'items' => [
                ['name' => 'Imported Filter', 'filters' => ['status' => 'New', 'min_score' => 80]],
            ],
        ]);

        $file = UploadedFile::fake()->createWithContent('filters.json', $json ?: '{}');

        $this->actingAs($user)
            ->post('/leads/filters/import', ['filters_file' => $file])
            ->assertRedirect('/leads');

        $this->assertDatabaseHas('lead_filters', [
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'name' => 'Imported Filter',
        ]);
    }
}
