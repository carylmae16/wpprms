@extends('layouts.app')

@section('title', 'APP Consolidation')
@section('page-title', 'Annual Procurement Plan (APP) Consolidation')
@section('page-subtitle', 'Version 1 · Step 3 — Merge approved office PPMPs with database-enforced duplicate prevention')

@section('content')
<div class="row g-4">
    <div class="col-lg-8 d-grid gap-4">
        @forelse ($apps as $app)
            <div class="card">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <code class="me-2">{{ $app->app_no }}</code>
                        <span class="fw-semibold text-dark">FY {{ $app->fiscal_year }} ({{ ucfirst($app->app_type) }})</span>
                        <span class="badge ms-2 {{ $app->status === 'approved' ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning-emphasis border border-warning-subtle' }} text-capitalize">
                            {{ str_replace('_', ' ', $app->status) }}
                        </span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-bold text-success small">&#8369;{{ number_format((float) $app->total_estimated_budget, 2) }}</span>
                        <a href="{{ route('apps.print', $app) }}" target="_blank" class="btn btn-sm btn-outline-dark">
                            <i class="bi bi-printer me-1"></i>Print APP
                        </a>
                        @if ($app->status !== 'approved')
                            @canperm('app.approve')
                            <form method="POST" action="{{ route('apps.approve', $app) }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">Approve APP</button>
                            </form>
                            @endcanperm
                        @endif
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 small">
                        <thead>
                            <tr>
                                <th>Standardized Item</th>
                                <th>Merged Qty</th>
                                <th>Q1 / Q2 / Q3 / Q4</th>
                                <th class="text-end">Unit Cost</th>
                                <th class="text-end">Total Budget</th>
                                <th>Mode</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($app->items as $item)
                                @php $q = $item->quarterlyTotals(); @endphp
                                <tr>
                                    <td class="fw-semibold text-dark">{{ $item->item_description }}</td>
                                    <td><strong>{{ $item->total_quantity }}</strong> {{ $item->unit_of_measure }}</td>
                                    <td>
                                        <span class="badge bg-light text-dark border fw-normal">
                                            {{ $q['q1'] }} / {{ $q['q2'] }} / {{ $q['q3'] }} / {{ $q['q4'] }}
                                        </span>
                                    </td>
                                    <td class="text-end">&#8369;{{ number_format((float) $item->estimated_unit_cost, 2) }}</td>
                                    <td class="text-end fw-semibold">&#8369;{{ number_format((float) $item->total_estimated_budget, 2) }}</td>
                                    <td class="text-muted">{{ $item->procurement_mode ?? 'Standard' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer small text-muted d-flex justify-content-between">
                    <span>Consolidated by {{ $app->consolidatedBy?->name }}</span>
                    <span>{{ $app->links->count() }} unique PPMP line items linked (zero duplicates)</span>
                </div>
            </div>
        @empty
            <div class="card">
                <div class="card-body text-center py-5 text-muted">
                    <i class="bi bi-layers fs-2 d-block mb-2 opacity-50"></i>
                    No consolidated APPs yet.
                </div>
            </div>
        @endforelse
    </div>

    <div class="col-lg-4 d-grid gap-3 align-content-start">
        <div class="card">
            <div class="card-header fw-semibold d-flex justify-content-between align-items-center">
                <span><i class="bi bi-check2-all text-success me-1"></i>Approved PPMP Items Ready</span>
                <span class="badge bg-success-subtle text-success border">{{ $eligibleItems->count() }}</span>
            </div>
            <div class="card-body small">
                @if ($eligibleItems->isNotEmpty())
                    <ul class="list-group list-group-flush mb-3">
                        @foreach ($eligibleItems as $ei)
                            <li class="list-group-item px-0 py-2 d-flex justify-content-between">
                                <div>
                                    <div class="fw-semibold text-dark">{{ $ei->item_description }}</div>
                                    <div class="text-muted" style="font-size: 0.72rem;">{{ $ei->ppmp->ppmp_no }} · {{ $ei->ppmp->organizationalUnit?->name }}</div>
                                </div>
                                <span class="fw-semibold">{{ $ei->quantity }} {{ $ei->unit_of_measure }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-muted mb-3">All approved PPMP items have already been consolidated. Approve new PPMPs first to consolidate more.</p>
                @endif

                @canperm('app.create')
                <form method="POST" action="{{ route('apps.consolidate') }}">
                    @csrf
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Fiscal Year</label>
                            <input type="number" name="fiscal_year" value="{{ $fiscalYear }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">APP Type</label>
                            <select name="app_type" class="form-select form-select-sm">
                                <option value="final">Final</option>
                                <option value="indicative">Indicative</option>
                                <option value="supplemental">Supplemental</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success w-100 py-2" @disabled($eligibleItems->isEmpty())>
                        <i class="bi bi-layers-fill me-1"></i>Consolidate Into APP
                    </button>
                </form>
                @endcanperm
            </div>
        </div>
    </div>
</div>
@endsection
