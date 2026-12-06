<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — WPPRMS</title>
    <script>
        (function () {
            const savedTheme = localStorage.getItem('wpprms_theme');
            if (savedTheme === 'dark' || savedTheme === 'light') {
                document.documentElement.setAttribute('data-theme', savedTheme);
            }
            if (localStorage.getItem('wpprms_sidebar_collapsed') === '1') {
                document.documentElement.classList.add('sidebar-collapsed-init');
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --brand-primary: #0f4c2e;
            --brand-primary-mid: #145c38;
            --brand-primary-dark: #072a19;
            --brand-accent: #eab308;
            --surface-canvas: #f3f6f5;
            --surface-card: #ffffff;
            --surface-muted: #f8fafc;
            --surface-topbar: rgba(255, 255, 255, 0.88);
            --border-subtle: #e2e8f0;
            --text-primary: #0f172a;
            --text-muted: #64748b;
            --code-bg: #f1f5f9;
            --code-color: #0f4c2e;
            --sidebar-width: 274px;
            --sidebar-collapsed-width: 82px;
            --radius-card: 16px;
            --radius-control: 10px;
        }

        [data-theme="dark"] {
            --surface-canvas: #0b1411;
            --surface-card: #111d19;
            --surface-muted: #162620;
            --surface-topbar: rgba(17, 29, 25, 0.88);
            --border-subtle: #20362e;
            --text-primary: #f1f5f9;
            --text-muted: #94a3b8;
            --code-bg: #182b24;
            --code-color: #6ee7b7;
        }

        body {
            background-color: var(--surface-canvas);
            color: var(--text-primary);
            font-family: 'Inter', system-ui, -apple-system, "Segoe UI", Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        h1, h2, h3, h4, h5, h6, .font-display {
            font-family: 'Plus Jakarta Sans', 'Inter', system-ui, sans-serif;
            letter-spacing: -0.02em;
        }

        [data-theme="dark"] .text-dark { color: #f1f5f9 !important; }
        [data-theme="dark"] .text-muted { color: #94a3b8 !important; }
        [data-theme="dark"] .bg-white { background-color: var(--surface-card) !important; }
        [data-theme="dark"] .bg-light { background-color: var(--surface-muted) !important; color: #e2e8f0 !important; }
        [data-theme="dark"] .border, [data-theme="dark"] .border-top, [data-theme="dark"] .border-bottom, [data-theme="dark"] .border-end { border-color: var(--border-subtle) !important; }
        [data-theme="dark"] .table { --bs-table-bg: transparent; --bs-table-color: #e2e8f0; --bs-table-hover-bg: rgba(255,255,255,0.035); --bs-table-hover-color: #ffffff; border-color: var(--border-subtle); }
        [data-theme="dark"] .table thead th { background: #14241e; color: #94a3b8; border-color: var(--border-subtle); }
        [data-theme="dark"] .list-group-item { background: transparent; color: #e2e8f0; border-color: var(--border-subtle); }
        [data-theme="dark"] .form-control, [data-theme="dark"] .form-select, [data-theme="dark"] .input-group-text { background-color: #162620; border-color: #29443a; color: #f1f5f9; }
        [data-theme="dark"] .form-control::placeholder { color: #64748b; }
        [data-theme="dark"] .btn-outline-secondary { color: #cbd5e1; border-color: #334e44; }
        [data-theme="dark"] .btn-outline-secondary:hover { background-color: #1e332b; color: #fff; }
        [data-theme="dark"] .modal-content { background-color: var(--surface-card); border-color: var(--border-subtle); color: var(--text-primary); }

        /* Sidebar */
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            background: linear-gradient(180deg, #0f4c2e 0%, #093520 55%, #062114 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            box-shadow: 4px 0 28px rgba(4, 24, 15, 0.2);
            transition: width 0.24s cubic-bezier(0.4, 0, 0.2, 1), transform 0.24s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar .brand {
            padding: 1.15rem 1.15rem 1.05rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            flex-shrink: 0;
        }

        .brand-mark {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, #facc15 0%, #ca8a04 100%);
            color: #072a19;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-weight: 800;
            font-size: 0.95rem;
            box-shadow: 0 4px 14px rgba(234, 179, 8, 0.34);
            flex-shrink: 0;
        }

        .sidebar-scroll {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            padding: 0.5rem 0.72rem 1.25rem;
        }
        .sidebar-scroll::-webkit-scrollbar { width: 4px; }
        .sidebar-scroll::-webkit-scrollbar-thumb { background: rgba(255, 255, 255, 0.16); border-radius: 99px; }

        .sidebar .nav-section {
            font-size: 0.67rem;
            text-transform: uppercase;
            letter-spacing: 0.11em;
            color: rgba(255, 255, 255, 0.45);
            padding: 1rem 0.75rem 0.4rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .sidebar .nav-link {
            color: rgba(255, 255, 255, 0.82);
            padding: 0.62rem 0.85rem;
            margin-bottom: 3px;
            border-radius: 11px;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-size: 0.87rem;
            font-weight: 500;
            white-space: nowrap;
            transition: background-color 0.16s ease, color 0.16s ease, transform 0.16s ease;
        }

        .sidebar .nav-link i {
            font-size: 1.02rem;
            opacity: 0.9;
            width: 20px;
            text-align: center;
            flex-shrink: 0;
        }

        .sidebar .nav-link:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
            transform: translateX(2px);
        }

        .sidebar .nav-link.active {
            color: #fff;
            background: linear-gradient(90deg, rgba(250, 204, 21, 0.2) 0%, rgba(255, 255, 255, 0.12) 100%);
            font-weight: 600;
            box-shadow: inset 3px 0 0 var(--brand-accent);
        }

        .sidebar .nav-link.active i {
            color: #fde047;
            opacity: 1;
        }

        .sidebar .nav-link.disabled-phase {
            color: rgba(255, 255, 255, 0.4);
            cursor: default;
        }
        .sidebar .nav-link.disabled-phase:hover {
            background: transparent;
            transform: none;
            color: rgba(255, 255, 255, 0.4);
        }

        .phase-pill {
            font-size: 0.62rem;
            font-weight: 700;
            padding: 0.15rem 0.46rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.09);
            color: rgba(255, 255, 255, 0.65);
            border: 1px solid rgba(255, 255, 255, 0.12);
        }

        .sidebar-footer {
            padding: 0.85rem 0.95rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.18);
            flex-shrink: 0;
        }

        /* Collapsed Desktop Sidebar */
        @media (min-width: 992px) {
            body.sidebar-collapsed .sidebar,
            html.sidebar-collapsed-init .sidebar {
                width: var(--sidebar-collapsed-width);
            }
            body.sidebar-collapsed .main-wrapper,
            html.sidebar-collapsed-init .main-wrapper {
                margin-left: var(--sidebar-collapsed-width);
            }
            body.sidebar-collapsed .sidebar .nav-label,
            body.sidebar-collapsed .sidebar .nav-section,
            body.sidebar-collapsed .sidebar .phase-pill,
            body.sidebar-collapsed .sidebar .brand-text,
            body.sidebar-collapsed .sidebar .user-meta,
            html.sidebar-collapsed-init .sidebar .nav-label,
            html.sidebar-collapsed-init .sidebar .nav-section,
            html.sidebar-collapsed-init .sidebar .phase-pill,
            html.sidebar-collapsed-init .sidebar .brand-text,
            html.sidebar-collapsed-init .sidebar .user-meta {
                display: none !important;
            }
            body.sidebar-collapsed .sidebar .nav-link,
            html.sidebar-collapsed-init .sidebar .nav-link {
                justify-content: center;
                padding: 0.68rem;
            }
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .sidebar-backdrop {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.5);
            backdrop-filter: blur(3px);
            z-index: 1035;
        }

        /* Main Area */
        .main-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.24s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: var(--surface-topbar);
            backdrop-filter: blur(14px);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.78rem 1.75rem;
        }

        .cmd-trigger {
            background: var(--surface-muted);
            border: 1px solid var(--border-subtle);
            color: var(--text-muted);
            border-radius: 10px;
            padding: 0.36rem 0.75rem;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: border-color 0.15s ease, color 0.15s ease;
        }
        .cmd-trigger:hover {
            border-color: #15803d;
            color: var(--text-primary);
        }
        .cmd-kbd {
            font-size: 0.68rem;
            padding: 0.08rem 0.35rem;
            border-radius: 5px;
            background: var(--surface-card);
            border: 1px solid var(--border-subtle);
            font-family: ui-monospace, monospace;
        }

        .content-shell {
            padding: 1.5rem 1.75rem 2.25rem;
            flex-grow: 1;
            max-width: 1480px;
            width: 100%;
            animation: fadeSlideIn 0.26s ease-out;
        }

        @keyframes fadeSlideIn {
            from { opacity: 0; transform: translateY(6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Cards & Surfaces */
        .card {
            background: var(--surface-card);
            border: 1px solid var(--border-subtle);
            border-radius: var(--radius-card);
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04), 0 6px 18px rgba(15, 23, 42, 0.025);
            overflow: hidden;
        }

        .card-header {
            background: var(--surface-card);
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.95rem 1.25rem;
        }

        .card-body { padding: 1.25rem; }

        .card-footer {
            background: var(--surface-muted);
            border-top: 1px solid var(--border-subtle);
            padding: 0.8rem 1.25rem;
        }

        /* KPI Hover */
        .kpi-card {
            transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
        }
        .kpi-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.09);
            border-color: rgba(21, 128, 61, 0.35);
        }
        .kpi-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        /* Tables */
        .table {
            --bs-table-hover-bg: #f8fafc;
            border-color: var(--border-subtle);
        }
        .table thead th {
            font-size: 0.71rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            font-weight: 700;
            color: #475569;
            background: #f8fafc;
            border-bottom: 1px solid var(--border-subtle);
            padding: 0.78rem 1rem;
            white-space: nowrap;
        }
        .table tbody td {
            padding: 0.85rem 1rem;
            vertical-align: middle;
        }

        /* Controls & Buttons */
        .form-control, .form-select {
            border-radius: var(--radius-control);
            border-color: #cbd5e1;
            font-size: 0.875rem;
            padding: 0.48rem 0.78rem;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .form-control:focus, .form-select:focus {
            border-color: #15803d;
            box-shadow: 0 0 0 3px rgba(21, 128, 61, 0.16);
        }

        .btn {
            border-radius: var(--radius-control);
            font-weight: 500;
            transition: all 0.15s ease;
        }
        .btn-success {
            background-color: #14532d;
            border-color: #14532d;
        }
        .btn-success:hover, .btn-success:focus {
            background-color: #0f3d21;
            border-color: #0f3d21;
        }
        .btn-outline-success {
            color: #14532d;
            border-color: #14532d;
        }
        .btn-outline-success:hover {
            background-color: #14532d;
            border-color: #14532d;
        }
        [data-theme="dark"] .btn-outline-success {
            color: #6ee7b7;
            border-color: #15803d;
        }

        code {
            background: var(--code-bg);
            color: var(--code-color);
            padding: 0.15rem 0.42rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge {
            font-weight: 600;
            letter-spacing: 0.01em;
            padding: 0.36em 0.65em;
            border-radius: 999px;
        }

        .status-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            margin-right: 5px;
            vertical-align: middle;
        }

        .alert { border-radius: 12px; border: 1px solid transparent; }
        .alert-success { background: #ecfdf5; border-color: #a7f3d0; color: #065f46; }
        .alert-danger { background: #fef2f2; border-color: #fecaca; color: #991b1b; }

        .cmd-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 0.85rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--text-primary);
            transition: background 0.14s ease;
        }
        .cmd-item:hover {
            background: var(--surface-muted);
            color: var(--text-primary);
        }

        @media (max-width: 991.98px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .sidebar-backdrop.show { display: block; }
            .main-wrapper { margin-left: 0 !important; }
            .topbar { padding: 0.72rem 1rem; }
            .content-shell { padding: 1.15rem 1rem 1.75rem; }
        }

        @media print {
            .sidebar, .topbar, .no-print { display: none !important; }
            .main-wrapper { margin-left: 0 !important; }
            .content-shell { padding: 0 !important; }
        }
    </style>
    @stack('styles')
</head>
<body>
@php
    $authUser = auth()->user();
    $initials = collect(explode(' ', trim($authUser->name ?? 'U')))
        ->filter()
        ->take(2)
        ->map(fn ($part) => strtoupper(substr($part, 0, 1)))
        ->implode('');
@endphp

<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<aside class="sidebar" id="appSidebar">
    <div class="brand d-flex align-items-center justify-content-between">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center text-decoration-none text-white" style="gap: 0.72rem;">
            <span class="brand-mark">WP</span>
            <div class="brand-text">
                <div class="font-display fw-bold lh-1" style="font-size: 1.05rem;">WPPRMS</div>
                <small class="text-white-50 d-block mt-1" style="font-size: 0.69rem;">Procurement &amp; Property</small>
            </div>
        </a>
        <button type="button" class="btn btn-sm text-white-50 d-lg-none p-1" id="sidebarClose" aria-label="Close navigation">
            <i class="bi bi-x-lg"></i>
        </button>
    </div>

    <div class="sidebar-scroll">
        <nav class="nav flex-column">
            <div class="nav-section">Workspace</div>
            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" title="Dashboard">
                <i class="bi bi-grid-1x2-fill"></i>
                <span class="nav-label">Dashboard</span>
            </a>

            @canperm('catalog.view')
            <a href="{{ route('catalog.index') }}" class="nav-link {{ request()->routeIs('catalog.*') ? 'active' : '' }}" title="Item Catalog">
                <i class="bi bi-box-seam-fill"></i>
                <span class="nav-label">Item Catalog</span>
            </a>
            @endcanperm

            @canperm('ppmp.view', 'app.view', 'pr.view', 'po.view')
            <div class="nav-section">Version 1 · Procurement</div>
            @canperm('ppmp.view')
            <a href="{{ route('ppmps.index') }}" class="nav-link {{ request()->routeIs('ppmps.*') ? 'active' : '' }}" title="PPMP Management">
                <i class="bi bi-file-earmark-text-fill"></i>
                <span class="nav-label">PPMP Management</span>
            </a>
            @endcanperm
            @canperm('app.view')
            <a href="{{ route('apps.index') }}" class="nav-link {{ request()->routeIs('apps.*') ? 'active' : '' }}" title="APP Consolidation">
                <i class="bi bi-layers-fill"></i>
                <span class="nav-label">APP Consolidation</span>
            </a>
            @endcanperm
            @canperm('pr.view')
            <a href="{{ route('prs.index') }}" class="nav-link {{ request()->routeIs('prs.*') ? 'active' : '' }}" title="Procurement Requests">
                <i class="bi bi-cart-check-fill"></i>
                <span class="nav-label">Procurement Requests</span>
            </a>
            @endcanperm
            @canperm('po.view')
            <a href="{{ route('pos.index') }}" class="nav-link {{ request()->routeIs('pos.*') ? 'active' : '' }}" title="Purchase Orders">
                <i class="bi bi-receipt-cutoff"></i>
                <span class="nav-label">Purchase Orders</span>
            </a>
            @endcanperm
            @endcanperm

            @canperm('delivery.create', 'iar.process', 'iar.approve', 'issuance_request.view', 'issuance.view', 'disposal.view')
            <div class="nav-section">Version 2 · Property</div>
            @canperm('delivery.create', 'iar.process', 'iar.approve')
            <a href="{{ route('deliveries.index') }}" class="nav-link {{ request()->routeIs('deliveries.*') ? 'active' : '' }}" title="Deliveries, IAR & Inventory">
                <i class="bi bi-clipboard-check-fill"></i>
                <span class="nav-label">Deliveries &amp; IAR</span>
            </a>
            @endcanperm
            @canperm('issuance_request.view', 'issuance.view')
            <a href="{{ route('issuances.index') }}" class="nav-link {{ request()->routeIs('issuances.*') ? 'active' : '' }}" title="Issuance RIS/ICS/PAR">
                <i class="bi bi-person-badge-fill"></i>
                <span class="nav-label">Issuance (RIS/ICS/PAR)</span>
            </a>
            @endcanperm
            @canperm('disposal.view')
            <a href="{{ route('disposals.index') }}" class="nav-link {{ request()->routeIs('disposals.*') ? 'active' : '' }}" title="Disposal Management">
                <i class="bi bi-trash3-fill"></i>
                <span class="nav-label">Disposal Management</span>
            </a>
            @endcanperm
            @endcanperm

            @canperm('users.view', 'roles.view', 'org_units.create', 'employees.create', 'settings.view', 'audit_logs.view')
            <div class="nav-section">Administration</div>
            @canperm('users.view')
            <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" title="Users & Overrides">
                <i class="bi bi-people-fill"></i>
                <span class="nav-label">Users &amp; Overrides</span>
            </a>
            @endcanperm
            @canperm('roles.view')
            <a href="{{ route('admin.roles.index') }}" class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" title="Roles & Permissions">
                <i class="bi bi-shield-lock-fill"></i>
                <span class="nav-label">Roles &amp; Permissions</span>
            </a>
            @endcanperm
            @canperm('org_units.create', 'org_units.edit')
            <a href="{{ route('admin.org-units.index') }}" class="nav-link {{ request()->routeIs('admin.org-units.*') ? 'active' : '' }}" title="Organizational Units">
                <i class="bi bi-building-fill"></i>
                <span class="nav-label">Organizational Units</span>
            </a>
            @endcanperm
            @canperm('employees.create', 'employees.edit')
            <a href="{{ route('admin.employees.index') }}" class="nav-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" title="Employees">
                <i class="bi bi-person-vcard-fill"></i>
                <span class="nav-label">Employees</span>
            </a>
            @endcanperm
            @canperm('settings.view', 'catalog.create')
            <a href="{{ route('admin.references.index') }}" class="nav-link {{ request()->routeIs('admin.references.*') ? 'active' : '' }}" title="Reference Libraries">
                <i class="bi bi-collection-fill"></i>
                <span class="nav-label">Reference Libraries</span>
            </a>
            @endcanperm
            @canperm('settings.view', 'ppmp.validate', 'ppmp.approve')
            <a href="{{ route('admin.budgets.index') }}" class="nav-link {{ request()->routeIs('admin.budgets.*') ? 'active' : '' }}" title="Budget Allocation">
                <i class="bi bi-wallet2"></i>
                <span class="nav-label">Budget Allocation</span>
            </a>
            @endcanperm
            @canperm('settings.view')
            <a href="{{ route('admin.settings.index') }}" class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" title="System Settings">
                <i class="bi bi-sliders"></i>
                <span class="nav-label">System Settings</span>
            </a>
            @endcanperm
            @canperm('audit_logs.view')
            <a href="{{ route('admin.audit-logs.index') }}" class="nav-link {{ request()->routeIs('admin.audit-logs.*') ? 'active' : '' }}" title="Audit Logs">
                <i class="bi bi-journal-text"></i>
                <span class="nav-label">Audit Logs</span>
            </a>
            @endcanperm
            @endcanperm
        </nav>
    </div>

    <div class="sidebar-footer">
        <div class="d-flex align-items-center gap-2">
            <span class="avatar-circle" style="background: rgba(250, 204, 21, 0.2); color: #fde047; border: 1px solid rgba(250, 204, 21, 0.34);">
                {{ $initials }}
            </span>
            <div class="user-meta overflow-hidden">
                <div class="fw-semibold text-truncate text-white" style="font-size: 0.82rem;">{{ $authUser->name }}</div>
                <div class="text-white-50 text-truncate" style="font-size: 0.69rem;">{{ $authUser->role?->name ?? 'Unassigned Role' }}</div>
            </div>
        </div>
    </div>
</aside>

<div class="main-wrapper">
    <header class="topbar d-flex justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle" aria-label="Open navigation">
                <i class="bi bi-list fs-5 lh-1"></i>
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm d-none d-lg-inline-flex align-items-center" id="desktopCollapseToggle" title="Collapse / Expand Sidebar">
                <i class="bi bi-layout-sidebar-inset"></i>
            </button>
            <div class="ms-1">
                <h5 class="mb-0 fw-bold text-dark" style="font-size: 1.1rem;">@yield('page-title', 'Dashboard')</h5>
                <div class="text-muted" style="font-size: 0.77rem;">@yield('page-subtitle', 'Web-Based Procurement Plan, Request, and Monitoring System')</div>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button" class="cmd-trigger d-none d-md-inline-flex" data-bs-toggle="modal" data-bs-target="#quickJumpModal">
                <i class="bi bi-search"></i>
                <span>Quick Jump</span>
                <span class="cmd-kbd">&#8984;K</span>
            </button>

            <button type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center justify-content-center" id="themeToggle" style="width: 34px; height: 34px;" title="Toggle Light / Dark Theme" aria-label="Toggle theme">
                <i class="bi bi-moon-stars" id="themeIcon"></i>
            </button>

            <div class="d-none d-xl-flex align-items-center gap-2 px-2 border-start border-end">
                <span class="avatar-circle" style="width: 32px; height: 32px; background: #ecfdf5; color: #0f4c2e; border: 1px solid #bbf7d0;">
                    {{ $initials }}
                </span>
                <div class="lh-sm">
                    <div class="fw-semibold text-dark" style="font-size: 0.8rem;">{{ $authUser->name }}</div>
                    <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.64rem; padding: 0.18em 0.52em;">
                        {{ $authUser->role?->name ?? 'Unassigned Role' }}
                    </span>
                </div>
            </div>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1 px-3">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="d-none d-sm-inline">Sign Out</span>
                </button>
            </form>
        </div>
    </header>

    <main class="content-shell">
        @if (session('status'))
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5"></i>
                <div>{{ session('status') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <div class="d-flex align-items-start gap-2">
                    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                    <div>
                        <strong class="d-block">Please review the following:</strong>
                        <ul class="mb-0 mt-1 small">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="px-4 py-3 text-muted border-top bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 no-print" style="font-size: 0.77rem;">
        <div>
            <strong class="text-dark">WPPRMS</strong> &middot; Integrated Procurement-to-Property Management System
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-secondary border">RA 12009</span>
            <span class="badge bg-light text-secondary border">COA Circular 2022-004</span>
            <span class="badge bg-light text-secondary border">JC 2024-1</span>
        </div>
    </footer>
</div>

<!-- Quick Jump Command Modal -->
<div class="modal fade" id="quickJumpModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-body p-3">
                <div class="input-group mb-3">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="quickJumpInput" placeholder="Jump to a module (Dashboard, Users, Catalog, Audit Logs...)" autocomplete="off">
                </div>
                <div id="quickJumpList" class="d-grid gap-1">
                    <a href="{{ route('dashboard') }}" class="cmd-item" data-keywords="dashboard home overview kpi">
                        <span><i class="bi bi-grid-1x2-fill text-success me-2"></i>Dashboard</span>
                        <small class="text-muted">Overview</small>
                    </a>
                    @canperm('catalog.view')
                    <a href="{{ route('catalog.index') }}" class="cmd-item" data-keywords="item catalog supplies equipment ris ics par">
                        <span><i class="bi bi-box-seam-fill text-primary me-2"></i>Standardized Item Catalog</span>
                        <small class="text-muted">Shared Master</small>
                    </a>
                    @endcanperm
                    @canperm('ppmp.view')
                    <a href="{{ route('ppmps.index') }}" class="cmd-item" data-keywords="ppmp plan procurement preparation validation">
                        <span><i class="bi bi-file-earmark-text-fill text-success me-2"></i>PPMP Management</span>
                        <small class="text-muted">Version 1</small>
                    </a>
                    @endcanperm
                    @canperm('app.view')
                    <a href="{{ route('apps.index') }}" class="cmd-item" data-keywords="app annual procurement plan consolidation">
                        <span><i class="bi bi-layers-fill text-success me-2"></i>APP Consolidation</span>
                        <small class="text-muted">Version 1</small>
                    </a>
                    @endcanperm
                    @canperm('pr.view')
                    <a href="{{ route('prs.index') }}" class="cmd-item" data-keywords="pr procurement request bac monitoring">
                        <span><i class="bi bi-cart-check-fill text-primary me-2"></i>Procurement Requests</span>
                        <small class="text-muted">Version 1</small>
                    </a>
                    @endcanperm
                    @canperm('po.view')
                    <a href="{{ route('pos.index') }}" class="cmd-item" data-keywords="po purchase order supplier">
                        <span><i class="bi bi-receipt-cutoff text-primary me-2"></i>Purchase Orders</span>
                        <small class="text-muted">Version 1</small>
                    </a>
                    @endcanperm
                    @canperm('delivery.view', 'iar.view', 'inventory.view')
                    <a href="{{ route('deliveries.index') }}" class="cmd-item" data-keywords="deliveries iar inspection inventory stock property registry">
                        <span><i class="bi bi-clipboard-check-fill text-warning me-2"></i>Deliveries, IAR &amp; Property Registry</span>
                        <small class="text-muted">Version 2</small>
                    </a>
                    @endcanperm
                    @canperm('issuance_request.view', 'issuance.view')
                    <a href="{{ route('issuances.index') }}" class="cmd-item" data-keywords="issuance ris ics par accountability transfer">
                        <span><i class="bi bi-person-badge-fill text-warning me-2"></i>Issuance (RIS / ICS / PAR)</span>
                        <small class="text-muted">Version 2</small>
                    </a>
                    @endcanperm
                    @canperm('disposal.view')
                    <a href="{{ route('disposals.index') }}" class="cmd-item" data-keywords="disposal iirup iirusp wmr unserviceable">
                        <span><i class="bi bi-trash3-fill text-danger me-2"></i>Disposal Management</span>
                        <small class="text-muted">Version 2</small>
                    </a>
                    @endcanperm
                    @canperm('users.view')
                    <a href="{{ route('admin.users.index') }}" class="cmd-item" data-keywords="users accounts login overrides permissions">
                        <span><i class="bi bi-people-fill text-success me-2"></i>User Management &amp; Overrides</span>
                        <small class="text-muted">Administration</small>
                    </a>
                    @endcanperm
                    @canperm('roles.view')
                    <a href="{{ route('admin.roles.index') }}" class="cmd-item" data-keywords="roles rbac permissions matrix">
                        <span><i class="bi bi-shield-lock-fill text-warning me-2"></i>Five Primary Roles &amp; RBAC</span>
                        <small class="text-muted">Administration</small>
                    </a>
                    @endcanperm
                    @canperm('org_units.view')
                    <a href="{{ route('admin.org-units.index') }}" class="cmd-item" data-keywords="organizational units campuses colleges offices departments">
                        <span><i class="bi bi-building-fill text-secondary me-2"></i>Organizational Units</span>
                        <small class="text-muted">Administration</small>
                    </a>
                    @endcanperm
                    @canperm('employees.view')
                    <a href="{{ route('admin.employees.index') }}" class="cmd-item" data-keywords="employees staff personnel accountability">
                        <span><i class="bi bi-person-vcard-fill text-info me-2"></i>Employee Directory</span>
                        <small class="text-muted">Administration</small>
                    </a>
                    @endcanperm
                    @canperm('settings.view')
                    <a href="{{ route('admin.settings.index') }}" class="cmd-item" data-keywords="settings threshold 50000 fiscal year approval rules">
                        <span><i class="bi bi-sliders text-success me-2"></i>System Settings &amp; Rules</span>
                        <small class="text-muted">Configuration</small>
                    </a>
                    @endcanperm
                    @canperm('audit_logs.view')
                    <a href="{{ route('admin.audit-logs.index') }}" class="cmd-item" data-keywords="audit logs trail history security">
                        <span><i class="bi bi-journal-text text-dark me-2"></i>Immutable Audit Logs</span>
                        <small class="text-muted">Security</small>
                    </a>
                    @endcanperm
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    (function () {
        // Mobile Drawer
        const sidebar = document.getElementById('appSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        const openBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarClose');

        function closeSidebar() {
            sidebar?.classList.remove('open');
            backdrop?.classList.remove('show');
        }
        openBtn?.addEventListener('click', function () {
            sidebar?.classList.add('open');
            backdrop?.classList.add('show');
        });
        closeBtn?.addEventListener('click', closeSidebar);
        backdrop?.addEventListener('click', closeSidebar);

        // Desktop Sidebar Collapse
        if (document.documentElement.classList.contains('sidebar-collapsed-init')) {
            document.body.classList.add('sidebar-collapsed');
            document.documentElement.classList.remove('sidebar-collapsed-init');
        }
        document.getElementById('desktopCollapseToggle')?.addEventListener('click', function () {
            document.body.classList.toggle('sidebar-collapsed');
            localStorage.setItem('wpprms_sidebar_collapsed', document.body.classList.contains('sidebar-collapsed') ? '1' : '0');
        });

        // Theme Toggle
        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        function syncThemeIcon() {
            const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
            if (themeIcon) {
                themeIcon.className = isDark ? 'bi bi-sun-fill text-warning' : 'bi bi-moon-stars';
            }
        }
        syncThemeIcon();
        themeToggle?.addEventListener('click', function () {
            const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('wpprms_theme', next);
            syncThemeIcon();
        });

        // Quick Jump Modal (Cmd/Ctrl + K)
        const modalEl = document.getElementById('quickJumpModal');
        const jumpInput = document.getElementById('quickJumpInput');
        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                if (modalEl) {
                    bootstrap.Modal.getOrCreateInstance(modalEl).show();
                }
            }
        });
        modalEl?.addEventListener('shown.bs.modal', function () {
            jumpInput?.focus();
            jumpInput?.select();
        });
        jumpInput?.addEventListener('input', function () {
            const q = this.value.trim().toLowerCase();
            document.querySelectorAll('#quickJumpList .cmd-item').forEach(function (item) {
                const hay = (item.textContent + ' ' + (item.dataset.keywords || '')).toLowerCase();
                item.style.display = !q || hay.includes(q) ? 'flex' : 'none';
            });
        });

        // Reusable Show/Hide Password Toggle for Admin Forms
        document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const target = document.getElementById(this.dataset.togglePassword);
                if (!target) return;
                const icon = this.querySelector('i');
                const isPassword = target.type === 'password';
                target.type = isPassword ? 'text' : 'password';
                if (icon) {
                    icon.className = isPassword ? 'bi bi-eye-slash' : 'bi bi-eye';
                }
            });
        });
    })();
</script>
@stack('scripts')
</body>
</html>
