<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminOpsHealthController extends Controller
{
    public function index()
    {
        $metrics = [
            'stripe_processed' => (int) Cache::get('ops:metrics:webhook:stripe:processed', 0),
            'stripe_duplicate' => (int) Cache::get('ops:metrics:webhook:stripe:duplicate', 0),
            'stripe_invalid' => (int) Cache::get('ops:metrics:webhook:stripe:invalid', 0),
            'api_processed' => (int) Cache::get('ops:metrics:webhook:v1:processed', 0),
            'api_duplicate' => (int) Cache::get('ops:metrics:webhook:v1:duplicate', 0),
            'api_invalid' => (int) Cache::get('ops:metrics:webhook:v1:invalid', 0),
            'api_unauthorized' => (int) Cache::get('ops:metrics:webhook:v1:unauthorized', 0),
            'api_failed' => (int) Cache::get('ops:metrics:webhook:v1:failed', 0),
        ];

        $failedJobsCount = 0;
        $recentFailedJobs = collect();
        $importRuns = collect();
        $importMetrics = [
            'total' => 0,
            'completed' => 0,
            'failed' => 0,
            'running' => 0,
            'success_rate' => 100,
        ];
        $importSourceStats = collect();
        $importFailuresBySource = collect();
        $importFailureTopReasons = collect();
        $showImportParentColumn = false;

        if (Schema::hasTable('failed_jobs')) {
            $failedJobsCount = (int) DB::table('failed_jobs')->count();
            $recentFailedJobs = DB::table('failed_jobs')
                ->select(['id', 'queue', 'failed_at', 'exception'])
                ->orderByDesc('id')
                ->limit(10)
                ->get();
        }

        if (Schema::hasTable('lead_import_runs')) {
            $showImportParentColumn = Schema::hasColumn('lead_import_runs', 'parent_run_id');

            $importMetrics['total'] = (int) DB::table('lead_import_runs')->count();
            $importMetrics['completed'] = (int) DB::table('lead_import_runs')->where('status', 'completed')->count();
            $importMetrics['failed'] = (int) DB::table('lead_import_runs')->where('status', 'failed')->count();
            $importMetrics['running'] = (int) DB::table('lead_import_runs')->where('status', 'running')->count();
            $denominator = max(1, $importMetrics['completed'] + $importMetrics['failed']);
            $importMetrics['success_rate'] = (int) round(($importMetrics['completed'] / $denominator) * 100);

            $importSourceStats = DB::table('lead_import_runs')
                ->select(['source', 'status', DB::raw('count(*) as c')])
                ->groupBy('source', 'status')
                ->orderBy('source')
                ->get();

            $importFailuresBySource = DB::table('lead_import_runs')
                ->where('status', 'failed')
                ->select(['source', DB::raw('count(*) as c')])
                ->groupBy('source')
                ->orderByDesc('c')
                ->get();

            $importFailureTopReasons = $this->aggregateFailureReasons();

            $select = [
                'id', 'source', 'query', 'location', 'status',
                'created_count', 'updated_count', 'skipped_count',
                'completed_at', 'error_message',
            ];
            if (Schema::hasColumn('lead_import_runs', 'parent_run_id')) {
                array_splice($select, 2, 0, ['parent_run_id']);
            }

            $importRuns = DB::table('lead_import_runs')
                ->select($select)
                ->orderByDesc('id')
                ->limit(10)
                ->get();
        }

        return view('admin.ops-health', [
            'metrics' => $metrics,
            'failedJobsCount' => $failedJobsCount,
            'recentFailedJobs' => $recentFailedJobs,
            'importRuns' => $importRuns,
            'importMetrics' => $importMetrics,
            'importSourceStats' => $importSourceStats,
            'importFailuresBySource' => $importFailuresBySource,
            'importFailureTopReasons' => $importFailureTopReasons,
            'showImportParentColumn' => $showImportParentColumn,
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, object{source:string, bucket:string, count:int}>
     */
    private function aggregateFailureReasons()
    {
        $rows = DB::table('lead_import_runs')
            ->where('status', 'failed')
            ->whereNotNull('error_message')
            ->orderByDesc('id')
            ->limit(300)
            ->get(['source', 'error_message']);

        /** @var array<string, array<string, int>> $bySource */
        $bySource = [];
        foreach ($rows as $row) {
            $bucket = Str::limit((string) $row->error_message, 100);
            $src = (string) $row->source;
            $bySource[$src][$bucket] = ($bySource[$src][$bucket] ?? 0) + 1;
        }

        $flat = [];
        foreach ($bySource as $source => $buckets) {
            foreach ($buckets as $bucket => $count) {
                $flat[] = ['source' => $source, 'bucket' => $bucket, 'count' => $count];
            }
        }

        usort($flat, fn ($a, $b) => $b['count'] <=> $a['count']);

        return collect(array_slice($flat, 0, 15))->map(fn ($row) => (object) $row);
    }
}
