<?php

namespace Tests\Feature\Admin;

use App\Jobs\ScrapeGooglePlacesJob;
use App\Models\LeadImportRun;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminLeadImportRetryTest extends TestCase
{
    public function test_admin_can_retry_failed_import_run(): void
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();
        tenancy()->initialize($tenant);

        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $run = LeadImportRun::create([
            'source' => 'google_places',
            'query' => 'coffee shops',
            'location' => null,
            'status' => 'failed',
            'error_message' => 'Test failure',
            'started_at' => now()->subMinute(),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.lead-import-runs.retry', $run->id)
        );

        $response->assertRedirect();
        $response->assertSessionHas('status');
        Queue::assertPushed(ScrapeGooglePlacesJob::class, 1);
    }

    public function test_non_admin_cannot_retry_import_run(): void
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();
        tenancy()->initialize($tenant);

        $user = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'sales_rep',
        ]);

        $run = LeadImportRun::create([
            'source' => 'google_places',
            'query' => 'coffee',
            'location' => null,
            'status' => 'failed',
            'started_at' => now(),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($user)->post(
            route('admin.lead-import-runs.retry', $run->id)
        );

        $response->assertRedirect('/');
        Queue::assertNothingPushed();
    }

    public function test_running_import_run_cannot_be_retried(): void
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();
        tenancy()->initialize($tenant);

        $admin = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => 'admin',
        ]);

        $run = LeadImportRun::create([
            'source' => 'google_places',
            'query' => 'coffee',
            'location' => null,
            'status' => 'running',
            'started_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post(
            route('admin.lead-import-runs.retry', $run->id)
        );

        $response->assertRedirect();
        $response->assertSessionHasErrors('retry');
        Queue::assertNothingPushed();
    }
}
