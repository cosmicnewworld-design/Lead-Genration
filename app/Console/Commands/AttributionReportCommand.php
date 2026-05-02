<?php

namespace App\Console\Commands;

use App\Models\Lead;
use Illuminate\Console\Command;

class AttributionReportCommand extends Command
{
    protected $signature = 'reports:attribution {--tenant= : Tenant ID}';

    protected $description = 'Generate lead attribution report by source';

    public function handle(): int
    {
        $tenantId = $this->option('tenant') ?: 'all';

        $query = Lead::query();
        if ($tenantId !== 'all') {
            $query->where('tenant_id', $tenantId);
        }

        $attribution = $query->selectRaw('source, count(*) as count')
            ->groupBy('source')
            ->orderByDesc('count')
            ->get();

        $this->table(['Source', 'Lead Count'], $attribution->map(function ($row) {
            return [$row->source ?? 'Unknown', $row->count];
        }));

        return self::SUCCESS;
    }
}