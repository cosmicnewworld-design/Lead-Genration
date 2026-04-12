<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SecurityAuditLog;
use App\Services\SecurityAuditLogCsvExporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityAuditLogController extends Controller
{
    public function __construct(
        protected SecurityAuditLogCsvExporter $csvExporter
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'manager'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $perPage = min(100, max(1, (int) $request->query('per_page', 25)));

        $logs = SecurityAuditLog::query()
            ->where('tenant_id', (string) $user->tenant_id)
            ->orderByDesc('created_at')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $logs->items(),
            'meta' => [
                'current_page' => $logs->currentPage(),
                'last_page' => $logs->lastPage(),
                'per_page' => $logs->perPage(),
                'total' => $logs->total(),
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse|JsonResponse
    {
        $user = $request->user();
        if (! $user || ! in_array($user->role, ['admin', 'manager'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $query = SecurityAuditLog::query()->where('tenant_id', (string) $user->tenant_id);

        return $this->csvExporter->stream($query, 'security-audit-logs-api');
    }
}
