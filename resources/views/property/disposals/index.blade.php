@extends('layouts.app')

@section('title', 'Disposal Management')
@section('page-title', 'Authorized Disposal Management (IIRUP / IIRUSP / WMR)')
@section('page-subtitle', 'Version 2 · Step 9 — Report unserviceable items, inspect, require Approving Authority authorization, and execute final disposal')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('disposal.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="d-grid gap-3">
            @forelse ($disposals as $disp)
                <div class="card">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <span class="badge bg-dark me-1">{{ $disp->form_type }}</span>
                            <code class="me-2">{{ $disp->disposal_no }}</code>
                            <span class="fw-semibold text-dark">{{ $disp->organizationalUnit?->name }}</span>
                        </div>
                        <span class="badge {{ $disp->status === 'disposed' ? 'bg-secondary-subtle text-secondary border' : ($disp->status === 'authorized' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border') }} text-capitalize">
                            {{ str_replace('_', ' ', $disp->status) }}
                        </span>
                    </div>
                    <div class="card-body small">
                        @foreach ($disp->items as $it)
                            <div class="mb-2">
                                <code>{{ $it->property?->property_no ?? 'N/A' }}</code>
                                <strong class="text-dark ms-1">{{ $it->property?->description ?? 'Unserviceable Property' }}</strong>
                                — <span class="text-muted">{{ $it->condition_summary }}</span>
                            </div>
                        @endforeach

                        @if ($disp->inspection_findings)
                            <div class="p-2 rounded-3 bg-light border mb-2">
                                <strong>Custodian Inspection:</strong> {{ $disp->inspection_findings }}
                                <span class="badge bg-light text-dark border ms-1 text-capitalize">{{ str_replace('_', ' ', $disp->recommended_method ?? '') }}</span>
                            </div>
                        @endif

                        @if ($disp->authorized_at)
                            <div class="text-success fw-semibold mb-2">
                                <i class="bi bi-shield-fill-check me-1"></i>Authorized by {{ $disp->authorizedBy?->name }} on {{ $disp->authorized_at->format('M d, Y H:i') }}
                            </div>
                        @endif

                        <!-- Role-Gated Workflow Forms -->
                        @if ($disp->status === 'surrendered')
                            @canperm('disposal.process')
                            <form method="POST" action="{{ route('disposals.inspect', $disp) }}" class="row g-2 mt-2">
                                @csrf
                                <div class="col-md-5">
                                    <input type="text" name="inspection_findings" class="form-control form-control-sm" placeholder="Inspection findings (beyond economical repair...)" required>
                                </div>
                                <div class="col-md-4">
                                    <select name="recommended_method" class="form-select form-select-sm" required>
                                        <option value="public_auction">Public Auction</option>
                                        <option value="destruction_condemnation">Destruction / Condemnation</option>
                                        <option value="donation">Donation</option>
                                        <option value="transfer_without_cost">Transfer Without Cost</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">Record Inspection</button>
                                </div>
                            </form>
                            @endcanperm
                        @endif

                        @if ($disp->status === 'pending_authorization')
                            @canperm('disposal.approve')
                            <form method="POST" action="{{ route('disposals.authorize', $disp) }}" class="row g-2 mt-2">
                                @csrf
                                <div class="col-md-4">
                                    <select name="decision" class="form-select form-select-sm" required>
                                        <option value="authorized">Authorize Disposal</option>
                                        <option value="rejected">Reject Request</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="authorization_remarks" class="form-control form-control-sm" placeholder="Disposal Committee / Authority remarks...">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-success w-100">Submit Authorization</button>
                                </div>
                            </form>
                            @endcanperm
                        @endif

                        @if ($disp->status === 'authorized')
                            @canperm('disposal.process')
                            <form method="POST" action="{{ route('disposals.execute', $disp) }}" class="row g-2 mt-2">
                                @csrf
                                <div class="col-md-4">
                                    <select name="disposal_method" class="form-select form-select-sm" required>
                                        <option value="public_auction">Public Auction</option>
                                        <option value="destruction_condemnation">Destruction / Condemnation</option>
                                        <option value="donation">Donation</option>
                                        <option value="sale">Sale</option>
                                    </select>
                                </div>
                                <div class="col-md-5">
                                    <input type="text" name="disposal_details" class="form-control form-control-sm" placeholder="Final execution details / COA witness note...">
                                </div>
                                <div class="col-md-3">
                                    <button type="submit" class="btn btn-sm btn-danger w-100">Mark Disposed</button>
                                </div>
                            </form>
                            @endcanperm
                        @endif
                    </div>
                </div>
            @empty
                <div class="card"><div class="card-body text-center py-5 text-muted">No disposal requests recorded yet.</div></div>
            @endforelse
        </div>
    </div>

    @canperm('disposal.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header fw-semibold d-flex align-items-center gap-2">
                <i class="bi bi-exclamation-octagon-fill text-warning"></i>
                <span>Report &amp; Surrender Unserviceable</span>
            </div>
            <div class="card-body">
                @if ($activeProperties->isNotEmpty())
                <form method="POST" action="{{ route('disposals.store') }}">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Property to Surrender</label>
                        <select name="property_id" class="form-select form-select-sm" required>
                            @foreach ($activeProperties as $prop)
                                <option value="{{ $prop->id }}">{{ $prop->property_no }} — {{ $prop->description }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Condition Summary</label>
                        <input type="text" name="condition_summary" class="form-control form-control-sm" placeholder="e.g., Motherboard failed; beyond repair" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Additional Notes</label>
                        <textarea name="inspection_notes" rows="2" class="form-control form-control-sm"></textarea>
                    </div>
                    <button type="submit" class="btn btn-sm btn-warning w-100 fw-semibold py-2">Submit Surrender for Inspection</button>
                </form>
                @else
                    <p class="small text-muted mb-0">No active properties available for surrender.</p>
                @endif
            </div>
        </div>
    </div>
    @endcanperm
</div>
@endsection
