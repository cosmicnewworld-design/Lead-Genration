<?php

namespace App\Http\Controllers;

use App\Jobs\ScrapeGooglePlacesJob;
use App\Models\LeadImportRun;
use App\Services\SecurityAuditLogger;

class AdminLeadImportRunController extends Controller
{
    public function __construct(
        protected SecurityAuditLogger $securityAuditLogger
    ) {
    }

    /**
     * Re-queue a scrape/import using the same parameters as a previous run (audit: new child run).
     */
    public function retry(LeadImportRun $leadImportRun)
    {
        if (! in_array($leadImportRun->status, ['failed', 'completed'], true)) {
            return back()->withErrors([
                'retry' => 'Only failed or completed runs can be retried.',
            ]);
        }

        ScrapeGooglePlacesJob::dispatch(
            $leadImportRun->tenant_id,
            $leadImportRun->query,
            $leadImportRun->source,
            $leadImportRun->location,
            $leadImportRun->id
        );

        $this->securityAuditLogger->record('lead_import_run.retried', $leadImportRun, [
            'query' => $leadImportRun->query,
            'source' => $leadImportRun->source,
        ]);

        return back()->with('status', 'Import job re-queued. A new run row will appear when processing starts.');
    }
}
