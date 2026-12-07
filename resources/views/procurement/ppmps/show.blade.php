@extends('layouts.app')

@section('title', $ppmp->ppmp_no)
@section('page-title', 'PPMP Detail: ' . $ppmp->ppmp_no)
@section('page-subtitle', $ppmp->organizationalUnit?->name . ' · FY ' . $ppmp->fiscal_year . ' · Revision v' . $ppmp->revision_no)

@section('content')
@php
    $validationMeta = $ppmp->validationStatusMeta();
    $currentStep = $validationMeta['step'];
    $workflowSteps = [
        1 => 'Draft',
        2 => 'Submitted',
        3 => 'Checked / Validated',
        4 => 'Approved',
        5 => 'APP Consolidated',
    ];
@endphp
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <a href="{{ route('ppmps.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Back to PPMP List
    </a>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('ppmps.print', $ppmp) }}" target="_blank" class="btn btn-sm btn-outline-dark">
            <i class="bi bi-printer me-1"></i>Print PPMP
        </a>
        <span class="badge {{ $validationMeta['badge'] }}">Validation Status: {{ $validationMeta['label'] }}</span>
        <span class="badge bg-light text-dark border">Est. Budget: &#8369;{{ number_format((float) $ppmp->total_estimated_budget, 2) }}</span>
    </div>
</div>

