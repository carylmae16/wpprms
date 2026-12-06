@extends('layouts.app')

@section('title', 'System Settings')
@section('page-title', 'System Settings & Approval Rules')
@section('page-subtitle', 'Configurable institutional parameters, COA thresholds, and delegated approval workflow rules')

@section('content')
<!-- Submission Deadline & System Backup Row -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-calendar-check-fill text-success"></i>
                <span>PPMP Submission Deadline</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.settings.deadline') }}" class="row g-2 align-items-end">
                    @csrf
                    @method('PUT')
                    <div class="col-md-7">
                        <label class="form-label small fw-semibold">Official Submission Deadline</label>
                        <input type="date" name="ppmp_submission_deadline" value="{{ $submissionDeadline }}" class="form-control form-control-sm" @disabled(! auth()->user()->hasPermission('settings.edit')) required>
                    </div>
                    <div class="col-md-5">
                        @canperm('settings.edit')
                        <button type="submit" class="btn btn-sm btn-success w-100">
                            <i class="bi bi-calendar2-check me-1"></i>Update Deadline
                        </button>
                        @endcanperm
                    </div>
                </form>
                <div class="form-text mt-2">Displayed live to all End-User Units and Procurement monitors on the PPMP Management screen.</div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-database-down text-primary"></i>
                <span>System Database Backup</span>
            </div>
            <div class="card-body d-flex flex-column justify-content-between">
                <p class="small text-muted mb-3">Download an immediate timestamped backup snapshot of the WPPRMS database. Every backup download is recorded in the immutable audit trail.</p>
                @canperm('settings.edit')
                <form method="POST" action="{{ route('admin.settings.backup') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2">
                        <i class="bi bi-cloud-arrow-down-fill me-1"></i>Download System Backup Now
                    </button>
                </form>
                @endcanperm
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-7">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-sliders text-success"></i>
                <span>Configurable Parameters</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.settings.update') }}">
                    @csrf
                    @method('PUT')
                    @foreach ($settings as $setting)
                        <div class="mb-3 pb-3 {{ !$loop->last ? 'border-bottom' : '' }}">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-semibold mb-0">
                                    <code>{{ $setting->key }}</code>
                                </label>
                                <span class="badge bg-light text-secondary border text-uppercase" style="font-size: 0.65rem;">{{ $setting->group }}</span>
                            </div>
                            <input
                                type="text"
                                name="settings[{{ $setting->key }}]"
                                value="{{ old('settings.' . $setting->key, $setting->value) }}"
                                class="form-control form-control-sm"
                                @disabled(! auth()->user()->hasPermission('settings.edit'))
                            >
                            @if ($setting->description)
                                <div class="form-text" style="font-size: 0.76rem;">{{ $setting->description }}</div>
                            @endif
                        </div>
                    @endforeach

                    @canperm('settings.edit')
                        <button type="submit" class="btn btn-sm btn-success px-4 py-2">
                            <i class="bi bi-check2 me-1"></i>Save Settings
                        </button>
                    @endcanperm
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-diagram-2-fill text-success"></i>
                <span>Active Approval Workflow Rules</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Module</th>
                            <th>Step</th>
                            <th>Required Permission</th>
                            <th>Gate</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($approvalRules as $rule)
                            <tr>
                                <td class="fw-semibold text-dark text-uppercase">{{ str_replace('_', ' ', $rule->module_type) }}</td>
                                <td><span class="badge bg-light text-dark border">#{{ $rule->step_order }}</span></td>
                                <td><code>{{ $rule->approver_permission }}</code></td>
                                <td>
                                    <span class="badge bg-{{ $rule->is_required ? 'success-subtle text-success border border-success-subtle' : 'secondary-subtle text-secondary border' }}">
                                        {{ $rule->is_required ? 'Required' : 'Optional' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="card-footer small text-muted">
                <i class="bi bi-shield-check text-success me-1"></i>Approval rules enforce Maker-Checker separation and support multiple scoped Approving Authorities.
            </div>
        </div>
    </div>
</div>
@endsection
