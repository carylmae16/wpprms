@extends('layouts.app')

@section('title', 'Edit User')
@section('page-title', 'Edit User & Permission Overrides')
@section('page-subtitle', $user->name . ' (' . $user->email . ')')

@section('content')
<form method="POST" action="{{ route('admin.users.update', $user) }}">
    @csrf
    @method('PUT')

    <div class="card mb-4">
        <div class="card-header d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-person-gear text-success"></i>
            <span>Account Details</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Linked Employee</label>
                    <select name="employee_id" class="form-select">
                        <option value="">— No employee linked —</option>
                        @foreach ($availableEmployees as $emp)
                            <option value="{{ $emp->id }}" @selected(old('employee_id', $user->employee_id) == $emp->id)>
                                {{ $emp->employee_no }} — {{ $emp->full_name }} ({{ $emp->organizationalUnit?->name }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Primary Role</label>
                    <select name="role_id" class="form-select" required>
                        @foreach ($roles as $role)
                            <option value="{{ $role->id }}" @selected(old('role_id', $user->role_id) == $role->id)>{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" name="email" value="{{ old('email', $user->email) }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">New Password (leave blank to keep current)</label>
                    <div class="input-group">
                        <input type="password" name="password" id="edit_password" class="form-control" minlength="8">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="edit_password" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Confirm New Password</label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" id="edit_password_confirmation" class="form-control" minlength="8">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="edit_password_confirmation" aria-label="Show confirm password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-check mt-3">
                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" @checked(old('is_active', $user->is_active))>
                <label class="form-check-label small" for="is_active">Account is active</label>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-sliders2 text-success"></i>
                <span>Per-User Permission Overrides</span>
            </div>
            <small class="text-muted">Customize Procurement Unit vs. BAC Secretariat access (Role 3) or delegated approval scopes (Role 5) without adding extra primary roles.</small>
        </div>
        <div class="card-body">
            @foreach ($permissionsByModule as $module => $perms)
                <h6 class="text-uppercase small fw-bold text-dark mt-3 mb-2" style="letter-spacing: 0.05em;">
                    <i class="bi bi-folder2-open text-success me-1"></i>{{ str_replace('_', ' ', $module) }}
                </h6>
                <div class="table-responsive mb-3 border rounded-3">
                    <table class="table table-sm table-hover align-middle small mb-0">
                        <thead>
                            <tr>
                                <th>Permission</th>
                                <th style="width: 140px;">Group</th>
                                <th style="width: 130px;">Role Default</th>
                                <th style="width: 215px;">User Override</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($perms as $perm)
                                @php
                                    $inRole = in_array($perm->id, $rolePermissionIds, true);
                                    $overrideVal = array_key_exists($perm->id, $userOverrides)
                                        ? ($userOverrides[$perm->id] ? 'grant' : 'revoke')
                                        : 'inherit';
                                @endphp
                                <tr>
                                    <td>
                                        <div class="fw-semibold text-dark">{{ $perm->name }}</div>
                                        <code>{{ $perm->slug }}</code>
                                    </td>
                                    <td><span class="badge bg-light text-dark border">{{ $perm->group_tag }}</span></td>
                                    <td>
                                        @if ($inRole)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">Allowed</span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border">Denied</span>
                                        @endif
                                    </td>
                                    <td>
                                        <select name="overrides[{{ $perm->id }}]" class="form-select form-select-sm">
                                            <option value="inherit" @selected($overrideVal === 'inherit')>Inherit from Role</option>
                                            <option value="grant" @selected($overrideVal === 'grant')>Explicitly Grant</option>
                                            <option value="revoke" @selected($overrideVal === 'revoke')>Explicitly Revoke</option>
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success px-4">
            <i class="bi bi-check2-circle me-1"></i>Save Changes
        </button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Back to Users</a>
    </div>
</form>
@endsection
