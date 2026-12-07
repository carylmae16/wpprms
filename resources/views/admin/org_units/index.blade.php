@extends('layouts.app')

@section('title', 'Organizational Units')
@section('page-title', 'Organizational Units')
@section('page-subtitle', 'Campuses, colleges, departments, and administrative offices')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('org_units.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="{{ route('admin.org-units.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Search code or unit name...">
                    </div>
                    <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Search</button>
                    @if (request()->filled('search'))
                        <a href="{{ route('admin.org-units.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
                    @endif
                </form>
                <span class="small text-muted">{{ $units->total() }} units</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Unit Name</th>
                            <th>Type</th>
                            <th>Parent Unit</th>
                            <th>Employees</th>
                            <th>Status</th>
                            @canperm('org_units.edit')
                                <th class="text-end">Actions</th>
                            @endcanperm
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($units as $unit)
                            <tr>
                                <td><code>{{ $unit->code }}</code></td>
                                <td class="fw-semibold text-dark">{{ $unit->name }}</td>
                                <td><span class="badge bg-light text-dark border text-capitalize">{{ $unit->unit_type }}</span></td>
                                <td class="text-muted">{{ $unit->parent?->name ?? '—' }}</td>
                                <td><span class="fw-semibold text-dark">{{ $unit->employees_count }}</span></td>
                                <td>
                                    @if ($unit->is_active)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <span class="status-dot bg-success"></span>Active
                                        </span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <span class="status-dot bg-secondary"></span>Inactive
                                        </span>
                                    @endif
                                </td>
                                @canperm('org_units.edit')
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUnitModal{{ $unit->id }}">
                                        <i class="bi bi-pencil-square me-1"></i>Edit
                                    </button>
                                    <form method="POST" action="{{ route('admin.org-units.destroy', $unit) }}" class="d-inline" onsubmit="return confirm('Delete this organizational unit?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                                @endcanperm
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-building fs-2 d-block mb-2 opacity-50"></i>
                                    No organizational units found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $units->links() }}</div>
        </div>
    </div>

    @canperm('org_units.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-building-add text-success"></i>
                <span>Add Organizational Unit</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.org-units.store') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Unit Code</label>
                        <input type="text" name="code" value="{{ old('code') }}" class="form-control form-control-sm" placeholder="e.g., COL-ENG" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Unit Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" placeholder="e.g., College of Engineering" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Unit Type</label>
                        <select name="unit_type" class="form-select form-select-sm" required>
                            <option value="office">Office</option>
                            <option value="college">College</option>
                            <option value="department">Department</option>
                            <option value="campus">Campus</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Parent Unit (Optional)</label>
                        <select name="parent_id" class="form-select form-select-sm">
                            <option value="">— Top Level —</option>
                            @foreach ($parentUnits as $p)
                                <option value="{{ $p->id }}">{{ $p->code }} — {{ $p->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">
                        <i class="bi bi-plus-lg me-1"></i>Add Unit
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endcanperm
</div>

@canperm('org_units.edit')
@foreach ($units as $unit)
<div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="POST" action="{{ route('admin.org-units.update', $unit) }}">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Organizational Unit: {{ $unit->code }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unit Code</label>
                        <input type="text" name="code" value="{{ $unit->code }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Unit Name</label>
                        <input type="text" name="name" value="{{ $unit->name }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Unit Type</label>
                            <select name="unit_type" class="form-select form-select-sm" required>
                                @foreach (['office', 'college', 'department', 'campus'] as $t)
                                    <option value="{{ $t }}" @selected($unit->unit_type === $t)>{{ ucfirst($t) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Parent Unit</label>
                            <select name="parent_id" class="form-select form-select-sm">
                                <option value="">— Top Level —</option>
                                @foreach ($parentUnits as $p)
                                    @if ($p->id !== $unit->id)
                                        <option value="{{ $p->id }}" @selected($unit->parent_id === $p->id)>{{ $p->code }} — {{ $p->name }}</option>
                                    @endif
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" class="form-check-input" id="unitActive{{ $unit->id }}" name="is_active" value="1" @checked($unit->is_active)>
                        <label class="form-check-label" for="unitActive{{ $unit->id }}">Unit is Active</label>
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
