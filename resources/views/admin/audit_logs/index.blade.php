@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page-title', 'Immutable Audit Trail')
@section('page-subtitle', 'Append-only institutional record of authentication, user updates, approvals, and transactions')

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 260px;">
                <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="action" value="{{ request('action') }}" class="form-control border-start-0" placeholder="Filter action (e.g., auth.login)...">
            </div>
            <select name="user_id" class="form-select form-select-sm" style="width: 220px;" onchange="this.form.submit()">
                <option value="">All Users</option>
                @foreach ($users as $u)
                    <option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Filter</button>
            @if (request()->filled('action') || request()->filled('user_id'))
                <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
            @endif
        </form>
        <span class="badge bg-light text-secondary border">
            <i class="bi bi-lock-fill me-1 text-success"></i>Tamper-Protected Ledger
        </span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Actor</th>
                    <th>Action</th>
                    <th>Target Record</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-nowrap text-muted">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $log->user?->name ?? 'System' }}</div>
                            <div class="text-muted" style="font-size: 0.76rem;">{{ $log->user?->role?->name }}</div>
                        </td>
                        <td><code>{{ $log->action }}</code></td>
                        <td class="text-muted">
                            @if ($log->auditable_type)
                                <span class="fw-medium text-dark">{{ class_basename($log->auditable_type) }}</span> #{{ $log->auditable_id }}
                            @else
                                &mdash;
                            @endif
                        </td>
                        <td class="text-muted">{{ $log->ip_address ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            <i class="bi bi-journal-text fs-2 d-block mb-2 opacity-50"></i>
                            No audit entries recorded yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer">{{ $logs->links() }}</div>
</div>
@endsection
