<?php

namespace App\Http\Controllers;

use App\Models\SecurityAuditLog;
use App\Services\SecurityAuditLogCsvExporter;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function __construct(
        protected SecurityAuditLogCsvExporter $csvExporter
    ) {
    }

    public function index(): View
    {
        $user = auth()->user();
        if (! in_array($user->role, ['admin', 'manager'], true)) {
            abort(403, 'Only administrators and managers can view the security audit log.');
        }

        $logs = SecurityAuditLog::query()
            ->where('tenant_id', (string) $user->tenant_id)
            ->with(['user:id,name,email'])
            ->orderByDesc('created_at')
            ->paginate(30);

        return view('audit-log.index', ['logs' => $logs]);
    }

    public function exportCsv(): StreamedResponse
    {
        $user = auth()->user();
        if (! in_array($user->role, ['admin', 'manager'], true)) {
            abort(403, 'Only administrators and managers can export the security audit log.');
        }

        $query = SecurityAuditLog::query()->where('tenant_id', (string) $user->tenant_id);

        return $this->csvExporter->stream($query, 'security-audit-logs-tenant');
    }
}
