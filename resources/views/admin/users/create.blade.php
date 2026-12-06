@extends('layouts.app')

@section('title', 'Create User')
@section('page-title', 'Create User Account')
@section('page-subtitle', 'Link to an existing employee record to prevent duplicate institutional accounts')

@section('content')
<div class="card" style="max-width: 760px;">
    <div class="card-header d-flex align-items-center gap-2 fw-semibold">
        <i class="bi bi-person-plus-fill text-success"></i>
        <span>New Account Details</span>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('admin.users.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold small">Linked Employee (Recommended)</label>
                <select name="employee_id" class="form-select">
                    <option value="">— No employee linked —</option>
                    @foreach ($availableEmployees as $emp)
                        <option value="{{ $emp->id }}" @selected(old('employee_id') == $emp->id)>
                            {{ $emp->employee_no }} — {{ $emp->full_name }} ({{ $emp->organizationalUnit?->name }})
                        </option>
                    @endforeach
                </select>
                <div class="form-text">Only employees without an existing login account appear here to prevent duplicate accounts.</div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Full Name</label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Email Address</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold small">Primary Role (5-Role RBAC)</label>
                <select name="role_id" class="form-select" required>
                    <option value="">Select primary role...</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->id }}" @selected(old('role_id') == $role->id)>{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Password</label>
                    <div class="input-group">
                        <input type="password" name="password" id="create_password" class="form-control" required minlength="8">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="create_password" aria-label="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" name="password_confirmation" id="create_password_confirmation" class="form-control" required minlength="8">
                        <button type="button" class="btn btn-outline-secondary" data-toggle-password="create_password_confirmation" aria-label="Show confirm password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="form-check mb-4">
                <input type="checkbox" class="form-check-input" id="is_active" name="is_active" value="1" checked>
                <label class="form-check-label small" for="is_active">Account is active</label>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-success px-4">
                    <i class="bi bi-check2 me-1"></i>Create Account
                </button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
