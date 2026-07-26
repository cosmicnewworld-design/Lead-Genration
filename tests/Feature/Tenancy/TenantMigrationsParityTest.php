<?php

namespace Tests\Feature\Tenancy;

use App\Models\Tenant;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class TenantMigrationsParityTest extends TestCase
{
    public function test_tenants_migrate_command_succeeds_for_created_tenant(): void
    {
        Tenant::factory()->create();

        $exitCode = Artisan::call('tenants:migrate', [
            '--force' => true,
        ]);

        $this->assertSame(0, $exitCode, Artisan::output());
    }
}
