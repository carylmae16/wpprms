@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')
@section('page-subtitle', 'Fiscal Year ' . $stats['fiscal_year'] . ' · ' . ($user->employee?->organizationalUnit?->name ?? 'WPPRMS'))

@section('content')
@php
    $totalCatalog = max(1, ($catalogBreakdown['consumable'] ?? 0) + ($catalogBreakdown['semi_expendable'] ?? 0) + ($catalogBreakdown['ppe'] ?? 0));
    $cPct = round((($catalogBreakdown['consumable'] ?? 0) / $totalCatalog) * 100);
    $sPct = round((($catalogBreakdown['semi_expendable'] ?? 0) / $totalCatalog) * 100);
    $pPct = max(0, 100 - $cPct - $sPct);

    $circumference = 2 * M_PI * 46;
    $cDash = ($cPct / 100) * $circumference;
    $sDash = ($sPct / 100) * $circumference;
    $pDash = ($pPct / 100) * $circumference;
    $maxPerms = max(1, $roleBreakdown->max('permissions_count') ?? 1);
@endphp

<!-- Welcome Hero Banner -->
<div class="card border-0 mb-4" style="background: radial-gradient(circle at 88% 18%, rgba(250, 204, 21, 0.2), transparent 36%), linear-gradient(135deg, #0f4c2e 0%, #14532d 55%, #072617 100%); color: #fff;">
    <div class="card-body p-4">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge" style="background: rgba(250, 204, 21, 0.22); color: #fde047; border: 1px solid rgba(250, 204, 21, 0.35);">
                        <i class="bi bi-calendar-event me-1"></i>FY {{ $stats['fiscal_year'] }}
                    </span>
                    <span class="badge" style="background: rgba(255, 255, 255, 0.14); color: #ecfdf5; border: 1px solid rgba(255, 255, 255, 0.22);">
                        <i class="bi bi-shield-check me-1"></i>{{ $user->role?->name ?? 'Unassigned Role' }}
                    </span>
                    @if ($user->employee?->organizationalUnit)
                        <span class="badge" style="background: rgba(255, 255, 255, 0.1); color: #d1fae5;">
                            <i class="bi bi-building me-1"></i>{{ $user->employee->organizationalUnit->name }}
                        </span>
                    @endif
                </div>
                <h4 class="fw-bold mb-1 text-white">Welcome back, {{ $user->name }}</h4>
                <p class="mb-0 small" style="color: rgba(255, 255, 255, 0.8); max-width: 680px;">
                    {{ $user->role?->description ?? 'Manage institutional procurement planning, monitoring, and property accountability inside one unified workspace.' }}
                </p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <div class="d-inline-block text-start rounded-4 px-3 py-2" style="background: rgba(0, 0, 0, 0.24); border: 1px solid rgba(255, 255, 255, 0.14); backdrop-filter: blur(8px);">
                    <div class="text-uppercase" style="font-size: 0.65rem; letter-spacing: 0.08em; color: #bbf7d0;">COA Capitalization Threshold</div>
                    <div class="font-display fw-bold fs-4 text-warning lh-sm mt-1">&#8369;{{ number_format($stats['capitalization_threshold'], 2) }}</div>
                    <div style="font-size: 0.7rem; color: rgba(255, 255, 255, 0.74);">Semi-Expendable (&lt; &#8369;50k ICS) &middot; PPE (&ge; &#8369;50k PAR)</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KPI Stat Cards -->
@php $kpiColClass = auth()->user()->hasPermission('users.view') ? 'col-sm-6 col-xl-3' : 'col-sm-6 col-xl-4'; @endphp
<div class="row g-3 mb-4">
    @canperm('users.view')
    <div class="{{ $kpiColClass }}">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-medium mb-1">Active Users</div>
                    <div class="font-display fs-2 fw-bold lh-1 mb-2" style="color: #15803d;">{{ $stats['users_count'] }}</div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        {{ $stats['employees_count'] }} Employees &middot; {{ $stats['org_units_count'] }} Units
                    </div>
                </div>
                <span class="kpi-icon" style="background: rgba(21, 128, 61, 0.12); color: #15803d;">
                    <i class="bi bi-people-fill"></i>
                </span>
            </div>
        </div>
    </div>
    @endcanperm

    <div class="{{ $kpiColClass }}">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-medium mb-1">Catalog Items</div>
                    <div class="font-display fs-2 fw-bold lh-1 mb-2 text-primary">{{ $stats['catalog_items_count'] }}</div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        Shared across V1 PPMP &amp; V2 Inventory
                    </div>
                </div>
                <span class="kpi-icon" style="background: rgba(37, 99, 235, 0.12); color: #2563eb;">
                    <i class="bi bi-box-seam-fill"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="{{ $kpiColClass }}">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-medium mb-1">Version 1 · Procurement</div>
                    <div class="font-display fs-2 fw-bold lh-1 mb-2 text-dark">
                        {{ $stats['ppmps_count'] }} <span class="fs-6 fw-normal text-muted">PPMPs</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        {{ $stats['prs_count'] }} Procurement Requests
                    </div>
                </div>
                <span class="kpi-icon" style="background: rgba(51, 65, 85, 0.12); color: #475569;">
                    <i class="bi bi-file-earmark-check-fill"></i>
                </span>
            </div>
        </div>
    </div>

    <div class="{{ $kpiColClass }}">
        <div class="card kpi-card h-100">
            <div class="card-body d-flex align-items-start justify-content-between gap-3">
                <div>
                    <div class="text-muted small fw-medium mb-1">Version 2 · Property</div>
                    <div class="font-display fs-2 fw-bold lh-1 mb-2" style="color: #ca8a04;">
                        {{ $stats['properties_count'] }} <span class="fs-6 fw-normal text-muted">Units</span>
                    </div>
                    <div class="text-muted" style="font-size: 0.76rem;">
                        {{ $stats['disposals_count'] }} Disposal Records
                    </div>
                </div>
                <span class="kpi-icon" style="background: rgba(202, 138, 4, 0.14); color: #ca8a04;">
                    <i class="bi bi-pc-display"></i>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- Live Visual Analytics Row -->
<div class="row g-4 mb-4">
    <!-- Donut Chart: Catalog by COA Form -->
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-pie-chart-fill text-success"></i>
                    <span class="fw-semibold">Catalog by COA Classification</span>
                </div>
                <span class="badge bg-light text-secondary border" style="font-size: 0.68rem;">Circular 2022-004</span>
            </div>
            <div class="card-body d-flex flex-column flex-sm-row align-items-center justify-content-around gap-4">
                <div class="position-relative d-flex align-items-center justify-content-center" style="width: 132px; height: 132px;">
                    <svg viewBox="0 0 120 120" width="132" height="132" style="transform: rotate(-90deg);">
                        <circle cx="60" cy="60" r="46" fill="none" stroke="rgba(148,163,184,0.18)" stroke-width="14"/>
                        <circle cx="60" cy="60" r="46" fill="none" stroke="#0ea5e9" stroke-width="14"
                            stroke-dasharray="{{ number_format($cDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                            stroke-dashoffset="0" stroke-linecap="butt"/>
                        <circle cx="60" cy="60" r="46" fill="none" stroke="#eab308" stroke-width="14"
                            stroke-dasharray="{{ number_format($sDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                            stroke-dashoffset="-{{ number_format($cDash, 2, '.', '') }}" stroke-linecap="butt"/>
                        <circle cx="60" cy="60" r="46" fill="none" stroke="#15803d" stroke-width="14"
                            stroke-dasharray="{{ number_format($pDash, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                            stroke-dashoffset="-{{ number_format($cDash + $sDash, 2, '.', '') }}" stroke-linecap="butt"/>
                    </svg>
                    <div class="position-absolute text-center">
                        <div class="font-display fw-bold fs-4 lh-1 text-dark">{{ $stats['catalog_items_count'] }}</div>
                        <div class="text-muted" style="font-size: 0.68rem;">Items</div>
                    </div>
                </div>

                <div class="d-grid gap-2 flex-grow-1 w-100" style="max-width: 240px;">
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <span class="small fw-medium"><span class="status-dot" style="background:#0ea5e9;"></span>Consumable (RIS)</span>
                        <span class="fw-bold small text-dark">{{ $catalogBreakdown['consumable'] }} <span class="text-muted fw-normal">({{ $cPct }}%)</span></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <span class="small fw-medium"><span class="status-dot" style="background:#eab308;"></span>Semi-Exp. (ICS)</span>
                        <span class="fw-bold small text-dark">{{ $catalogBreakdown['semi_expendable'] }} <span class="text-muted fw-normal">({{ $sPct }}%)</span></span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center p-2 rounded-3 bg-light">
                        <span class="small fw-medium"><span class="status-dot" style="background:#15803d;"></span>PPE &ge; &#8369;50k (PAR)</span>
                        <span class="fw-bold small text-dark">{{ $catalogBreakdown['ppe'] }} <span class="text-muted fw-normal">({{ $pPct }}%)</span></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin RBAC Coverage OR Role-Specific Operational Summary -->
    <div class="col-lg-7">
        @canperm('roles.view')
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-steps text-success"></i>
                    <span class="fw-semibold">5-Role RBAC Coverage &amp; User Distribution</span>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle">67 Granular Permissions</span>
            </div>
            <div class="card-body d-grid gap-3">
                @foreach ($roleBreakdown as $r)
                    @php
                        $barWidth = round(($r->permissions_count / $maxPerms) * 100);
                        $barColor = match ($r->slug) {
                            'system_admin' => '#dc2626',
                            'requesting_office' => '#2563eb',
                            'procurement_bac' => '#15803d',
                            'supply_custodian' => '#ca8a04',
                            default => '#7c3aed',
                        };
                    @endphp
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1 small">
                            <span class="fw-semibold text-dark">{{ $r->name }}</span>
                            <span class="text-muted" style="font-size: 0.76rem;">
                                <strong class="text-dark">{{ $r->users_count }}</strong> {{ Str::plural('user', $r->users_count) }} &middot; {{ $r->permissions_count }} perms
                            </span>
                        </div>
                        <div class="progress" style="height: 8px; border-radius: 99px; background: rgba(148,163,184,0.18);">
                            <div class="progress-bar" role="progressbar" style="width: {{ $barWidth }}%; background-color: {{ $barColor }}; border-radius: 99px;"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @else
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-person-badge-fill text-success"></i>
                    <span class="fw-semibold">Your Authorized Workspace Scope</span>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $user->role?->name }}</span>
            </div>
            <div class="card-body d-flex flex-column justify-content-between gap-3 small">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="fw-semibold text-dark mb-1">{{ $user->employee?->organizationalUnit?->name ?? 'Assigned Institutional Unit' }}</div>
                    <div class="text-muted">{{ $user->role?->description }}</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @canperm('ppmp.view')
                        <a href="{{ route('ppmps.index') }}" class="btn btn-sm btn-success"><i class="bi bi-file-earmark-text me-1"></i>PPMP Management</a>
                    @endcanperm
                    @canperm('app.view')
                        <a href="{{ route('apps.index') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-layers me-1"></i>APP Consolidation</a>
                    @endcanperm
                    @canperm('pr.view')
                        <a href="{{ route('prs.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-cart-check me-1"></i>Procurement Requests</a>
                    @endcanperm
                    @canperm('po.view')
                        <a href="{{ route('pos.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-receipt-cutoff me-1"></i>Purchase Orders</a>
                    @endcanperm
                    @canperm('delivery.create', 'iar.process', 'iar.approve')
                        <a href="{{ route('deliveries.index') }}" class="btn btn-sm btn-outline-warning text-dark"><i class="bi bi-clipboard-check me-1"></i>Deliveries &amp; IAR</a>
                    @endcanperm
                    @canperm('issuance_request.view', 'issuance.view')
                        <a href="{{ route('issuances.index') }}" class="btn btn-sm btn-outline-dark"><i class="bi bi-person-badge me-1"></i>Issuance (RIS/ICS/PAR)</a>
                    @endcanperm
                    @canperm('disposal.view')
                        <a href="{{ route('disposals.index') }}" class="btn btn-sm btn-outline-danger"><i class="bi bi-trash3 me-1"></i>Disposal</a>
                    @endcanperm
                </div>
            </div>
        </div>
        @endcanperm
    </div>
