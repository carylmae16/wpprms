@extends('layouts.app')

@section('title', 'Edit Role Permissions')
@section('page-title', 'Configure Permissions: ' . $role->name)
@section('page-subtitle', $role->description)

@section('content')
@if ($role->slug === \App\Models\Role::SYSTEM_ADMIN)
    <div class="alert alert-warning d-flex align-items-start gap-2 small mb-4">
        <i class="bi bi-shield-exclamation fs-5"></i>
        <div>
            <strong>Separation of Duties Policy:</strong> System Administrator accounts cannot be granted transaction approval permissions (<code>approval_scope</code>).
        </div>
    </div>
@endif

<form method="POST" action="{{ route('admin.roles.update', $role) }}">
    @csrf
    @method('PUT')

    <div class="d-grid gap-3 mb-4">
        @foreach ($permissionsByModule as $module => $perms)
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center py-2 px-3">
                    <span class="text-uppercase small fw-bold text-dark" style="letter-spacing: 0.05em;">
                        <i class="bi bi-folder2-open text-success me-1"></i>{{ str_replace('_', ' ', $module) }}
                    </span>
                    <span class="badge bg-light text-secondary border">{{ $perms->count() }} permissions</span>
                </div>
                <div class="card-body py-3">
                    <div class="row g-2">
                        @foreach ($perms as $perm)
                            @php
                                $blockedForAdmin = $role->slug === \App\Models\Role::SYSTEM_ADMIN && $perm->group_tag === 'approval_scope';
                            @endphp
                            <div class="col-md-4">
                                <label class="d-flex align-items-start gap-2 border rounded-3 p-2 h-100 {{ $blockedForAdmin ? 'bg-light text-muted' : 'bg-white' }}" style="cursor: {{ $blockedForAdmin ? 'not-allowed' : 'pointer' }};" for="perm_{{ $perm->id }}">
                                    <input
                                        type="checkbox"
                                        class="form-check-input mt-1 flex-shrink-0"
                                        id="perm_{{ $perm->id }}"
                                        name="permissions[]"
                                        value="{{ $perm->id }}"
                                        @checked(in_array($perm->id, $assignedIds, true))
                                        @disabled($blockedForAdmin)
                                    >
                                    <span class="small">
                                        <span class="fw-semibold d-block text-dark">{{ $perm->name }}</span>
                                        <code style="font-size: 0.72rem;">{{ $perm->slug }}</code>
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-success px-4">
            <i class="bi bi-check2-circle me-1"></i>Save Role Permissions
        </button>
        <a href="{{ route('admin.roles.index') }}" class="btn btn-outline-secondary">Back to Roles</a>
    </div>
</form>
@endsection
