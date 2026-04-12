@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div>
                <h1 class="mb-1">Security audit log</h1>
                <p class="text-muted mb-0">Your workspace only. Tracks deletions, automation edits, and import retries.</p>
            </div>
            <a href="{{ route('audit-log.export') }}" class="btn btn-primary btn-sm">Export CSV</a>
        </div>

        <div class="card shadow-sm mt-3">
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>User</th>
                            <th>Action</th>
                            <th>Subject</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td class="text-nowrap small">{{ $log->created_at->toDateTimeString() }}</td>
                                <td class="small">
                                    @if($log->user)
                                        {{ $log->user->name }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td><code>{{ $log->action }}</code></td>
                                <td class="small">
                                    @if($log->subject_type)
                                        {{ class_basename($log->subject_type) }}#{{ $log->subject_id }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small text-muted">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No audit entries yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($logs->hasPages())
                <div class="card-footer">{{ $logs->links() }}</div>
            @endif
        </div>
    </div>
@endsection
