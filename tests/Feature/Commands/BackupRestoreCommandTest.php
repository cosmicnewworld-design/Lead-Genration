<?php

namespace Tests\Feature\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupRestoreCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_restore_recreates_leads_from_backup_file(): void
    {
        Storage::fake('local');

        $tenant = Tenant::factory()->create(['name' => 'Restore Tenant']);

        $backupData = [
            'tenant' => $tenant->toArray(),
            'leads' => [
                [
                    'name' => 'Restored Lead',
                    'email' => 'restore@example.com',
                    'phone' => '+11111111111',
                    'status' => 'New',
                    'tenant_id' => $tenant->id,
                ],
            ],
            'backup_at' => now()->toIso8601String(),
        ];

        $filename = 'backups/restore_test_backup.json';
        Storage::put($filename, json_encode($backupData, JSON_PRETTY_PRINT));

        $this->artisan('backup:restore', ['filename' => $filename])
            ->assertExitCode(0)
            ->expectsOutput('Restored 1 lead(s) from backup.');

        $this->assertDatabaseHas('leads', [
            'tenant_id' => $tenant->id,
            'email' => 'restore@example.com',
        ]);
    }
}
