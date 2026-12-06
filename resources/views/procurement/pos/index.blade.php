@extends('layouts.app')

@section('title', 'Purchase Orders')
@section('page-title', 'Purchase Orders (V1 → V2 Handoff)')
@section('page-subtitle', 'Version 1 · Step 6 — Award Purchase Orders to suppliers for Version 2 delivery and IAR acceptance')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('po.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Purchase Orders &amp; Awarded Price Variance</span>
                <span class="small text-muted">{{ $purchaseOrders->total() }} {{ Str::plural('PO', $purchaseOrders->total()) }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>PO &amp; Award Ref.</th>
                            <th>Source PR &amp; Supplier</th>
                            <th class="text-end">Estimated Procurement Amount</th>
                            <th class="text-end">Actual Purchase Order Amount</th>
                            <th class="text-end">Price Variance</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($purchaseOrders as $po)
                            @php
                                $varType = $po->varianceType();
                                $varAmount = (float) $po->price_variance;
                                $statusBadge = match ($po->status) {
                                    'fully_delivered', 'completed' => 'bg-success-subtle text-success border border-success-subtle',
                                    'pending_exception_approval' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
                                    default => 'bg-primary-subtle text-primary border border-primary-subtle',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <code>{{ $po->po_no }}</code>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $po->po_date?->format('M d, Y') }}</div>
                                    @if ($po->award_reference_no)
                                        <div class="text-muted" style="font-size: 0.72rem;">Ref: <strong>{{ $po->award_reference_no }}</strong></div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $po->procurementRequest?->pr_no }} &middot; {{ $po->supplier_name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $po->procurementRequest?->organizationalUnit?->name }}</div>
                                    <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" style="font-size: 0.74rem;" data-bs-toggle="collapse" data-bs-target="#poItems{{ $po->id }}">
                                        <i class="bi bi-list-ul me-1"></i>View Line-Item Prices ({{ $po->items->count() }})
                                    </button>
                                </td>
                                <td class="text-end text-muted">&#8369;{{ number_format((float) $po->estimated_total_amount, 2) }}</td>
                                <td class="text-end fw-bold text-dark">&#8369;{{ number_format((float) $po->total_amount, 2) }}</td>
                                <td class="text-end">
                                    @if ($varType === 'favorable')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            Favorable &#8369;{{ number_format($varAmount, 2) }}
                                        </span>
                                    @elseif ($varType === 'unfavorable')
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                            Unfavorable &#8369;{{ number_format(abs($varAmount), 2) }}
                                        </span>
                                    @else
                                        <span class="badge bg-light text-secondary border">&#8369;0.00</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge {{ $statusBadge }} text-capitalize">
                                        {{ str_replace('_', ' ', $po->status) }}
                                    </span>
                                    @if ($po->exceptionApprovedBy)
                                        <div class="text-muted" style="font-size: 0.70rem;">Exception by {{ $po->exceptionApprovedBy->name }}</div>
                                    @endif
                                </td>
                            </tr>
                            <tr class="collapse" id="poItems{{ $po->id }}">
                                <td colspan="6" class="bg-light p-3">
                                    <div class="table-responsive">
                                        <table class="table table-sm table-bordered bg-white align-middle mb-2 small">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th class="text-end">Qty Ordered</th>
                                                    <th class="text-end">Estimated Unit Cost</th>
                                                    <th class="text-end">Actual Awarded Unit Price</th>
                                                    <th class="text-end">Estimated Line Total</th>
                                                    <th class="text-end">Actual Line Total</th>
                                                    <th class="text-end">Price Variance</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach ($po->items as $item)
                                                    <tr>
                                                        <td class="fw-semibold">{{ $item->item_description }}</td>
                                                        <td class="text-end">{{ $item->quantity_ordered }} {{ $item->unit_of_measure }}</td>
                                                        <td class="text-end text-muted">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                                                        <td class="text-end fw-semibold text-success">&#8369;{{ number_format((float) $item->unit_cost, 2) }}</td>
                                                        <td class="text-end text-muted">&#8369;{{ number_format((float) $item->estimated_total_cost, 2) }}</td>
                                                        <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->total_cost, 2) }}</td>
                                                        <td class="text-end">
                                                            @if ((float) $item->price_variance > 0)
                                                                <span class="text-success fw-semibold">+&#8369;{{ number_format((float) $item->price_variance, 2) }}</span>
                                                            @elseif ((float) $item->price_variance < 0)
                                                                <span class="text-danger fw-semibold">-&#8369;{{ number_format(abs((float) $item->price_variance), 2) }}</span>
                                                            @else
                                                                <span class="text-muted">&#8369;0.00</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>

                                    @if ($po->exceeds_estimate_justification)
                                        <div class="alert alert-warning py-2 px-3 small mb-2">
                                            <strong>Above-Estimate Justification:</strong> {{ $po->exceeds_estimate_justification }}
                                        </div>
                                    @endif

                                    @if ($po->status === 'pending_exception_approval')
                                        @canperm('po.approve')
                                        @if ($po->created_by_user_id !== auth()->id())
                                        <form method="POST" action="{{ route('pos.approve-exception', $po) }}" class="row g-2 align-items-end">
                                            @csrf
                                            <div class="col-md-4">
                                                <label class="form-label small fw-semibold mb-1">Approving Authority Decision</label>
                                                <select name="decision" class="form-select form-select-sm" required>
                                                    <option value="approved">Authorize Exception &amp; Issue PO</option>
                                                    <option value="rejected">Reject Exception &amp; Cancel PO</option>
                                                </select>
                                            </div>
                                            <div class="col-md-5">
                                                <label class="form-label small fw-semibold mb-1">Approval / Rejection Remarks</label>
                                                <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Authority remarks (mandatory if rejecting)...">
                                            </div>
                                            <div class="col-md-3">
                                                <button type="submit" class="btn btn-sm btn-warning w-100 fw-semibold">Record Decision</button>
                                            </div>
                                        </form>
                                        @endif
                                        @endcanperm
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted">No Purchase Orders issued yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">{{ $purchaseOrders->links() }}</div>
        </div>
    </div>

    @canperm('po.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-receipt-cutoff text-success"></i>
                <span>Issue New Purchase Order</span>
            </div>
            <div class="card-body">
                @if ($readyPrs->isNotEmpty())
                <form method="POST" action="{{ route('pos.store') }}" id="poCreateForm">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Approved / BAC-Processed PR</label>
                        <select name="procurement_request_id" id="poPrSelect" class="form-select form-select-sm" required>
                            @foreach ($readyPrs as $pr)
                                <option value="{{ $pr->id }}">
                                    {{ $pr->pr_no }} — {{ $pr->organizationalUnit?->name }} (Est. &#8369;{{ number_format((float) $pr->total_estimated_cost, 2) }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Award / BAC Resolution Reference No. <span class="text-danger">*</span></label>
                        <input type="text" name="award_reference_no" value="{{ old('award_reference_no') }}" class="form-control form-control-sm" placeholder="e.g., NOA-2026-004 / BAC-RES-2026-12" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Awarded Supplier Name <span class="text-danger">*</span></label>
                        <input type="text" name="supplier_name" value="{{ old('supplier_name') }}" class="form-control form-control-sm" placeholder="Enter winning supplier manually..." required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Supplier TIN</label>
                            <input type="text" name="supplier_tin" value="{{ old('supplier_tin') }}" class="form-control form-control-sm" placeholder="000-123-456-000">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">PO Date <span class="text-danger">*</span></label>
                            <input type="date" name="po_date" value="{{ old('po_date', now()->toDateString()) }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Delivery Terms</label>
                        <input type="text" name="delivery_terms" value="{{ old('delivery_terms', '15 Calendar Days upon receipt') }}" class="form-control form-control-sm">
                    </div>

                    <div class="border rounded-3 p-2 bg-light mb-3">
                        <div class="small fw-semibold text-dark mb-2">
                            <i class="bi bi-tags-fill text-success me-1"></i>Actual Awarded Unit Prices
                        </div>
                        <div id="poLineItemsContainer" class="d-grid gap-2"></div>
                    </div>

                    <div class="border rounded-3 p-2 mb-3 small bg-white">
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Estimated Procurement Amount</span>
                            <span id="poEstTotalDisplay" class="fw-semibold">&#8369;0.00</span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Actual Purchase Order Amount</span>
                            <span id="poActualTotalDisplay" class="fw-bold text-dark">&#8369;0.00</span>
                        </div>
                        <div class="d-flex justify-content-between border-top pt-1 mt-1">
                            <span class="text-muted">Price Variance</span>
                            <span id="poVarianceDisplay" class="fw-bold">&#8369;0.00</span>
                        </div>
                    </div>

                    <div class="mb-3 d-none" id="poExceedsJustificationBox">
                        <label class="form-label small fw-semibold text-danger">
                            Justification for Exceeding Estimate <span class="text-danger">*</span>
                        </label>
                        <textarea name="exceeds_estimate_justification" id="poExceedsJustificationInput" rows="2" class="form-control form-control-sm border-danger" placeholder="Actual awarded total exceeds PR estimate. Enter authorized justification for Approving Authority exception review...">{{ old('exceeds_estimate_justification') }}</textarea>
                        <div class="form-text text-danger" style="font-size: 0.72rem;">PO will be held as Pending Exception Approval until authorized by an Approving Authority.</div>
                    </div>

                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Record Awarded Prices &amp; Create PO</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No approved Procurement Requests with remaining orderable quantities awaiting PO award right now.</p>
                @endif
            </div>
        </div>
    </div>
    @endcanperm
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const prItemsMap = @json($prItemsPayload);
    const prSelect = document.getElementById('poPrSelect');
    const container = document.getElementById('poLineItemsContainer');
    const estDisplay = document.getElementById('poEstTotalDisplay');
    const actDisplay = document.getElementById('poActualTotalDisplay');
    const varDisplay = document.getElementById('poVarianceDisplay');
    const justBox = document.getElementById('poExceedsJustificationBox');
    const justInput = document.getElementById('poExceedsJustificationInput');

    if (!prSelect || !container) return;

    const formatPeso = (num) => '\u20B1' + Number(num || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const recalculate = () => {
        let estTotal = 0;
        let actTotal = 0;

        container.querySelectorAll('.po-line-row').forEach((row) => {
            const estUnit = parseFloat(row.dataset.estUnit || '0');
            const qty = parseInt(row.querySelector('.po-qty-input')?.value || '0', 10);
            const actUnit = parseFloat(row.querySelector('.po-price-input')?.value || '0');
            if (qty > 0) {
                estTotal += qty * estUnit;
                actTotal += qty * (isNaN(actUnit) ? 0 : actUnit);
            }
        });

        const variance = estTotal - actTotal;
        estDisplay.textContent = formatPeso(estTotal);
        actDisplay.textContent = formatPeso(actTotal);

        if (variance > 0.004) {
            varDisplay.textContent = 'Favorable +' + formatPeso(variance);
            varDisplay.className = 'fw-bold text-success';
        } else if (variance < -0.004) {
            varDisplay.textContent = 'Unfavorable -' + formatPeso(Math.abs(variance));
            varDisplay.className = 'fw-bold text-danger';
        } else {
            varDisplay.textContent = formatPeso(0);
            varDisplay.className = 'fw-bold text-secondary';
        }

        const exceeds = actTotal > estTotal + 0.004;
        if (justBox && justInput) {
            justBox.classList.toggle('d-none', !exceeds);
            justInput.required = exceeds;
        }
    };

    const renderLines = () => {
        const items = prItemsMap[prSelect.value] || [];
        container.innerHTML = '';

        items.forEach((item) => {
            const div = document.createElement('div');
            div.className = 'p-2 bg-white border rounded-2 po-line-row';
            div.dataset.estUnit = item.estimated_unit_cost;
            div.innerHTML = `
                <div class="fw-semibold small text-dark">${item.description}</div>
                <div class="text-muted mb-1" style="font-size: 0.72rem;">
                    Estimated Unit Cost: <strong>${formatPeso(item.estimated_unit_cost)}</strong> / ${item.uom}
                    &middot; Remaining to Order: <strong>${item.remaining_qty}</strong>
                </div>
                <div class="row g-1">
                    <div class="col-5">
                        <label class="form-label mb-0" style="font-size: 0.70rem;">Qty to Order</label>
                        <input type="number" name="quantities[${item.id}]" min="1" max="${item.remaining_qty}" value="${item.remaining_qty}" class="form-control form-control-sm po-qty-input" required>
                    </div>
                    <div class="col-7">
                        <label class="form-label mb-0" style="font-size: 0.70rem;">Actual Awarded Unit Price (PHP)</label>
                        <input type="number" step="0.01" min="0.01" name="awarded_unit_prices[${item.id}]" value="" placeholder="${Number(item.estimated_unit_cost).toFixed(2)}" class="form-control form-control-sm po-price-input" required>
                    </div>
                </div>
            `;
            container.appendChild(div);
        });

        container.querySelectorAll('.po-qty-input, .po-price-input').forEach((el) => {
            el.addEventListener('input', recalculate);
        });
        recalculate();
    };

    prSelect.addEventListener('change', renderLines);
    renderLines();
});
</script>
@endpush
@endsection
