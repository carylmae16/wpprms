@extends('layouts.app')

@section('title', 'Users')
@section('page-title', 'User Management')
@section('page-subtitle', 'Manage institutional login accounts, primary roles, account status, and per-user permission overrides')

@section('content')
<div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-3">
        <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-wrap align-items-center gap-2">
            <div class="input-group input-group-sm" style="width: 240px;">
                <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Search name or email...">
            </div>
            <select name="role_id" class="form-select form-select-sm" style="width: 230px;" onchange="this.form.submit()">
                <option value="">All Primary Roles</option>
                @foreach ($roles as $role)
                    <option value="{{ $role->id }}" @selected(request('role_id') == $role->id)>{{ $role->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Filter</button>
            @if (request()->filled('search') || request()->filled('role_id'))
                <a href="{{ route('admin.users.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
            @endif
        </form>

        @canperm('users.create')
            <a href="{{ route('admin.users.create') }}" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 px-3">
                <i class="bi bi-person-plus-fill"></i> New User Account
            </a>
        @endcanperm
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>User Account</th>
                    <th>Linked Employee / Unit</th>
                    <th>Primary Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $u)
                    @php
                        $uInitials = collect(explode(' ', trim($u->name ?? 'U')))->filter()->take(2)->map(fn ($p) => strtoupper(substr($p, 0, 1)))->implode('');
                    @endphp
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <span class="avatar-circle" style="width: 34px; height: 34px; background: #ecfdf5; color: #0f4c2e; border: 1px solid #bbf7d0;">
                                    {{ $uInitials }}
                                </span>
                                <div>
                                    <div class="fw-semibold text-dark">{{ $u->name }}</div>
                                    <div class="text-muted" style="font-size: 0.78rem;">{{ $u->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            @if ($u->employee)
                                <div class="fw-medium text-dark"><code>{{ $u->employee->employee_no }}</code> &middot; {{ $u->employee->position ?? 'Staff' }}</div>
                                <div class="text-muted" style="font-size: 0.78rem;">{{ $u->employee->organizationalUnit?->name }}</div>
                            @else
                                <span class="text-muted fst-italic">Not linked to employee</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                {{ $u->role?->name ?? 'None' }}
                            </span>
                        </td>
                        <td>
                            @if ($u->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <span class="status-dot bg-success"></span>Active
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">
                                    <span class="status-dot bg-secondary"></span>Inactive
                                </span>
                            @endif
                        </td>
                        <td class="text-muted">{{ $u->last_login_at?->format('M d, Y H:i') ?? 'Never' }}</td>
                        <td class="text-end text-nowrap">
                            @canperm('users.edit')
                                <a href="{{ route('admin.users.edit', $u) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-sliders2 me-1"></i>Edit / Permissions
                                </a>
                            @endcanperm
                            @canperm('users.process')
                                @if ($u->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.users.toggle-status', $u) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $u->is_active ? 'danger' : 'success' }}">
                                            {{ $u->is_active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @endif
                            @endcanperm
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-people fs-2 d-block mb-2 opacity-50"></i>
                            No user accounts matched your filters.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex justify-content-between align-items-center">
        <span class="small text-muted">Showing {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} of {{ $users->total() }} accounts</span>
        <div>{{ $users->links() }}</div>
    </div>
</div>
@endsection
