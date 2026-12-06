@extends('layouts.app')

@section('title', 'Procurement Requests')
@section('page-title', 'Procurement Requests & BAC Monitoring')
@section('page-subtitle', 'Version 1 · Step 4 & 5 — Submit requests strictly against approved PPMP/APP balances and track BAC milestones')

@section('content')
@if ($hasAllocationInconsistencies)
    <div class="alert alert-warning small d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-exclamation-triangle-fill fs-5"></i>
        <div>
            <strong>Allocation Reconciliation Notice:</strong> One or more historical PPMP/APP line items show cumulative committed quantities exceeding approved quantities. Existing historical records are preserved for audit review and reconciliation.
        </div>
    </div>
@endif

@if ($availableLinks->isNotEmpty())
<div class="card mb-4">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">
            <i class="bi bi-bar-chart-steps text-success me-2"></i>Approved Office-Level PPMP / APP Allocation Balances
        </span>
        <span class="small text-muted">FY {{ $fiscalYear }} &middot; Office allocations remain isolated even after APP consolidation</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Office &amp; Reference</th>
                    <th>Item Description</th>
                    <th class="text-end">Approved Quantity</th>
                    <th class="text-end">Committed Quantity</th>
                    <th class="text-end">Ordered / Delivered</th>
                    <th class="text-end">Remaining Quantity</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($availableLinks as $link)
                    @php
                        $sum = $linkSummaries[$link->id] ?? [
                            'approved_quantity' => (int) $link->consolidated_quantity,
                            'committed_quantity' => 0,
                            'ordered_quantity' => 0,
                            'delivered_quantity' => 0,
                            'remaining_quantity' => (int) $link->consolidated_quantity,
                            'has_inconsistency' => false,
                        ];
                        $unitBudget = $unitBudgetSummaries[$link->ppmpItem->ppmp->organizational_unit_id] ?? null;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold text-dark">{{ $link->ppmpItem->ppmp->organizationalUnit?->name }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                <code>{{ $link->ppmpItem->ppmp->ppmp_no }}</code> &middot; <code>{{ $link->app->app_no }}</code>
                                @if ($unitBudget)
                                    &middot; Office Budget Left: <strong class="text-success">&#8369;{{ number_format($unitBudget['remaining_budget'], 2) }}</strong>
                                @endif
                            </div>
                        </td>
                        <td>
                            <div class="fw-semibold text-dark">{{ $link->ppmpItem->item_description }}</div>
                            <div class="text-muted" style="font-size: 0.72rem;">
                                Est. Unit Cost: &#8369;{{ number_format((float) $link->ppmpItem->estimated_unit_cost, 2) }} / {{ $link->ppmpItem->unit_of_measure }}
                            </div>
                        </td>
                        <td class="text-end fw-semibold">{{ $sum['approved_quantity'] }} {{ $link->ppmpItem->unit_of_measure }}</td>
                        <td class="text-end">
                            <span class="{{ $sum['has_inconsistency'] ? 'text-danger fw-bold' : '' }}">{{ $sum['committed_quantity'] }}</span>
                            @if ($sum['has_inconsistency'])
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle ms-1">Over-allocated</span>
                            @endif
                        </td>
                        <td class="text-end text-muted">
                            {{ $sum['ordered_quantity'] }} PO / {{ $sum['delivered_quantity'] }} Rcvd
                        </td>
                        <td class="text-end">
                            @if ($sum['remaining_quantity'] > 0)
                                <span class="badge bg-success-subtle text-success border border-success-subtle fw-semibold">
                                    {{ $sum['remaining_quantity'] }} {{ $link->ppmpItem->unit_of_measure }}
                                </span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">0 (Exhausted)</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('pr.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="d-grid gap-3">
            @forelse ($prs as $pr)
                @php
                    $prStatusBadge = match ($pr->status) {
                        'approved', 'po_issued', 'completed' => 'bg-success-subtle text-success border border-success-subtle',
                        'bac_processing', 'partially_delivered' => 'bg-primary-subtle text-primary border border-primary-subtle',
                        'cancelled', 'rejected' => 'bg-danger-subtle text-danger border border-danger-subtle',
                        default => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                    };
                    $hasActivePo = $pr->purchaseOrders->whereNotIn('status', ['cancelled'])->isNotEmpty();
                @endphp
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <code class="me-2">{{ $pr->pr_no }}</code>
                            <span class="fw-semibold text-dark">{{ $pr->organizationalUnit?->name }}</span>
                            <span class="badge ms-2 {{ $prStatusBadge }} text-capitalize">{{ str_replace('_', ' ', $pr->status) }}</span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="fw-bold text-success small">Est. &#8369;{{ number_format((float) $pr->total_estimated_cost, 2) }}</span>
                            @if (in_array($pr->status, ['submitted', 'under_review'], true) && $pr->requested_by_user_id !== auth()->id())
                                @canperm('pr.approve')
                                <form method="POST" action="{{ route('prs.approve', $pr) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success">Approve PR</button>
                                </form>
                                @endcanperm
                                @canperm('pr.reject')
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#rejectPr{{ $pr->id }}">
                                    Reject
                                </button>
                                @endcanperm
                            @endif
                            @if (! $hasActivePo && in_array($pr->status, ['draft', 'submitted', 'under_review', 'approved', 'bac_processing'], true))
                                @canperm('pr.edit', 'pr.process', 'pr.reject')
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#cancelPr{{ $pr->id }}">
                                    Cancel PR
                                </button>
                                @endcanperm
                            @endif
                        </div>
                    </div>
                    <div class="card-body small">
                        @if (in_array($pr->status, ['submitted', 'under_review'], true))
                            @canperm('pr.reject')
                            <div class="collapse mb-3" id="rejectPr{{ $pr->id }}">
                                <form method="POST" action="{{ route('prs.reject', $pr) }}" class="p-2 bg-danger-subtle bg-opacity-25 border border-danger-subtle rounded-3">
                                    @csrf
                                    <label class="form-label small fw-semibold text-danger mb-1">Reject {{ $pr->pr_no }} (Releases Reserved Quantity &amp; Budget)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="remarks" class="form-control" placeholder="Mandatory rejection remarks..." required>
                                        <button type="submit" class="btn btn-danger">Confirm Reject</button>
                                    </div>
                                </form>
                            </div>
                            @endcanperm
                        @endif

                        @if (! $hasActivePo && in_array($pr->status, ['draft', 'submitted', 'under_review', 'approved', 'bac_processing'], true))
                            @canperm('pr.edit', 'pr.process', 'pr.reject')
                            <div class="collapse mb-3" id="cancelPr{{ $pr->id }}">
                                <form method="POST" action="{{ route('prs.cancel', $pr) }}" class="p-2 bg-light border rounded-3">
                                    @csrf
                                    <label class="form-label small fw-semibold mb-1">Cancel {{ $pr->pr_no }} (Releases Reserved Quantity &amp; Budget)</label>
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="remarks" class="form-control" placeholder="Mandatory cancellation reason..." required>
                                        <button type="submit" class="btn btn-secondary">Confirm Cancel</button>
                                    </div>
                                </form>
                            </div>
                            @endcanperm
                        @endif

                        <div class="text-muted mb-2">
                            <strong>Purpose:</strong> {{ $pr->purpose }} &middot;
                            Linked to <code>{{ $pr->ppmp?->ppmp_no }}</code> &amp; <code>{{ $pr->app?->app_no }}</code>
                        </div>
                        <div class="table-responsive mb-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Item</th>
                                        <th>Qty Requested</th>
                                        <th class="text-end">Estimated Unit Cost</th>
                                        <th class="text-end">Estimated Procurement Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($pr->items as $item)
                                        <tr>
                                            <td class="fw-semibold text-dark">{{ $item->item_description }}</td>
                                            <td>{{ $item->quantity_requested }} {{ $item->unit_of_measure }}</td>
                                            <td class="text-end">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                                            <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->estimated_total_cost, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="bg-light rounded-3 p-2 border">
                            <div class="fw-semibold text-dark mb-1" style="font-size: 0.74rem;"><i class="bi bi-flag-fill text-success me-1"></i>Monitoring Timeline</div>
                            @foreach ($pr->statusLogs as $log)
                                <div class="d-flex justify-content-between text-muted" style="font-size: 0.74rem;">
                                    <span><strong class="text-dark text-uppercase">{{ str_replace('_', ' ', $log->stage) }}</strong> — {{ $log->remarks }}</span>
                                    <span class="text-nowrap ms-2">{{ $log->recorded_at?->format('M d, H:i') }}</span>
                                </div>
                            @endforeach
                        </div>

                        @if (in_array($pr->status, ['approved', 'bac_processing'], true))
                            @canperm('pr.process', 'bac.manage_docs')
                            <form method="POST" action="{{ route('prs.milestone', $pr) }}" class="row g-2 mt-2 align-items-end">
                                @csrf
                                <div class="col-md-4">
                                    <select name="stage" class="form-select form-select-sm" required>
                                        <option value="bac_review">BAC Review</option>
                                        <option value="philgeps_posted">PhilGEPS Posted</option>
                                        <option value="bid_evaluation">Bid Evaluation</option>
                                        <option value="noa_issued">Notice of Award (NOA)</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Milestone update remarks...">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-outline-primary w-100">Log Milestone</button>
                                </div>
                            </form>
                            @endcanperm
                        @endif
                    </div>
                </div>
            @empty
                <div class="card"><div class="card-body text-center py-5 text-muted">No Procurement Requests submitted yet.</div></div>
            @endforelse
            <div>{{ $prs->links() }}</div>
        </div>
    </div>

    @canperm('pr.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-cart-plus-fill text-success"></i>
                <span>Submit Procurement Request</span>
            </div>
            <div class="card-body">
                @if ($availableLinks->isNotEmpty())
                <form method="POST" action="{{ route('prs.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Approved PPMP / APP Line Item</label>
                        <select name="app_ppmp_link_id" id="prLinkSelect" class="form-select form-select-sm" required>
                            @foreach ($availableLinks as $link)
                                @php
                                    $sum = $linkSummaries[$link->id] ?? ['approved_quantity' => $link->consolidated_quantity, 'committed_quantity' => 0, 'remaining_quantity' => $link->consolidated_quantity];
                                @endphp
                                <option value="{{ $link->id }}"
                                        data-remaining="{{ $sum['remaining_quantity'] }}"
                                        data-approved="{{ $sum['approved_quantity'] }}"
                                        data-committed="{{ $sum['committed_quantity'] }}"
                                        data-uom="{{ $link->ppmpItem->unit_of_measure }}"
                                        @disabled($sum['remaining_quantity'] <= 0)>
                                    {{ $link->ppmpItem->item_description }} ({{ $link->ppmpItem->ppmp->organizationalUnit?->code }} · {{ $link->ppmpItem->ppmp->ppmp_no }} · Rem: {{ $sum['remaining_quantity'] }}/{{ $sum['approved_quantity'] }})
                                </option>
                            @endforeach
                        </select>
                        <div id="prAllocationHint" class="form-text small"></div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Quantity Requested</label>
                        <input type="number" name="quantity_requested" id="prQtyInput" min="1" value="{{ old('quantity_requested', 1) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Purpose / Justification</label>
                        <textarea name="purpose" rows="3" class="form-control form-control-sm" placeholder="Operational justification for procurement..." required>{{ old('purpose') }}</textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Submit Procurement Request</button>
                </form>
                @else
                    <p class="small text-muted mb-0">Approve a consolidated APP first so offices can submit Procurement Requests strictly linked to their own approved items.</p>
                @endif
            </div>
        </div>
    </div>
    @endcanperm
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('prLinkSelect');
    const qtyInput = document.getElementById('prQtyInput');
    const hint = document.getElementById('prAllocationHint');
    if (!sel || !hint) return;

    const updateHint = () => {
        const opt = sel.options[sel.selectedIndex];
        if (!opt) return;
        const rem = parseInt(opt.dataset.remaining || '0', 10);
        const app = parseInt(opt.dataset.approved || '0', 10);
        const com = parseInt(opt.dataset.committed || '0', 10);
        const uom = opt.dataset.uom || 'units';
        hint.textContent = `Approved: ${app} · Committed: ${com} · Remaining: ${rem} ${uom}`;
        if (qtyInput && rem > 0) {
            qtyInput.max = rem;
        }
    };

    sel.addEventListener('change', updateHint);
    updateHint();
});
</script>
@endpush
@endsection
