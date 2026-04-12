@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h1 class="mb-1">Security audit log</h1>
                <p class="text-muted mb-0">Sensitive actions across tenants (lead deletes, automation changes, import retries).</p>
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('admin.security-audit-logs.export', request()->query()) }}" class="btn btn-primary btn-sm">Export CSV</a>
                <a href="{{ route('admin.ops-health') }}" class="btn btn-outline-secondary btn-sm">Ops health</a>
            </div>
        </div>

        <form method="get" action="{{ route('admin.security-audit-logs') }}" class="card shadow-sm mb-3">
            <div class="card-body row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small text-muted mb-0" for="tenant_id">Filter by tenant id</label>
                    <input type="text" name="tenant_id" id="tenant_id" class="form-control form-control-sm"
                           value="{{ $tenantFilter }}" placeholder="e.g. test or UUID">
                </div>
                <div class="col-md-6">
                    <button type="submit" class="btn btn-primary btn-sm">Apply</button>
                    <a href="{{ route('admin.security-audit-logs') }}" class="btn btn-link btn-sm">Clear</a>
                </div>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="card-body p-0 table-responsive">
                <table class="table table-sm table-striped mb-0">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Tenant</th>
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
                                <td class="small"><code>{{ $log->tenant_id ?? '—' }}</code></td>
                                <td class="small">
                                    @if($log->user)
                                        {{ $log->user->name }}<br><span class="text-muted">{{ $log->user->email }}</span>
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
                                <td colspan="6" class="text-center text-muted py-4">No audit entries yet.</td>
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
