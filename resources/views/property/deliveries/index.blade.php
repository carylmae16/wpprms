@extends('layouts.app')

@section('title', 'Deliveries, IAR & Inventory')
@section('page-title', 'Deliveries, IAR Inspection & Property Registry')
@section('page-subtitle', 'Version 2 · Step 6 & 7 — Record supplier deliveries, enforce accept-only IAR gate, and maintain stock & property tags')

@section('content')
<div class="row g-4 mb-4">
    <!-- Deliveries & IARs -->
    <div class="{{ auth()->user()->hasPermission('delivery.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-clipboard-check-fill text-success me-2"></i>PO Deliveries &amp; Inspection Acceptance Reports (IAR)</span>
                <span class="badge bg-success-subtle text-success border">Accept-Only Inventory Gate</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Delivery / IAR No.</th>
                            <th>Source PO</th>
                            <th>Items Delivered</th>
                            <th>Status</th>
                            <th class="text-end">Inspection Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deliveries as $del)
                            <tr>
                                <td>
                                    <code>{{ $del->delivery_no }}</code><br>
                                    <span class="text-muted" style="font-size: 0.74rem;">IAR: <strong>{{ $del->iar?->iar_no ?? 'N/A' }}</strong></span>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $del->purchaseOrder?->po_no }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">DR: {{ $del->delivery_receipt_no }}</div>
                                </td>
                                <td>
                                    @foreach ($del->items as $di)
                                        <div>{{ $di->purchaseOrderItem?->item_description }} <strong>({{ $di->quantity_delivered }})</strong></div>
                                    @endforeach
                                </td>
                                <td>
                                    <span class="badge {{ $del->status === 'accepted' ? 'bg-success-subtle text-success border border-success-subtle' : ($del->status === 'rejected' ? 'bg-danger-subtle text-danger border' : 'bg-warning-subtle text-warning-emphasis border') }} text-capitalize">
                                        {{ str_replace('_', ' ', $del->status) }}
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($del->iar && $del->iar->status === 'draft')
                                        @canperm('iar.process', 'iar.approve')
                                        <form method="POST" action="{{ route('iars.accept', $del->iar) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="accepted">
                                            <button type="submit" class="btn btn-sm btn-success">Accept IAR</button>
                                        </form>
                                        <form method="POST" action="{{ route('iars.accept', $del->iar) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="decision" value="rejected">
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                        </form>
                                        @endcanperm
                                    @else
                                        <span class="text-muted">Finalized</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No deliveries recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @canperm('delivery.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-truck text-success me-2"></i>Record Supplier Delivery</div>
            <div class="card-body">
                @if ($openPos->isNotEmpty())
                <form method="POST" action="{{ route('deliveries.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Purchase Order</label>
                        <select name="purchase_order_id" class="form-select form-select-sm" required>
                            @foreach ($openPos as $po)
                                <option value="{{ $po->id }}">{{ $po->po_no }} — {{ $po->supplier_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Delivery Receipt No.</label>
                        <input type="text" name="delivery_receipt_no" class="form-control form-control-sm" placeholder="DR-2026-0091" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Invoice No.</label>
                            <input type="text" name="invoice_no" class="form-control form-control-sm" placeholder="INV-0041">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Delivery Date</label>
                            <input type="date" name="delivery_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Record Delivery &amp; Draft IAR</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No open Purchase Orders awaiting delivery right now.</p>
                @endif
            </div>
        </div>
    </div>
    @endcanperm
</div>

<!-- Stock Balance + Property Registry -->
<div class="row g-4">
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-boxes text-primary me-2"></i>Consumable Stock Cards (RIS)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Item</th><th class="text-end">On Hand</th><th>Location</th></tr></thead>
                    <tbody>
                        @forelse ($stocks as $st)
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $st->catalogItem?->name }}</div>
                                    <code>{{ $st->catalogItem?->item_code }}</code>
                                </td>
                                <td class="text-end fw-bold text-success">{{ $st->quantity_on_hand }} {{ $st->catalogItem?->unit_of_measure }}</td>
                                <td class="text-muted">{{ $st->storage_location }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center py-4 text-muted">No consumable stocks yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header fw-semibold"><i class="bi bi-pc-display text-warning me-2"></i>Property Registry (ICS &amp; PAR Tracked Units)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Property / Serial No.</th><th>Item</th><th>Form</th><th>Custodian</th><th>Status</th></tr></thead>
                    <tbody>
                        @forelse ($properties as $prop)
                            <tr>
                                <td>
                                    <code>{{ $prop->property_no }}</code>
                                    <div class="text-muted" style="font-size: 0.72rem;">SN: {{ $prop->serial_no ?? '—' }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $prop->description }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">Actual Acq. Cost: <strong class="text-success">&#8369;{{ number_format((float) $prop->acquisition_cost, 2) }}</strong></div>
                                </td>
                                <td>
                                    <span class="badge {{ $prop->item_classification === 'ppe' ? 'bg-success-subtle text-success border' : 'bg-warning-subtle text-warning-emphasis border' }}">
                                        {{ $prop->item_classification === 'ppe' ? 'PAR' : 'ICS' }}
                                    </span>
                                </td>
                                <td class="text-muted">
                                    {{ $prop->currentEmployee?->full_name ?? 'Supply Room' }}
                                    @if ($prop->currentUnit)
                                        <div style="font-size: 0.72rem;">{{ $prop->currentUnit->name }}</div>
                                    @endif
                                </td>
                                <td><span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $prop->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No registered properties yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
