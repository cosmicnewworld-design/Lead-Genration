<?php

namespace Tests\Feature\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataExportCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_export_command_creates_export_file_for_user(): void
    {
        Storage::fake('local');

        $tenant = Tenant::factory()->create(['name' => 'Export Tenant']);
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        Lead::factory()->create([
            'tenant_id' => $tenant->id,
            'assigned_to_user_id' => $user->id,
            'email' => 'user@test.local',
        ]);

        $this->artisan('data:export', [
            'tenant' => $tenant->id,
            'user' => $user->id,
        ])->assertExitCode(0);

        $files = Storage::disk('local')->allFiles();
        $this->assertCount(1, $files);
        $this->assertStringContainsString("data_export_tenant_{$tenant->id}_user_{$user->id}_", $files[0]);
    }
}
