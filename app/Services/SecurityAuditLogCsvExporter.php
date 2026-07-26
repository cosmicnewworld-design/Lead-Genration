<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SecurityAuditLogCsvExporter
{
    private const MAX_ROWS = 5000;

    public function stream(Builder $query, string $filenameBase): StreamedResponse
    {
        $filename = $filenameBase.'-'.now()->format('Y-m-d-His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'id',
                'created_at',
                'tenant_id',
                'user_id',
                'user_email',
                'action',
                'subject_type',
                'subject_id',
                'ip_address',
                'properties_json',
            ]);

            $count = 0;
            foreach ((clone $query)->with(['user:id,email'])->orderByDesc('id')->cursor() as $log) {
                if (++$count > self::MAX_ROWS) {
                    break;
                }
                fputcsv($out, [
                    $log->id,
                    $log->created_at?->toIso8601String(),
                    $log->tenant_id,
                    $log->user_id,
                    $log->user?->email,
                    $log->action,
                    $log->subject_type,
                    $log->subject_id,
                    $log->ip_address,
                    json_encode($log->properties ?? [], JSON_UNESCAPED_UNICODE) ?: '',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
