@extends('layouts.app')

@section('title', 'Issuance & Accountability')
@section('page-title', 'Issuance (RIS / ICS / PAR) & Dual Accountability')
@section('page-subtitle', 'Version 2 · Step 8 — Issue supplies/equipment, record electronic receipt acknowledgments, and preserve immutable transfer history')

@section('content')
<div class="row g-4 mb-4">
    <!-- Issued Documents & Electronic Acknowledgment -->
    <div class="col-lg-8">
        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold"><i class="bi bi-file-earmark-check-fill text-success me-2"></i>Issued Documents (RIS / ICS / PAR)</span>
                <span class="badge bg-success-subtle text-success border">Dual Accountability: Office + Employee</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Document</th>
                            <th>Items / Property</th>
                            <th>Accountable Office &amp; Employee</th>
                            <th>Acknowledgment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($issuances as $iss)
                            <tr>
                                <td>
                                    <span class="badge {{ $iss->document_type === 'PAR' ? 'bg-success' : ($iss->document_type === 'ICS' ? 'bg-warning text-dark' : 'bg-info text-dark') }} me-1">{{ $iss->document_type }}</span>
                                    <code>{{ $iss->issuance_no }}</code>
                                </td>
                                <td>
                                    @foreach ($iss->items as $it)
                                        <div class="fw-semibold text-dark">
                                            {{ $it->catalogItem?->name ?? 'Item' }}
                                            @if ($it->property)
                                                <code>{{ $it->property->property_no }}</code>
                                            @else
                                                <span class="text-muted">({{ $it->quantity_issued }} issued)</span>
                                            @endif
                                        </div>
                                    @endforeach
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $iss->accountableEmployee?->full_name }}</div>
                                    <div class="text-muted" style="font-size: 0.74rem;">{{ $iss->organizationalUnit?->name }}</div>
                                </td>
                                <td>
                                    @if ($iss->status === 'acknowledged')
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-patch-check-fill me-1"></i>Acknowledged
                                        </span>
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ $iss->acknowledgment?->acknowledged_at?->format('M d, Y H:i') }}</div>
                                    @else
                                        @canperm('issuance.acknowledge')
                                        <form method="POST" action="{{ route('issuances.acknowledge', $iss) }}">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="bi bi-check2-circle me-1"></i>Acknowledge Receipt
                                            </button>
                                        </form>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border">Pending Recipient Ack</span>
                                        @endcanperm
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center py-4 text-muted">No issuances recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Immutable Accountability History -->
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-clock-history text-primary me-2"></i>Immutable Property Accountability History (Never Overwritten)</div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead><tr><th>Property</th><th>Document</th><th>Office &amp; Employee</th><th>Assigned</th><th>Ended / Status</th></tr></thead>
                    <tbody>
                        @forelse ($assignments as $a)
                            <tr>
                                <td><code>{{ $a->property?->property_no }}</code></td>
                                <td><span class="badge bg-light text-dark border">{{ $a->document_type }}</span> <code>{{ $a->document_no }}</code></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $a->accountableEmployee?->full_name }}</div>
                                    <div class="text-muted" style="font-size: 0.73rem;">{{ $a->organizationalUnit?->name }}</div>
                                </td>
                                <td class="text-muted">{{ $a->assigned_at?->format('M d, Y') }}</td>
                                <td>
                                    @if ($a->ended_at)
                                        <span class="badge bg-secondary-subtle text-secondary border text-capitalize">{{ str_replace('_', ' ', $a->end_reason) }}</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">Current Holder</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center py-4 text-muted">No property assignments yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Right Action Panels -->
    <div class="col-lg-4 d-grid gap-3 align-content-start">
        @canperm('issuance.create')
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-box-arrow-up-right text-success me-2"></i>Issue Equipment (ICS / PAR)</div>
            <div class="card-body">
                @if ($inStockProperties->isNotEmpty())
                <form method="POST" action="{{ route('issuances.store') }}">
                    @csrf
                    <input type="hidden" name="issuance_mode" value="property">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">In-Stock Property Unit</label>
                        <select name="property_id" class="form-select form-select-sm" required>
                            @foreach ($inStockProperties as $p)
                                <option value="{{ $p->id }}">{{ $p->property_no }} — {{ $p->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Receiving Office</label>
                        <select name="organizational_unit_id" class="form-select form-select-sm" required>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Accountable Employee</label>
                        <select name="accountable_employee_id" class="form-select form-select-sm" required>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->organizationalUnit?->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Generate ICS / PAR &amp; Issue</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No in-stock equipment units available. Accept a delivery IAR first.</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-boxes text-info me-2"></i>Issue Consumable Supply (RIS)</div>
            <div class="card-body">
                @if ($consumableStocks->isNotEmpty())
                <form method="POST" action="{{ route('issuances.store') }}">
                    @csrf
                    <input type="hidden" name="issuance_mode" value="consumable">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Consumable Stock Item</label>
                        <select name="catalog_item_id" class="form-select form-select-sm" required>
                            @foreach ($consumableStocks as $st)
                                <option value="{{ $st->catalog_item_id }}">{{ $st->catalogItem?->name }} (Avail: {{ $st->quantity_on_hand }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label small fw-semibold">Qty</label>
                            <input type="number" name="quantity_issued" min="1" value="5" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label small fw-semibold">Receiving Office</label>
                            <select name="organizational_unit_id" class="form-select form-select-sm" required>
                                @foreach ($units as $u)
                                    <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Recipient Employee</label>
                        <select name="accountable_employee_id" class="form-select form-select-sm" required>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-primary w-100 py-2">Issue RIS &amp; Deduct Stock</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No consumable stock on hand.</p>
                @endif
            </div>
        </div>
        @endcanperm

        @canperm('property.return')
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-arrow-left-right text-warning me-2"></i>Transfer Equipment (PTR)</div>
            <div class="card-body">
                @if ($issuedProperties->isNotEmpty())
                <form method="POST" id="transferPropertyForm" action="{{ route('properties.transfer', $issuedProperties->first()) }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Currently Issued Property</label>
                        <select id="transferPropertySelect" class="form-select form-select-sm" onchange="document.getElementById('transferPropertyForm').action=this.value">
                            @foreach ($issuedProperties as $ip)
                                <option value="{{ route('properties.transfer', $ip) }}">{{ $ip->property_no }} — {{ $ip->currentEmployee?->full_name ?? 'Assigned' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">New Accountable Office</label>
                        <select name="new_unit_id" class="form-select form-select-sm" required>
                            @foreach ($units as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">New Accountable Employee</label>
                        <select name="new_employee_id" class="form-select form-select-sm" required>
                            @foreach ($employees as $emp)
                                <option value="{{ $emp->id }}">{{ $emp->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Transfer Remarks</label>
                        <input type="text" name="remarks" class="form-control form-control-sm" placeholder="Reassignment reason...">
                    </div>
                    <button type="submit" class="btn btn-sm btn-warning w-100 fw-semibold py-2">Record PTR Transfer</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No issued properties available for transfer.</p>
                @endif
            </div>
        </div>
        @endcanperm

        @canperm('issuance_request.create')
        <div class="card">
            <div class="card-header fw-semibold"><i class="bi bi-send-plus text-success me-2"></i>Request Supplies / Equipment</div>
            <div class="card-body">
                <form method="POST" action="{{ route('issuances.requests.store') }}">
                    @csrf
                    <input type="hidden" name="organizational_unit_id" value="{{ auth()->user()->employee?->organizational_unit_id ?? $units->first()?->id }}">
                    <input type="hidden" name="target_employee_id" value="{{ auth()->user()->employee_id ?? $employees->first()?->id }}">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Catalog Item</label>
                        <select name="catalog_item_id" class="form-select form-select-sm" required>
                            @foreach ($catalogItems as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Quantity</label>
                        <input type="number" name="quantity_requested" min="1" value="1" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Purpose</label>
                        <input type="text" name="purpose" class="form-control form-control-sm" placeholder="Office daily operations" required>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">Submit Request</button>
                </form>
            </div>
        </div>
        @endcanperm
    </div>
</div>
@endsection
