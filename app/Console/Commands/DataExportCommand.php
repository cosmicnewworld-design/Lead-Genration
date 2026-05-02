<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class DataExportCommand extends Command
{
    protected $signature = 'data:export {tenant : Tenant ID} {user : User ID requesting export}';

    protected $description = 'Export user data for GDPR compliance';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant');
        $userId = $this->argument('user');

        $tenant = Tenant::find($tenantId);
        if (!$tenant) {
            $this->error('Tenant not found.');
            return self::FAILURE;
        }

        // Export leads associated with the user (assuming user is assigned)
        $leads = Lead::where('tenant_id', $tenantId)
            ->where('assigned_to_user_id', $userId)
            ->get();

        $exportData = [
            'tenant' => $tenant->name,
            'user_id' => $userId,
            'exported_at' => now()->toIso8601String(),
            'leads' => $leads->toArray(),
        ];

        $filename = "data_export_tenant_{$tenantId}_user_{$userId}_" . now()->format('Y-m-d_H-i-s') . '.json';
        Storage::put($filename, json_encode($exportData, JSON_PRETTY_PRINT));

        $this->info("Data export saved: {$filename}");
        return self::SUCCESS;
    }
}