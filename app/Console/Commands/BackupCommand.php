<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BackupCommand extends Command
{
    protected $signature = 'backup:run {--tenant= : Specific tenant ID to backup}';

    protected $description = 'Backup tenant data to JSON files';

    public function handle(): int
    {
        $tenantId = $this->option('tenant');

        if ($tenantId) {
            $tenants = Tenant::where('id', $tenantId)->get();
        } else {
            $tenants = Tenant::all();
        }

        foreach ($tenants as $tenant) {
            $this->info("Backing up tenant: {$tenant->name} ({$tenant->id})");

            $leads = Lead::where('tenant_id', $tenant->id)->get();

            $backupData = [
                'tenant' => $tenant->toArray(),
                'leads' => $leads->toArray(),
                'backup_at' => now()->toIso8601String(),
            ];

            $filename = "backups/backup_tenant_{$tenant->id}_" . now()->format('Y-m-d_H-i-s') . '.json';
            Storage::put($filename, json_encode($backupData, JSON_PRETTY_PRINT));

            $this->info("Backup saved: {$filename}");
        }

        $this->info('Backup complete.');
        return self::SUCCESS;
    }
}