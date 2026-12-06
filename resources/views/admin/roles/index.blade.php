@extends('layouts.app')

@section('title', 'Roles & Permissions')
@section('page-title', 'Five Primary Roles & RBAC Matrix')
@section('page-subtitle', 'Configure default module permissions for each institutional primary role')

@section('content')
<div class="row g-3">
    @foreach ($roles as $role)
        @php
            $roleStyles = [
                'system_admin' => ['bg' => '#fef2f2', 'color' => '#b91c1c', 'icon' => 'bi-shield-lock-fill'],
                'requesting_office' => ['bg' => '#eff6ff', 'color' => '#1d4ed8', 'icon' => 'bi-person-workspace'],
                'procurement_bac' => ['bg' => '#ecfdf5', 'color' => '#0f4c2e', 'icon' => 'bi-briefcase-fill'],
                'supply_custodian' => ['bg' => '#fefce8', 'color' => '#a16207', 'icon' => 'bi-box-seam-fill'],
                'approving_authority' => ['bg' => '#f5f3ff', 'color' => '#6d28d9', 'icon' => 'bi-patch-check-fill'],
            ][$role->slug] ?? ['bg' => '#f1f5f9', 'color' => '#334155', 'icon' => 'bi-shield-check'];
        @endphp
        <div class="col-md-6">
            <div class="card kpi-card h-100">
                <div class="card-body d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="kpi-icon" style="background: {{ $roleStyles['bg'] }}; color: {{ $roleStyles['color'] }};">
                                <i class="bi {{ $roleStyles['icon'] }}"></i>
                            </span>
                            <div>
                                <h6 class="fw-bold mb-1 text-dark">{{ $role->name }}</h6>
                                <code>{{ $role->slug }}</code>
                            </div>
                        </div>
                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                            {{ $role->users_count }} {{ Str::plural('user', $role->users_count) }}
                        </span>
                    </div>

                    <p class="text-muted small flex-grow-1 mb-3">{{ $role->description }}</p>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <div class="small text-muted">
                            <i class="bi bi-key me-1"></i><strong class="text-dark">{{ $role->permissions_count }}</strong> default permissions
                        </div>
                        @canperm('roles.edit')
                            <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-success">
                                <i class="bi bi-sliders me-1"></i>Configure Permissions
                            </a>
                        @endcanperm
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