<!-- Strict PPMP Approval Sequence Stepper -->
<div class="card mb-4">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 small">
            @foreach ($workflowSteps as $stepNum => $stepLabel)
                @php
                    $isComplete = $currentStep > $stepNum || ($stepNum === 5 && $currentStep === 5);
                    $isCurrent = $currentStep === $stepNum;
                @endphp
                <div class="d-flex align-items-center gap-1 {{ $isComplete ? 'text-success fw-semibold' : ($isCurrent ? 'text-primary fw-semibold' : 'text-muted') }}">
                    <i class="bi {{ $isComplete ? 'bi-check-circle-fill' : ($isCurrent ? 'bi-record-circle-fill' : 'bi-circle') }}"></i>
                    <span>{{ $stepNum }}. {{ $stepLabel }}</span>
                </div>
                @if (! $loop->last)
                    <i class="bi bi-chevron-right text-muted d-none d-md-inline"></i>
                @endif
            @endforeach
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <!-- Line Items -->
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-list-check text-success me-2"></i>Planned Line Items</span>
                @if (in_array($ppmp->status, ['draft', 'returned'], true))
                    <div class="d-flex gap-2">
                        @canperm('ppmp.submit')
                        <form method="POST" action="{{ route('ppmps.submit', $ppmp) }}">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-success">
                                <i class="bi bi-send-fill me-1"></i>{{ $ppmp->status === 'returned' ? 'Resubmit for Validation' : 'Submit for Validation' }}
                            </button>
                        </form>
                        @endcanperm
                        @if ($ppmp->status === 'draft')
                            @canperm('ppmp.edit', 'ppmp.create')
                            <form method="POST" action="{{ route('ppmps.destroy', $ppmp) }}" onsubmit="return confirm('Delete this draft PPMP?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash3 me-1"></i>Delete Draft
                                </button>
                            </form>
                            @endcanperm
                        @endif
                    </div>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Item</th>
                            <th>Annual Qty</th>
                            <th>Q1 / Q2 / Q3 / Q4</th>
                            <th class="text-end">Estimated Unit Cost</th>
                            <th class="text-end">Estimated Total</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($ppmp->items as $item)
                            @php
                                $qSum = (int) $item->q1_qty + (int) $item->q2_qty + (int) $item->q3_qty + (int) $item->q4_qty;
                                $qMismatch = $qSum !== (int) $item->quantity;
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->item_description }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $item->procurement_mode }}</div>
                                </td>
                                <td><strong>{{ $item->quantity }}</strong> {{ $item->unit_of_measure }}</td>
                                <td>
                                    <span class="badge bg-light text-dark border fw-normal">
                                        {{ $item->q1_qty }} / {{ $item->q2_qty }} / {{ $item->q3_qty }} / {{ $item->q4_qty }}
                                    </span>
                                    @if ($qMismatch)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">Mismatch</span>
                                    @endif
                                </td>
                                <td class="text-end">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                                <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->estimated_total_cost, 2) }}</td>
                                <td class="text-end text-nowrap">
                                    @if ($item->is_included_in_app)
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Consolidated</span>
                                    @elseif (in_array($ppmp->status, ['draft', 'returned'], true) && auth()->user()->hasPermission('ppmp.edit'))
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary py-0 px-2 me-1 btn-edit-ppmp-item"
                                                title="Edit line item & quarterly schedule"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editPpmpItemModal"
                                                data-action="{{ route('ppmps.items.update', [$ppmp, $item]) }}"
                                                data-description="{{ $item->item_description }}"
                                                data-uom="{{ $item->unit_of_measure }}"
                                                data-unit-cost="{{ (float) $item->estimated_unit_cost }}"
                                                data-quantity="{{ $item->quantity }}"
                                                data-q1="{{ $item->q1_qty }}"
                                                data-q2="{{ $item->q2_qty }}"
                                                data-q3="{{ $item->q3_qty }}"
                                                data-q4="{{ $item->q4_qty }}"
                                                data-mode="{{ $item->procurement_mode }}">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('ppmps.items.destroy', [$ppmp, $item]) }}" class="d-inline" onsubmit="return confirm('Remove this line item from the PPMP?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" title="Remove line item">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="badge bg-light text-secondary border">Locked</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if (in_array($ppmp->status, ['draft', 'returned'], true))
                @canperm('ppmp.edit', 'ppmp.create')
                <div class="card-footer">
                    <form method="POST" action="{{ route('ppmps.items.store', $ppmp) }}" id="addPpmpItemForm">
                        @csrf
                        <div class="row g-2 align-items-end mb-2">
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold mb-1">Add Catalog Item</label>
                                <select name="catalog_item_id" id="addItemCatalog" class="form-select form-select-sm" required>
                                    @foreach ($catalogItems as $c)
                                        <option value="{{ $c->id }}" data-cost="{{ (float) $c->default_unit_cost }}">
                                            {{ $c->item_code }} — {{ $c->name }} (&#8369;{{ number_format((float) $c->default_unit_cost, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label small fw-semibold mb-1">Annual Qty</label>
                                <input type="number" name="quantity" id="addItemQty" min="1" value="1" class="form-control form-control-sm" required>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-semibold mb-1">Procurement Mode</label>
                                <input type="text" name="procurement_mode" value="Small Value Procurement" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-success w-100 q-submit">Add Item</button>
                            </div>
                        </div>
                        <div class="row g-2 align-items-end bg-light rounded-2 p-2 border">
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q1 (Jan–Mar)</label>
                                <input type="number" name="q1_qty" min="0" value="1" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q2 (Apr–Jun)</label>
                                <input type="number" name="q2_qty" min="0" value="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q3 (Jul–Sep)</label>
                                <input type="number" name="q3_qty" min="0" value="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-6 col-md-2">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q4 (Oct–Dec)</label>
                                <input type="number" name="q4_qty" min="0" value="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-12 col-md-4 d-flex flex-column justify-content-end">
                                <div class="d-flex justify-content-between align-items-center mb-1" style="font-size: 0.72rem;">
                                    <span class="q-status fw-semibold text-success">Allocated: 1 / 1 · Remaining: 0</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center" style="font-size: 0.72rem;">
                                    <div class="d-flex gap-2">
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="all-q1">All Q1</button>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="split-even">Split Evenly</button>
                                    </div>
                                    <span class="text-muted">Est.: <strong id="addItemEstTotal" class="text-dark">&#8369;0.00</strong></span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                @endcanperm
            @endif
        </div>

        <!-- Approval History -->
        <div class="card">
            <div class="card-header fw-semibold">
                <i class="bi bi-clock-history text-success me-2"></i>Approval History (Checking, Validation &amp; Approval)
            </div>
            <div class="card-body p-0">
                @forelse ($ppmp->reviews as $rev)
                    @php
                        $revBadge = match ($rev->decision) {
                            'approved' => 'bg-success-subtle text-success border border-success-subtle',
                            'validated' => 'bg-primary-subtle text-primary border border-primary-subtle',
                            'returned', 'rejected' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                            default => 'bg-light text-dark border',
                        };
                    @endphp
                    <div class="p-3 border-bottom d-flex justify-content-between align-items-start gap-2 small">
                        <div>
                            <span class="badge bg-light text-dark border me-1">v{{ $rev->revision_no }}</span>
                            <span class="badge {{ $revBadge }} text-capitalize me-1">{{ str_replace('_', ' ', $rev->stage) }}</span>
                            <strong class="text-capitalize">{{ $rev->decision }}</strong> by {{ $rev->reviewer?->name }}
                            @if ($rev->reviewer?->role)
                                <span class="text-muted">({{ $rev->reviewer->role->name }})</span>
                            @endif
                            @if ($rev->remarks)
                                <div class="text-muted mt-1">{{ $rev->remarks }}</div>
                            @endif
                        </div>
                        <small class="text-muted text-nowrap">{{ $rev->reviewed_at?->format('M d, Y H:i') }}</small>
                    </div>
                @empty
                    <div class="p-4 text-center text-muted small">No validation or approval history recorded yet.</div>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Right Workflow Actions -->
    <div class="col-lg-4 d-grid gap-3 align-content-start">
        @if ($ppmp->status === 'submitted')
            @canperm('ppmp.validate', 'ppmp.return')
            @if ($ppmp->prepared_by_user_id !== auth()->id())
            <div class="card border-primary">
                <div class="card-header fw-semibold text-primary">
                    <i class="bi bi-clipboard2-check me-1"></i>Procurement Unit: Checking &amp; Validation
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('ppmps.validate', $ppmp) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Decision</label>
                            <select name="decision" id="ppmpValidationDecision" class="form-select form-select-sm" required>
                                @canperm('ppmp.validate')
                                    <option value="validated">Mark Validated (Forward to Approving Authority)</option>
                                @endcanperm
                                @canperm('ppmp.return')
                                    <option value="returned">Return for Correction (Remarks Required)</option>
                                @endcanperm
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Validation Remarks <span id="validationRemarksReq" class="text-danger d-none">*</span></label>
                            <textarea name="remarks" id="ppmpValidationRemarks" rows="2" class="form-control form-control-sm" placeholder="Notes on completeness, pricing, or corrections..."></textarea>
                            <div class="form-text" style="font-size: 0.72rem;">Mandatory when returning a PPMP for correction.</div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary w-100">Record Validation Result</button>
                    </form>
                </div>
            </div>
            @endif
            @endcanperm

            @canperm('ppmp.approve')
            <div class="alert alert-info small mb-0">
                <i class="bi bi-shield-lock-fill me-1"></i>
                <strong>Awaiting Validation:</strong> Per the strict PPMP workflow, Procurement / BAC Personnel must complete Checking &amp; Validation before Approving Authority decision is enabled.
            </div>
            @endcanperm
        @endif

        @if (in_array($ppmp->status, ['validated', 'reviewed'], true))
            @canperm('ppmp.approve', 'ppmp.reject')
            @if ($ppmp->prepared_by_user_id !== auth()->id())
            <div class="card border-success">
                <div class="card-header fw-semibold text-success">
                    <i class="bi bi-patch-check-fill me-1"></i>Approving Authority Decision
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('ppmps.approve', $ppmp) }}">
                        @csrf
                        <div class="mb-2">
                            <label class="form-label small fw-semibold">Approval Decision</label>
                            <select name="decision" id="ppmpApprovalDecision" class="form-select form-select-sm" required>
                                @canperm('ppmp.approve')
                                    <option value="approved">Approve PPMP for APP Consolidation</option>
                                @endcanperm
                                @canperm('ppmp.reject')
                                    <option value="rejected">Reject &amp; Return to Office (Remarks Required)</option>
                                @endcanperm
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Remarks <span id="approvalRemarksReq" class="text-danger d-none">*</span></label>
                            <textarea name="remarks" id="ppmpApprovalRemarks" rows="2" class="form-control form-control-sm" placeholder="Approval or rejection remarks..."></textarea>
                        </div>
                        <button type="submit" class="btn btn-sm btn-success w-100">Submit Approval Decision</button>
                    </form>
                </div>
            </div>
            @else
            <div class="alert alert-warning small mb-0">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <strong>Maker-Checker Control:</strong> You prepared this PPMP and cannot approve your own submission.
            </div>
            @endif
            @endcanperm
        @endif

        <div class="card">
            <div class="card-header fw-semibold">PPMP Details &amp; Purpose</div>
            <div class="card-body small d-grid gap-2">
                <div class="d-flex justify-content-between"><span class="text-muted">Validation Status</span><span class="badge {{ $validationMeta['badge'] }}">{{ $validationMeta['label'] }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Prepared By</span><strong class="text-dark">{{ $ppmp->preparedBy?->name }}</strong></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Submitted At</span><span>{{ $ppmp->submitted_at?->format('M d, Y H:i') ?? 'Not yet' }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Approved By</span><span>{{ $ppmp->approvedBy?->name ?? 'Pending' }}</span></div>
                <div class="d-flex justify-content-between"><span class="text-muted">Approved At</span><span>{{ $ppmp->approved_at?->format('M d, Y H:i') ?? 'Pending' }}</span></div>
                <hr class="my-1">
                @if (in_array($ppmp->status, ['draft', 'returned'], true) && auth()->user()->hasPermission('ppmp.edit'))
                    <form method="POST" action="{{ route('ppmps.update', $ppmp) }}">
                        @csrf
                        @method('PUT')
                        <label class="form-label small fw-semibold mb-1">Remarks / Purpose</label>
                        <textarea name="remarks" rows="2" class="form-control form-control-sm mb-2" placeholder="Describe the office's operational purpose...">{{ old('remarks', $ppmp->remarks) }}</textarea>
                        <button type="submit" class="btn btn-sm btn-outline-success w-100">Save Remarks</button>
                    </form>
                @else
                    <div>
                        <span class="text-muted d-block">Remarks / Purpose</span>
                        <span class="text-dark">{{ $ppmp->remarks ?: '—' }}</span>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

@if (in_array($ppmp->status, ['draft', 'returned'], true) && auth()->user()->hasPermission('ppmp.edit'))
<!-- Edit PPMP Line Item Modal -->
<div class="modal fade" id="editPpmpItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="editPpmpItemForm">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-semibold">
                        <i class="bi bi-pencil-square text-success me-2"></i>Edit PPMP Line Item
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body small">
                    <div class="p-2 bg-light border rounded-3 mb-3">
                        <div class="fw-semibold text-dark" id="editItemDescription">—</div>
                        <div class="text-muted" style="font-size: 0.74rem;">
                            Recorded Estimated Unit Cost: <strong id="editItemUnitCostDisplay" class="text-dark">&#8369;0.00</strong> / <span id="editItemUom">unit</span>
                            <span class="badge bg-secondary-subtle text-secondary border ms-1">Protected</span>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-5">
                            <label class="form-label small fw-semibold">Annual Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="editItemQty" min="1" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-7">
                            <label class="form-label small fw-semibold">Proposed Procurement Mode</label>
                            <input type="text" name="procurement_mode" id="editItemMode" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <div class="border rounded-3 p-2 bg-light mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold text-dark">Quarterly Procurement Schedule (Q1–Q4)</span>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="all-q1">All Q1</button>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.72rem;" data-q-action="split-even">Split Evenly</button>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q1 Jan–Mar</label>
                                <input type="number" name="q1_qty" id="editItemQ1" min="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q2 Apr–Jun</label>
                                <input type="number" name="q2_qty" id="editItemQ2" min="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q3 Jul–Sep</label>
                                <input type="number" name="q3_qty" id="editItemQ3" min="0" class="form-control form-control-sm q-input" required>
                            </div>
                            <div class="col-3">
                                <label class="form-label mb-0 text-muted" style="font-size: 0.70rem;">Q4 Oct–Dec</label>
                                <input type="number" name="q4_qty" id="editItemQ4" min="0" class="form-control form-control-sm q-input" required>
                            </div>
                        </div>
                        <div class="mt-2" style="font-size: 0.75rem;">
                            <span class="q-status fw-semibold text-success">Allocated: 0 / 0 · Remaining: 0</span>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center p-2 bg-white border rounded-3">
                        <span class="text-muted">Recalculated Estimated Total Cost</span>
                        <strong id="editItemEstTotal" class="text-success fs-6">&#8369;0.00</strong>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success q-submit">Save Changes</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const formatPeso = (n) => '\u20B1' + Number(n || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    function bindQuarterAllocator(form, qtyInput, getUnitCost, estDisplay) {
        if (!form || !qtyInput) return null;
        const qInputs = Array.from(form.querySelectorAll('.q-input'));
        const statusEl = form.querySelector('.q-status');
        const submitBtn = form.querySelector('.q-submit');

        const sync = () => {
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

            if (estDisplay) {
                estDisplay.textContent = formatPeso(annual * getUnitCost());
            }
        };

        qtyInput.addEventListener('input', () => {
            const annual = Math.max(0, parseInt(qtyInput.value || '0', 10));
            const otherSum = qInputs.slice(1).reduce((acc, el) => acc + Math.max(0, parseInt(el.value || '0', 10)), 0);
            if (otherSum === 0) {
                qInputs[0].value = annual;
            }
            sync();
        });

        qInputs.forEach((el) => el.addEventListener('input', sync));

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
                sync();
            });
        });

        sync();
        return sync;
    }

    // Add Line Item quarterly allocator
    const addForm = document.getElementById('addPpmpItemForm');
    const addCatalog = document.getElementById('addItemCatalog');
    const addQty = document.getElementById('addItemQty');
    const addEst = document.getElementById('addItemEstTotal');
    const syncAdd = bindQuarterAllocator(
        addForm,
        addQty,
        () => parseFloat(addCatalog?.options[addCatalog.selectedIndex]?.dataset.cost || '0'),
        addEst
    );
    if (addCatalog && syncAdd) {
        addCatalog.addEventListener('change', syncAdd);
    }

    // Edit Line Item modal quarterly allocator
    const editForm = document.getElementById('editPpmpItemForm');
    let activeEditUnitCost = 0;
    const syncEdit = bindQuarterAllocator(
        editForm,
        document.getElementById('editItemQty'),
        () => activeEditUnitCost,
        document.getElementById('editItemEstTotal')
    );

    document.querySelectorAll('.btn-edit-ppmp-item').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!editForm) return;
            editForm.action = btn.dataset.action;
            document.getElementById('editItemDescription').textContent = btn.dataset.description;
            document.getElementById('editItemUom').textContent = btn.dataset.uom;
            activeEditUnitCost = parseFloat(btn.dataset.unitCost || '0');
            document.getElementById('editItemUnitCostDisplay').textContent = formatPeso(activeEditUnitCost);
            document.getElementById('editItemQty').value = btn.dataset.quantity;
            document.getElementById('editItemMode').value = btn.dataset.mode || 'Small Value Procurement';
            document.getElementById('editItemQ1').value = btn.dataset.q1;
            document.getElementById('editItemQ2').value = btn.dataset.q2;
            document.getElementById('editItemQ3').value = btn.dataset.q3;
            document.getElementById('editItemQ4').value = btn.dataset.q4;
            if (syncEdit) syncEdit();
        });
    });

    // Validation & Approval remarks mandatory toggles
    const valSel = document.getElementById('ppmpValidationDecision');
    const valRem = document.getElementById('ppmpValidationRemarks');
    const valReq = document.getElementById('validationRemarksReq');
    if (valSel && valRem) {
        const syncVal = () => {
            const need = valSel.value === 'returned';
            valRem.required = need;
            if (valReq) valReq.classList.toggle('d-none', !need);
        };
        valSel.addEventListener('change', syncVal);
        syncVal();
    }

    const appSel = document.getElementById('ppmpApprovalDecision');
    const appRem = document.getElementById('ppmpApprovalRemarks');
    const appReq = document.getElementById('approvalRemarksReq');
    if (appSel && appRem) {
        const syncApp = () => {
            const need = appSel.value === 'rejected';
            appRem.required = need;
            if (appReq) appReq.classList.toggle('d-none', !need);
        };
        appSel.addEventListener('change', syncApp);
        syncApp();
    }
});
</script>
@endpush
@endsection