</div>

<!-- Sequential Lifecycle Roadmap Strip -->
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-diagram-3-fill text-success"></i>
            <span class="fw-semibold">Sequential Procurement-to-Property Lifecycle</span>
        </div>
        <span class="badge bg-success-subtle text-success border border-success-subtle">
            <span class="status-dot bg-success"></span>All V1 + V2 Modules Active
        </span>
    </div>
    <div class="card-body py-3">
        <div class="row g-2 text-center">
            @foreach ([
                ['1. PPMP Plan', 'ppmps.index', 'ppmp.view'],
                ['2. APP Merge', 'apps.index', 'app.view'],
                ['3. PR & BAC', 'prs.index', 'pr.view'],
                ['4. Purchase Order', 'pos.index', 'po.view'],
                ['5. Delivery & IAR', 'deliveries.index', 'delivery.view'],
                ['6. Issue / Dispose', 'issuances.index', 'issuance.view'],
            ] as [$label, $routeName, $perm])
                <div class="col-6 col-md-4 col-lg-2">
                    @if ($user->hasPermission($perm))
                        <a href="{{ route($routeName) }}" class="text-decoration-none d-block p-2 rounded-3 border border-success h-100 bg-light kpi-card">
                            <div class="small fw-bold text-dark">{{ $label }}</div>
                            <span class="badge mt-1 bg-success text-white" style="font-size: 0.64rem;">Open</span>
                        </a>
                    @else
                        <div class="p-2 rounded-3 border h-100 bg-light opacity-75">
                            <div class="small fw-bold text-dark">{{ $label }}</div>
                            <span class="badge mt-1 bg-light text-secondary border" style="font-size: 0.64rem;">Role Scoped</span>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>

