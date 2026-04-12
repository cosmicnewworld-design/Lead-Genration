<?php

namespace App\Http\Controllers;

use App\Models\SecurityAuditLog;
use App\Services\SecurityAuditLogCsvExporter;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSecurityAuditLogController extends Controller
{
    public function __construct(
        protected SecurityAuditLogCsvExporter $csvExporter
    ) {
    }

    public function index(Request $request): View
    {
        $tenantFilter = $request->query('tenant_id');

        $query = SecurityAuditLog::query()
            ->with(['user:id,name,email'])
            ->orderByDesc('created_at');

        if (is_string($tenantFilter) && $tenantFilter !== '') {
            $query->where('tenant_id', $tenantFilter);
        }

        $logs = $query->paginate(50)->withQueryString();

        return view('admin.security-audit-logs', [
            'logs' => $logs,
            'tenantFilter' => $tenantFilter ?? '',
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $tenantFilter = $request->query('tenant_id');

        $query = SecurityAuditLog::query();
        if (is_string($tenantFilter) && $tenantFilter !== '') {
            $query->where('tenant_id', $tenantFilter);
        }

        return $this->csvExporter->stream($query, 'security-audit-logs-admin');
    }
}
