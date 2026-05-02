<?php

namespace Tests\Feature\Commands;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_backup_command_writes_backup_json_file(): void
    {
        Storage::fake('local');

        $tenant = Tenant::factory()->create(['name' => 'Backup Tenant']);

        $this->artisan('backup:run', ['--tenant' => $tenant->id])
            ->assertExitCode(0);

        $files = Storage::disk('local')->allFiles('backups');
        $this->assertCount(1, $files);
        $this->assertStringContainsString("backup_tenant_{$tenant->id}_", $files[0]);
        $this->assertStringEndsWith('.json', $files[0]);
    }
}
