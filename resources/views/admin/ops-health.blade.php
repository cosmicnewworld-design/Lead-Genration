@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h1 class="mb-1">Admin Ops Health</h1>
                <p class="text-muted mb-0">Webhook metrics aur queue reliability ka live snapshot.</p>
            </div>
            <a href="{{ route('admin.security-audit-logs') }}" class="btn btn-outline-primary btn-sm">Security audit log</a>
        </div>

        @if (session('status'))
            <div class="alert alert-success mb-3">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger mb-3">{{ $errors->first() }}</div>
        @endif

        @php
            $stripeProcessed = $metrics['stripe_processed'] ?? 0;
            $stripeIssue = ($metrics['stripe_duplicate'] ?? 0) + ($metrics['stripe_invalid'] ?? 0);
            $apiProcessed = $metrics['api_processed'] ?? 0;
            $apiIssue = ($metrics['api_duplicate'] ?? 0) + ($metrics['api_invalid'] ?? 0) + ($metrics['api_unauthorized'] ?? 0) + ($metrics['api_failed'] ?? 0);
            $stripeTotal = max(1, $stripeProcessed + $stripeIssue);
            $apiTotal = max(1, $apiProcessed + $apiIssue);
            $stripeHealthyPct = (int) round(($stripeProcessed / $stripeTotal) * 100);
            $apiHealthyPct = (int) round(($apiProcessed / $apiTotal) * 100);
            $importTotal = $importMetrics['total'] ?? 0;
            $importFailed = $importMetrics['failed'] ?? 0;
            $importSuccessRate = $importMetrics['success_rate'] ?? 100;
        @endphp

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Stripe Processed</div>
                        <div class="h4 mb-0">{{ $stripeProcessed }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">API Processed</div>
                        <div class="h4 mb-0">{{ $apiProcessed }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Import Runs (Total)</div>
                        <div class="h4 mb-0">{{ $importTotal }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Import Success Rate</div>
                        <div class="h4 mb-0 {{ $importSuccessRate < 80 ? 'text-danger' : 'text-success' }}">
                            {{ $importSuccessRate }}%
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Total Failed Jobs</div>
                        <div class="h4 mb-0">{{ $failedJobsCount }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Import Failures</div>
                        <div class="h4 mb-0 {{ $importFailed > 0 ? 'text-warning' : 'text-success' }}">{{ $importFailed }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Import Running</div>
                        <div class="h4 mb-0">{{ $importMetrics['running'] ?? 0 }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="text-muted small">Queue Status</div>
                        <div class="h4 mb-0 {{ $failedJobsCount > 25 ? 'text-danger' : 'text-success' }}">
                            {{ $failedJobsCount > 25 ? 'Needs Attention' : 'Healthy' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if(isset($importSourceStats) && $importSourceStats->isNotEmpty())
            <div class="card mb-3 shadow-sm">
                <div class="card-header">Lead imports by source (status breakdown)</div>
                <div class="card-body">
                    @php
                        $srcGroups = $importSourceStats->groupBy('source');
                    @endphp
                    <table class="table table-sm table-bordered mb-0">
                        <thead>
                            <tr>
                                <th>Source</th>
                                <th>Completed</th>
                                <th>Failed</th>
                                <th>Running</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($srcGroups as $src => $rows)
                                <tr>
                                    <td>{{ $src }}</td>
                                    <td>{{ optional($rows->firstWhere('status', 'completed'))->c ?? 0 }}</td>
                                    <td>{{ optional($rows->firstWhere('status', 'failed'))->c ?? 0 }}</td>
                                    <td>{{ optional($rows->firstWhere('status', 'running'))->c ?? 0 }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(isset($importFailuresBySource) && $importFailuresBySource->isNotEmpty())
            <div class="card mb-3 shadow-sm">
                <div class="card-header">Import failures by source</div>
                <div class="card-body">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr><th>Source</th><th>Failed runs</th></tr>
                        </thead>
                        <tbody>
                            @foreach($importFailuresBySource as $row)
                                <tr>
                                    <td>{{ $row->source }}</td>
                                    <td>{{ $row->c }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        @if(isset($importFailureTopReasons) && $importFailureTopReasons->isNotEmpty())
            <div class="card mb-3 shadow-sm">
                <div class="card-header">Top failure messages (sample, last 300 failed rows)</div>
                <div class="card-body">
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr><th>Source</th><th>Count</th><th>Message (trimmed)</th></tr>
                        </thead>
                        <tbody>
                            @foreach($importFailureTopReasons as $row)
                                <tr>
                                    <td>{{ $row->source }}</td>
                                    <td>{{ $row->count }}</td>
                                    <td class="text-break"><small>{{ $row->bucket }}</small></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="card mb-3 shadow-sm">
            <div class="card-header">Webhook Health (Quick Bars)</div>
            <div class="card-body">
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Stripe Webhook Health</span>
                        <span>{{ $stripeHealthyPct }}%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="{{ $stripeHealthyPct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $stripeHealthyPct < 80 ? 'bg-warning' : 'bg-success' }}" style="width: {{ $stripeHealthyPct }}%"></div>
                    </div>
                </div>
                <div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>API Webhook Health</span>
                        <span>{{ $apiHealthyPct }}%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-valuenow="{{ $apiHealthyPct }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar {{ $apiHealthyPct < 80 ? 'bg-warning' : 'bg-success' }}" style="width: {{ $apiHealthyPct }}%"></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3 shadow-sm">
            <div class="card-header">Webhook Metrics (Detailed)</div>
            <div class="card-body">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Metric</th>
                            <th>Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($metrics as $name => $value)
                            <tr>
                                <td>{{ $name }}</td>
                                <td>{{ $value }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header">Recent Failed Jobs (Top 10)</div>
            <div class="card-body">
                @if($recentFailedJobs->isEmpty())
                    <p>No failed jobs found.</p>
                @else
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Queue</th>
                                <th>Failed At</th>
                                <th>Exception (trimmed)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentFailedJobs as $job)
                                <tr>
                                    <td>{{ $job->id }}</td>
                                    <td>{{ $job->queue }}</td>
                                    <td>{{ $job->failed_at }}</td>
                                    <td>{{ \Illuminate\Support\Str::limit($job->exception, 180) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <div class="card shadow-sm mt-3">
            <div class="card-header">Recent Lead Import Runs (Top 10)</div>
            <div class="card-body">
                @if($importRuns->isEmpty())
                    <p>No import runs found.</p>
                @else
                    <table class="table table-sm table-striped">
                        <thead>
                            <tr>
                                <th>ID</th>
                                @if(!empty($showImportParentColumn))
                                    <th>Parent</th>
                                @endif
                                <th>Source</th>
                                <th>Query</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Error</th>
                                <th>Created</th>
                                <th>Updated</th>
                                <th>Skipped</th>
                                <th>Completed At</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($importRuns as $run)
                                <tr>
                                    <td>{{ $run->id }}</td>
                                    @if(!empty($showImportParentColumn))
                                        <td>{{ $run->parent_run_id ?? '-' }}</td>
                                    @endif
                                    <td>{{ $run->source }}</td>
                                    <td>{{ $run->query }}</td>
                                    <td>{{ $run->location ?? '-' }}</td>
                                    <td>{{ $run->status }}</td>
                                    <td class="text-break"><small>{{ $run->error_message ? \Illuminate\Support\Str::limit($run->error_message, 80) : '-' }}</small></td>
                                    <td>{{ $run->created_count }}</td>
                                    <td>{{ $run->updated_count }}</td>
                                    <td>{{ $run->skipped_count }}</td>
                                    <td>{{ $run->completed_at ?? '-' }}</td>
                                    <td class="text-nowrap">
                                        @if(in_array($run->status, ['failed', 'completed'], true))
                                            <form method="POST" action="{{ route('admin.lead-import-runs.retry', $run->id) }}" class="d-inline" onsubmit="return confirm('Re-queue this import with same parameters?');">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-primary">Retry</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