<!-- Quick Actions + Recent Activity -->
<div class="row g-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-lightning-charge-fill text-warning"></i>
                    <span class="fw-semibold">Quick Actions &amp; Active Modules</span>
                </div>
                <span class="badge bg-light text-secondary border">Press &#8984;K to jump</span>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    @canperm('users.view')
                    <div class="col-sm-6">
                        <a href="{{ route('admin.users.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(21,128,61,0.12); color: #15803d;">
                                <i class="bi bi-people-fill"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">Manage Users</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Accounts &amp; overrides</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm

                    @canperm('roles.view')
                    <div class="col-sm-6">
                        <a href="{{ route('admin.roles.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(202,138,4,0.14); color: #ca8a04;">
                                <i class="bi bi-shield-lock-fill"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">Configure Roles</div>
                                <div class="text-muted" style="font-size: 0.74rem;">5 roles &amp; 67 permissions</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm

                    @canperm('catalog.view')
                    <div class="col-sm-6">
                        <a href="{{ route('catalog.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(37,99,235,0.12); color: #2563eb;">
                                <i class="bi bi-box-seam-fill"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">Item Catalog</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Consumables, ICS &amp; PPE</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm

                    @canperm('org_units.create', 'org_units.edit')
                    <div class="col-sm-6">
                        <a href="{{ route('admin.org-units.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(100,116,139,0.14); color: #475569;">
                                <i class="bi bi-building-fill"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">Org Units</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Offices &amp; departments</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm

                    @canperm('employees.create', 'employees.edit')
                    <div class="col-sm-6">
                        <a href="{{ route('admin.employees.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(14,165,233,0.14); color: #0284c7;">
                                <i class="bi bi-person-vcard-fill"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">Employees</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Accountability directory</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm

                    @canperm('settings.view')
                    <div class="col-sm-6">
                        <a href="{{ route('admin.settings.index') }}" class="text-decoration-none d-flex align-items-center gap-3 p-3 rounded-3 border bg-white h-100 kpi-card">
                            <span class="kpi-icon" style="width: 38px; height: 38px; font-size: 1rem; background: rgba(124,58,237,0.12); color: #7c3aed;">
                                <i class="bi bi-sliders"></i>
                            </span>
                            <div>
                                <div class="fw-semibold text-dark small">System Settings</div>
                                <div class="text-muted" style="font-size: 0.74rem;">Thresholds &amp; approval rules</div>
                            </div>
                        </a>
                    </div>
                    @endcanperm
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-activity text-success"></i>
                    <span class="fw-semibold">Recent Activity</span>
                </div>
                @canperm('audit_logs.view')
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size: 0.75rem;">View All</a>
                @endcanperm
            </div>
            <div class="card-body p-0">
                @if ($recentAuditLogs->isNotEmpty())
                    <ul class="list-group list-group-flush">
                        @foreach ($recentAuditLogs as $log)
                            <li class="list-group-item px-3 py-3 d-flex justify-content-between align-items-start gap-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="status-dot bg-success mt-2"></span>
                                    <div>
                                        <code>{{ $log->action }}</code>
                                        <div class="text-muted small mt-1" style="font-size: 0.77rem;">
                                            {{ $log->user?->name ?? 'System' }}
                                        </div>
                                    </div>
                                </div>
                                <small class="text-muted text-nowrap" style="font-size: 0.72rem;">{{ $log->created_at?->diffForHumans() }}</small>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="p-5 text-center text-muted">
                        <i class="bi bi-journal-check fs-2 d-block mb-2 opacity-50"></i>
                        <div class="small fw-medium text-dark">No recent activity yet</div>
                        <div style="font-size: 0.78rem;">Actions are recorded automatically in the immutable audit trail.</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
