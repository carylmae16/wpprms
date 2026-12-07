@extends('layouts.app')

@section('title', 'PPMP Management')
@section('page-title', 'PPMP Preparation, Checking & Review')
@section('page-subtitle', 'Version 1 · Step 1 & 2 — Prepare annual office plans, validate submissions, and track revisions')

@section('content')
<!-- PPMP Submission Monitor & Deadline Banner -->
<div class="card mb-4">
    <div class="card-body py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div class="d-flex align-items-center gap-3">
            <span class="kpi-icon" style="width: 40px; height: 40px; background: rgba(21,128,61,0.12); color: #15803d;">
                <i class="bi bi-calendar2-week-fill"></i>
            </span>
            <div>
                <div class="fw-semibold text-dark small">FY {{ $fiscalYear }} PPMP Submission Monitor</div>
                <div class="text-muted" style="font-size: 0.78rem;">
                    <strong>{{ $submissionMonitor['submitted_units'] }}</strong> of <strong>{{ $submissionMonitor['total_units'] }}</strong> End-User Units have submitted PPMPs
                </div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                <i class="bi bi-alarm me-1"></i>Submission Deadline: <strong>{{ $submissionDeadline }}</strong>
            </span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('ppmp.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="{{ route('ppmps.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <select name="status" class="form-select form-select-sm" style="width: 190px;" onchange="this.form.submit()">
                        <option value="">All Statuses</option>
                        @foreach (['draft', 'submitted', 'returned', 'validated', 'approved', 'consolidated'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Filter</button>
                    @if (request()->filled('status'))
                        <a href="{{ route('ppmps.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
                    @endif
                </form>
                <span class="small text-muted">{{ $ppmps->total() }} {{ Str::plural('PPMP', $ppmps->total()) }}</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>PPMP No.</th>
                            <th>Requesting Office</th>
                            <th>Rev.</th>
                            <th>Items</th>
                            <th class="text-end">Est. Budget</th>
                            <th>Validation Status</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ppmps as $ppmp)
                            @php
                                $vMeta = $ppmp->validationStatusMeta();
                            @endphp
                            <tr>
                                <td>
                                    <code>{{ $ppmp->ppmp_no }}</code>
                                    <div class="text-muted" style="font-size: 0.72rem;">FY {{ $ppmp->fiscal_year }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $ppmp->organizationalUnit?->name }}</div>
                                    <div class="text-muted" style="font-size: 0.75rem;">By {{ $ppmp->preparedBy?->name }}</div>
                                </td>
                                <td><span class="badge bg-light text-dark border">v{{ $ppmp->revision_no }}</span></td>
                                <td>{{ $ppmp->items_count }}</td>
                                <td class="text-end fw-semibold text-dark">&#8369;{{ number_format((float) $ppmp->total_estimated_budget, 2) }}</td>
                                <td><span class="badge {{ $vMeta['badge'] }}">{{ $vMeta['label'] }}</span></td>
                                <td class="text-end">
                                    <a href="{{ route('ppmps.show', $ppmp) }}" class="btn btn-sm btn-outline-success">
                                        Open <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted py-5">
                                    <i class="bi bi-file-earmark-text fs-2 d-block mb-2 opacity-50"></i>
                                    No PPMPs found yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $ppmps->links() }}</div>
        </div>
    </div>

    @canperm('ppmp.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-file-earmark-plus-fill text-success"></i>
                <span>Create New PPMP</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('ppmps.store') }}" id="createPpmpForm">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Fiscal Year</label>
                        <input type="number" name="fiscal_year" value="{{ old('fiscal_year', $fiscalYear) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Requesting Office / Unit</label>
                        @php
                            $lockedUnitId = auth()->user()->role?->slug === 'requesting_office'
                                ? auth()->user()->employee?->organizational_unit_id
                                : null;
                        @endphp
                        @if ($lockedUnitId)
                            @php $lockedUnit = $units->firstWhere('id', $lockedUnitId); @endphp
                            <input type="hidden" name="organizational_unit_id" value="{{ $lockedUnitId }}">
                            <input type="text" class="form-control form-control-sm bg-light" value="{{ $lockedUnit?->name }}" readonly>
                        @else
                            <select name="organizational_unit_id" class="form-select form-select-sm" required>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}" @selected(auth()->user()->employee?->organizational_unit_id == $u->id)>{{ $u->name }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Initial Catalog Item</label>
                        <select name="catalog_item_id" id="createPpmpCatalog" class="form-select form-select-sm" required>
                            @foreach ($catalogItems as $item)
                                <option value="{{ $item->id }}" data-cost="{{ (float) $item->default_unit_cost }}">
                                    {{ $item->item_code }} — {{ $item->name }} (&#8369;{{ number_format((float) $item->default_unit_cost, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Annual Quantity</label>
                            <input type="number" name="quantity" id="createPpmpQty" min="1" value="{{ old('quantity', 1) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Procurement Mode</label>
                            <input type="text" name="procurement_mode" value="{{ old('procurement_mode', 'Small Value Procurement') }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="border rounded-3 p-2 bg-light mb-2">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-dark">Quarterly Schedule (Q1–Q4)</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="all-q1" data-q-scope="createPpmpForm">All Q1</button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="split-even" data-q-scope="createPpmpForm">Split Evenly</button>
                            </div>
                        </div>
                        <div class="row g-1">
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.68rem;">Q1 Jan–Mar</label>
                                <input type="number" name="q1_qty" min="0" value="{{ old('q1_qty', old('quantity', 1)) }}" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.68rem;">Q2 Apr–Jun</label>
                                <input type="number" name="q2_qty" min="0" value="{{ old('q2_qty', 0) }}" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.68rem;">Q3 Jul–Sep</label>
                                <input type="number" name="q3_qty" min="0" value="{{ old('q3_qty', 0) }}" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.68rem;">Q4 Oct–Dec</label>
                                <input type="number" name="q4_qty" min="0" value="{{ old('q4_qty', 0) }}" class="form-control form-control-sm q-input" required>
                            </div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-1" style="font-size: 0.72rem;">
                            <span class="q-status fw-semibold text-success">Allocated: 1 / 1 · Remaining: 0</span>
                            <span class="text-muted">Est. Total: <strong id="createPpmpEstTotal" class="text-dark">&#8369;0.00</strong></span>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks / Purpose</label>
                        <textarea name="remarks" rows="2" class="form-control form-control-sm" placeholder="Annual operational requirement...">{{ old('remarks') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2 q-submit">
                        <i class="bi bi-plus-lg me-1"></i>Create Draft PPMP
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endcanperm
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('createPpmpForm');
    if (!form) return;

    const qtyInput = document.getElementById('createPpmpQty');
    const catalogSel = document.getElementById('createPpmpCatalog');
    const estDisplay = document.getElementById('createPpmpEstTotal');
    const qInputs = Array.from(form.querySelectorAll('.q-input'));
    const statusEl = form.querySelector('.q-status');
    const submitBtn = form.querySelector('.q-submit');

    const formatPeso = (n) => '\u20B1' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const syncStatus = () => {
        const annual = Math.max(0, parseInt(qtyInput.value || '0', 10));
        const sum = qInputs.reduce((acc, el) => acc + Math.max(0, parseInt(el.value || '0', 10)), 0);
        const remaining = annual - sum;

        if (sum === annual && annual > 0) {
            statusEl.textContent = `Allocated: ${sum} / ${annual} · Remaining: 0`;
            statusEl.className = 'q-status fw-semibold text-success';
            submitBtn.disabled = false;
        } else if (remaining > 0) {
            statusEl.textContent = `Allocated: ${sum} / ${annual} · Unallocated: ${remaining}`;
            statusEl.className = 'q-status fw-semibold text-warning-emphasis';
            submitBtn.disabled = true;
        } else {
            statusEl.textContent = `Allocated: ${sum} / ${annual} · Over by ${Math.abs(remaining)}`;
            statusEl.className = 'q-status fw-semibold text-danger';
            submitBtn.disabled = true;
        }

        const opt = catalogSel.options[catalogSel.selectedIndex];
        const unitCost = parseFloat(opt?.dataset.cost || '0');
        estDisplay.textContent = formatPeso(annual * unitCost);
    };

    qtyInput.addEventListener('input', () => {
        const annual = Math.max(0, parseInt(qtyInput.value || '0', 10));
        const otherSum = qInputs.slice(1).reduce((acc, el) => acc + Math.max(0, parseInt(el.value || '0', 10)), 0);
        if (otherSum === 0) {
            qInputs[0].value = annual;
        }
        syncStatus();
    });

    qInputs.forEach((el) => el.addEventListener('input', syncStatus));
    catalogSel.addEventListener('change', syncStatus);

    form.querySelectorAll('[data-q-action]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const annual = Math.max(0, parseInt(qtyInput.value || '0', 10));
            if (btn.dataset.qAction === 'all-q1') {
                qInputs[0].value = annual;
                qInputs[1].value = 0;
                qInputs[2].value = 0;
                qInputs[3].value = 0;
            } else if (btn.dataset.qAction === 'split-even') {
                const base = Math.floor(annual / 4);
                let rem = annual % 4;
                qInputs.forEach((el) => {
                    el.value = base + (rem > 0 ? 1 : 0);
                    if (rem > 0) rem--;
                });
            }
            syncStatus();
        });
    });

    syncStatus();
});
</script>
@endpush
@endsection
