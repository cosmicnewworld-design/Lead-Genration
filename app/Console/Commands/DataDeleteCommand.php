<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\Tenant;
use Illuminate\Console\Command;

class DataDeleteCommand extends Command
{
    protected $signature = 'data:delete {tenant : Tenant ID} {user : User ID}';

    protected $description = 'Delete user-associated lead data for compliance requests';

    public function handle(): int
    {
        $tenantId = $this->argument('tenant');
        $userId = $this->argument('user');

        $tenant = Tenant::find($tenantId);
        if (! $tenant) {
            $this->error('Tenant not found.');
            return self::FAILURE;
        }

        $deleted = Lead::where('tenant_id', $tenantId)
            ->where('assigned_to_user_id', $userId)
            ->delete();

        $this->info("Deleted {$deleted} lead(s) for user {$userId} in tenant {$tenantId}.");

        return self::SUCCESS;
    }
}
