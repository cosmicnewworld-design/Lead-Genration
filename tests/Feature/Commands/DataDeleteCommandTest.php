<?php

namespace Tests\Feature\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataDeleteCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_delete_removes_user_leads_for_tenant(): void
    {
        $tenant = Tenant::factory()->create(['name' => 'Delete Tenant']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        Lead::factory()->create([
            'tenant_id' => $tenant->id,
            'assigned_to_user_id' => $user->id,
            'email' => 'delete@example.com',
        ]);

        $this->artisan('data:delete', [
            'tenant' => $tenant->id,
            'user' => $user->id,
        ])->assertExitCode(0)
            ->expectsOutput("Deleted 1 lead(s) for user {$user->id} in tenant {$tenant->id}.");

        $this->assertDatabaseMissing('leads', [
            'tenant_id' => $tenant->id,
            'email' => 'delete@example.com',
        ]);
    }
}
