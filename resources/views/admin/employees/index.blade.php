@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', 'Employee Directory')
@section('page-subtitle', 'Personnel master records linked to organizational units and equipment accountability')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('employees.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="{{ route('admin.employees.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Employee no., name, position...">
                    </div>
                    <select name="organizational_unit_id" class="form-select form-select-sm" style="width: 220px;" onchange="this.form.submit()">
                        <option value="">All Units</option>
                        @foreach ($units as $u)
                            <option value="{{ $u->id }}" @selected(request('organizational_unit_id') == $u->id)>{{ $u->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Filter</button>
                    @if (request()->filled('search') || request()->filled('organizational_unit_id'))
                        <a href="{{ route('admin.employees.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
                    @endif
                </form>
                <span class="small text-muted">{{ $employees->total() }} personnel</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Employee No.</th>
                            <th>Name &amp; Position</th>
                            <th>Organizational Unit</th>
                            <th>Login Account</th>
                            <th>Status</th>
                            @canperm('employees.edit')
                                <th class="text-end">Actions</th>
                            @endcanperm
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($employees as $emp)
                            <tr>
                                <td><code>{{ $emp->employee_no }}</code></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $emp->full_name }}</div>
                                    <div class="text-muted" style="font-size: 0.77rem;">{{ $emp->position ?? '—' }}</div>
                                </td>
                                <td>{{ $emp->organizationalUnit?->name }}</td>
                                <td>
                                    @if ($emp->user)
                                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">{{ $emp->user->role?->name }}</span>
                                    @else
                                        <span class="text-muted fst-italic">No login</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($emp->employment_status === 'active')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle text-capitalize">
                                            <span class="status-dot bg-success"></span>{{ $emp->employment_status }}
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border text-capitalize">
                                            <span class="status-dot bg-secondary"></span>{{ $emp->employment_status }}
                                        </span>
                                    @endif
                                </td>
                                @canperm('employees.edit')
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->id }}">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                </td>
                                @endcanperm
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-person-vcard fs-2 d-block mb-2 opacity-50"></i>
                                    No employees found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $employees->links() }}</div>
        </div>
    </div>

    @canperm('employees.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-person-plus-fill text-success"></i>
                <span>Add Employee Record</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.employees.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Employee No.</label>
                        <input type="text" name="employee_no" value="{{ old('employee_no') }}" class="form-control form-control-sm" placeholder="e.g., EMP-2026-008" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Organizational Unit</label>
                        <select name="organizational_unit_id" class="form-select form-select-sm" required>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">First Name</label>
                            <input type="text" name="first_name" value="{{ old('first_name') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Last Name</label>
                            <input type="text" name="last_name" value="{{ old('last_name') }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Position / Designation</label>
                        <input type="text" name="position" value="{{ old('position') }}" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Email (Optional)</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Employment Status</label>
                        <select name="employment_status" class="form-select form-select-sm" required>
                            <option value="active">Active</option>
                            <option value="transferred">Transferred</option>
                            <option value="resigned">Resigned</option>
                            <option value="retired">Retired</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">
                        <i class="bi bi-plus-lg me-1"></i>Add Employee
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endcanperm
</div>

@canperm('employees.edit')
@foreach ($employees as $emp)
<div class="modal fade" id="editEmpModal{{ $emp->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="POST" action="{{ route('admin.employees.update', $emp) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Employee: {{ $emp->employee_no }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <label class="form-label fw-semibold">Employee No.</label>
                            <input type="text" name="employee_no" value="{{ $emp->employee_no }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label fw-semibold">Organizational Unit</label>
                            <select name="organizational_unit_id" class="form-select form-select-sm" required>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" @selected($emp->organizational_unit_id === $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">First Name</label>
                            <input type="text" name="first_name" value="{{ $emp->first_name }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Last Name</label>
                            <input type="text" name="last_name" value="{{ $emp->last_name }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Position</label>
                        <input type="text" name="position" value="{{ $emp->position }}" class="form-control form-control-sm">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" value="{{ $emp->email }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="employment_status" class="form-select form-select-sm" required>
                                @foreach (['active', 'transferred', 'resigned', 'retired'] as $st)
                                    <option value="{{ $st }}" @selected($emp->employment_status === $st)>{{ ucfirst($st) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="empActive{{ $emp->id }}" name="is_active" value="1" @checked($emp->is_active)>
                        <label class="form-check-label" for="empActive{{ $emp->id }}">Record is Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endcanperm
@endsection
