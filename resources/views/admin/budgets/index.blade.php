@extends('layouts.app')

@section('title', 'Budget Allocation')
@section('page-title', 'Budget Allocation Management')
@section('page-subtitle', 'Allocate, update, delete, and monitor End-User Unit annual procurement budgets against PPMP plans')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('settings.edit') || auth()->user()->hasPermission('ppmp.approve') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-wallet2 text-success me-2"></i>FY {{ $fiscalYear }} Office Budget Allocations</span>
                <span class="badge bg-success-subtle text-success border">Total: &#8369;{{ number_format((float) $allocations->sum('allocated_amount'), 2) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>End-User Unit</th>
                            <th>Fund Source</th>
                            <th class="text-end">Allocated</th>
                            <th class="text-end">Planned (PPMP)</th>
                            <th class="text-end">Remaining</th>
                            @canperm('settings.edit', 'ppmp.approve')
                                <th class="text-end">Actions</th>
                            @endcanperm
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($allocations as $alloc)
                            @php
                                $planned = (float) ($ppmpSpentByUnit[$alloc->organizational_unit_id] ?? 0);
                                $remaining = (float) $alloc->allocated_amount - $planned;
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $alloc->organizationalUnit?->name }}</div>
                                    <code>{{ $alloc->organizationalUnit?->code }}</code>
                                </td>
                                <td class="text-muted">{{ $alloc->fund_source }}</td>
                                <td class="text-end fw-semibold text-dark">&#8369;{{ number_format((float) $alloc->allocated_amount, 2) }}</td>
                                <td class="text-end text-primary">&#8369;{{ number_format($planned, 2) }}</td>
                                <td class="text-end fw-semibold {{ $remaining < 0 ? 'text-danger' : 'text-success' }}">&#8369;{{ number_format($remaining, 2) }}</td>
                                @canperm('settings.edit', 'ppmp.approve')
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editBudget{{ $alloc->id }}">Edit</button>
                                    <form method="POST" action="{{ route('admin.budgets.destroy', $alloc) }}" class="d-inline" onsubmit="return confirm('Delete this budget allocation?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </td>
                                @endcanperm
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">No budget allocations recorded for FY {{ $fiscalYear }}.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @canperm('settings.edit', 'ppmp.approve')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-cash-coin text-success me-2"></i>Allocate Office Budget</div>
            <div class="card-body">
                <form method="POST" action="{{ route('admin.budgets.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Fiscal Year</label>
                        <input type="number" name="fiscal_year" value="{{ $fiscalYear }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">End-User Unit</label>
                        <select name="organizational_unit_id" class="form-select form-select-sm" required>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Allocated Amount (&#8369;)</label>
                        <input type="number" step="0.01" min="0" name="allocated_amount" class="form-control form-control-sm" placeholder="500000.00" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Fund Source</label>
                        <input type="text" name="fund_source" value="General Appropriations Act (GAA)" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Annual allocation note">
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Save Budget Allocation</button>
                </form>
            </div>
        </div>
    </div>
    @endcanperm
</div>

@canperm('settings.edit', 'ppmp.approve')
@foreach ($allocations as $alloc)
<div class="modal fade" id="editBudget{{ $alloc->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;">
<form method="POST" action="{{ route('admin.budgets.update', $alloc) }}">@csrf @method('PUT')
<div class="modal-header"><h6 class="modal-title fw-bold">Update Budget: {{ $alloc->organizationalUnit?->name }}</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body small">
  <div class="mb-2"><label class="form-label fw-semibold">Allocated Amount (&#8369;)</label><input type="number" step="0.01" min="0" name="allocated_amount" value="{{ $alloc->allocated_amount }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Fund Source</label><input type="text" name="fund_source" value="{{ $alloc->fund_source }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Remarks</label><input type="text" name="remarks" value="{{ $alloc->remarks }}" class="form-control form-control-sm"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Update Budget</button></div>
</form></div></div></div>
@endforeach
@endcanperm
@endsection
