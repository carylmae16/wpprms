@extends('layouts.app')

@section('title', 'Item Catalog')
@section('page-title', 'Standardized Item Catalog')
@section('page-subtitle', 'Shared item master with documented estimated unit costs, market research references, and price history')

@section('content')
<div class="row g-4">
    <div class="{{ auth()->user()->hasPermission('catalog.create') ? 'col-lg-8' : 'col-12' }}">
        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <form method="GET" action="{{ route('catalog.index') }}" class="d-flex flex-wrap align-items-center gap-2">
                    <div class="input-group input-group-sm" style="width: 210px;">
                        <span class="input-group-text bg-white text-muted"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" value="{{ request('search') }}" class="form-control border-start-0" placeholder="Code, name, RIS/ICS/PAR...">
                    </div>
                    <select name="item_type" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
                        <option value="">All Classifications</option>
                        <option value="consumable" @selected(request('item_type') === 'consumable')>Consumable (RIS)</option>
                        <option value="semi_expendable" @selected(request('item_type') === 'semi_expendable')>Semi-Expendable (ICS)</option>
                        <option value="ppe" @selected(request('item_type') === 'ppe')>PPE Equipment (PAR)</option>
                    </select>
                    <select name="pricing_status" class="form-select form-select-sm" style="width: 185px;" onchange="this.form.submit()">
                        <option value="">All Pricing Statuses</option>
                        <option value="verified" @selected(request('pricing_status') === 'verified')>Verified Reference</option>
                        <option value="missing_reference" @selected(request('pricing_status') === 'missing_reference')>Needs Verification</option>
                        <option value="outdated" @selected(request('pricing_status') === 'outdated')>Outdated (&gt; {{ $priceValidityDays }}d)</option>
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-secondary px-3">Filter</button>
                    @if (request()->filled('search') || request()->filled('item_type') || request()->filled('pricing_status'))
                        <a href="{{ route('catalog.index') }}" class="btn btn-sm btn-link text-muted text-decoration-none">Reset</a>
                    @endif
                </form>
                <span class="small text-muted">{{ $items->total() }} items</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead>
                        <tr>
                            <th>Code</th>
                            <th>Item Name &amp; Specs</th>
                            <th>COA Form</th>
                            <th class="text-end">Estimated Unit Cost</th>
                            <th>Pricing Reference &amp; Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($items as $item)
                            @php
                                $formType = $item->recommendedDocumentType();
                                $formBadge = match ($formType) {
                                    'RIS' => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                    'ICS' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                    default => 'bg-success-subtle text-success border border-success-subtle',
                                };
                                $pricingStatus = $item->pricingVerificationStatus();
                                $pricingBadge = match ($pricingStatus) {
                                    'verified' => ['bg-success-subtle text-success border border-success-subtle', 'Verified'],
                                    'outdated' => ['bg-danger-subtle text-danger border border-danger-subtle', 'Outdated'],
                                    default => ['bg-warning-subtle text-warning-emphasis border border-warning-subtle', 'Needs Verification'],
                                };
                            @endphp
                            <tr>
                                <td><code>{{ $item->item_code }}</code></td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $item->name }} <span class="text-muted fw-normal">({{ $item->unit_of_measure }})</span></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">{{ $item->category?->name }} &middot; {{ Str::limit($item->specifications, 55) }}</div>
                                </td>
                                <td>
                                    <span class="badge {{ $formBadge }}">{{ $formType }}</span>
                                    <div class="text-muted text-capitalize mt-1" style="font-size: 0.7rem;">{{ str_replace('_', ' ', $item->item_type) }}</div>
                                </td>
                                <td class="text-end fw-semibold text-dark text-nowrap">&#8369;{{ number_format((float) $item->default_unit_cost, 2) }}</td>
                                <td>
                                    <span class="badge {{ $pricingBadge[0] }}" style="font-size: 0.68rem;">{{ $pricingBadge[1] }}</span>
                                    @if ($item->pricing_reference_type)
                                        <div class="fw-medium text-dark mt-1" style="font-size: 0.75rem;">{{ $item->pricingReferenceLabel() }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">
                                            {{ $item->pricing_source_name ? $item->pricing_source_name . ' · ' : '' }}{{ $item->price_reference_date?->format('M d, Y') ?? 'No date' }}
                                        </div>
                                    @else
                                        <div class="text-muted mt-1" style="font-size: 0.72rem;">No documented reference yet</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#historyModal{{ $item->id }}" title="View Pricing Reference &amp; History">
                                        <i class="bi bi-clock-history"></i>
                                    </button>
                                    @canperm('catalog.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCatalogModal{{ $item->id }}">
                                            <i class="bi bi-pencil-square"></i> Edit
                                        </button>
                                        <form method="POST" action="{{ route('catalog.destroy', $item) }}" class="d-inline" onsubmit="return confirm('Delete this catalog item?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endcanperm
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-box-seam fs-2 d-block mb-2 opacity-50"></i>
                                    No catalog items found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="small text-muted">Price references older than {{ $priceValidityDays }} days are automatically flagged as Outdated.</span>
                <div>{{ $items->links() }}</div>
            </div>
        </div>
    </div>

    @canperm('catalog.create')
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2 fw-semibold">
                <i class="bi bi-plus-circle-fill text-success"></i>
                <span>Add Standardized Item</span>
            </div>
            <div class="card-body">
                <form method="POST" action="{{ route('catalog.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category_id" class="form-select form-select-sm" required>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Item Code <span class="text-muted fw-normal">(Optional — auto-generated if blank)</span></label>
                        <input type="text" name="item_code" value="{{ old('item_code') }}" class="form-control form-control-sm" placeholder="Leave blank to auto-generate (e.g., SUP-0003)">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Item Name</label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Specifications</label>
                        <textarea name="specifications" rows="2" class="form-control form-control-sm" placeholder="Key technical or packaging details...">{{ old('specifications') }}</textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Unit of Measure</label>
                            <input type="text" name="unit_of_measure" value="{{ old('unit_of_measure', 'unit') }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Classification</label>
                            <select name="item_type" class="form-select form-select-sm" required>
                                <option value="consumable">Consumable (RIS)</option>
                                <option value="semi_expendable">Semi-Expendable (ICS)</option>
                                <option value="ppe">PPE Equipment (PAR)</option>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Estimated Unit Cost (&#8369;)</label>
                            <input type="number" step="0.01" min="0" name="default_unit_cost" value="{{ old('default_unit_cost', 0) }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Reorder Level</label>
                            <input type="number" min="0" name="reorder_level" value="{{ old('reorder_level', 0) }}" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <hr class="my-2">
                    <div class="small fw-bold text-success mb-2"><i class="bi bi-journal-check me-1"></i>Pricing Reference / Market Research</div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pricing Reference Type</label>
                        <select name="pricing_reference_type" class="form-select form-select-sm">
                            <option value="">— Select basis of estimate —</option>
                            @foreach ($referenceTypes as $key => $label)
                                <option value="{{ $key }}" @selected(old('pricing_reference_type') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Supplier / Source</label>
                            <input type="text" name="pricing_source_name" value="{{ old('pricing_source_name') }}" class="form-control form-control-sm" placeholder="e.g., PS-DBM / Supplier">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Price Reference Date</label>
                            <input type="date" name="price_reference_date" value="{{ old('price_reference_date') }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pricing Reference Description</label>
                        <textarea name="pricing_reference_description" rows="2" class="form-control form-control-sm" placeholder="Quotation no., market canvass summary, or PS-DBM catalog note...">{{ old('pricing_reference_description') }}</textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Supporting Document <span class="text-muted fw-normal">(PDF/JPG/PNG, max 10MB)</span></label>
                        <input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" class="form-control form-control-sm">
                    </div>

                    <button type="submit" class="btn btn-sm btn-success w-100 py-2">
                        <i class="bi bi-plus-lg me-1"></i>Add Catalog Item
                    </button>
                </form>
            </div>
        </div>
    </div>
    @endcanperm
</div>

<!-- Pricing Reference & Price History Modals (Read-Only for All Authorized Viewers) -->
@foreach ($items as $item)
<div class="modal fade" id="historyModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-clock-history text-success me-2"></i>Pricing Reference &amp; History: {{ $item->item_code }} — {{ $item->name }}</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="row g-2">
                        <div class="col-md-4"><span class="text-muted d-block">Estimated Unit Cost</span><strong class="text-dark fs-6">&#8369;{{ number_format((float) $item->default_unit_cost, 2) }}</strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">Pricing Reference</span><strong>{{ $item->pricingReferenceLabel() }}</strong></div>
                        <div class="col-md-4"><span class="text-muted d-block">Price Reference Date</span><strong>{{ $item->price_reference_date?->format('M d, Y') ?? 'Not recorded' }}</strong></div>
                        <div class="col-md-6"><span class="text-muted d-block">Supplier / Source</span><span>{{ $item->pricing_source_name ?? '—' }}</span></div>
                        <div class="col-md-6"><span class="text-muted d-block">Last Reviewed / Updated By</span><span>{{ $item->priceUpdatedBy?->name ?? 'Legacy Seeded Record' }} {{ $item->price_reviewed_at ? '(' . $item->price_reviewed_at->format('M d, Y H:i') . ')' : '' }}</span></div>
                        @if ($item->pricing_reference_description)
                            <div class="col-12"><span class="text-muted d-block">Reference Details</span><span>{{ $item->pricing_reference_description }}</span></div>
                        @endif
                    </div>
                </div>

                @if ($item->documents->isNotEmpty())
                    <div class="mb-3">
                        <div class="fw-semibold text-dark mb-1"><i class="bi bi-paperclip me-1"></i>Supporting Documents</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($item->documents as $doc)
                                <a href="{{ route('catalog.documents.download', [$item, $doc]) }}" class="btn btn-sm btn-outline-success">
                                    <i class="bi bi-download me-1"></i>{{ $doc->original_name }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="fw-semibold text-dark mb-2">Price History</div>
                <div class="table-responsive border rounded-3">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th class="text-end">Previous</th>
                                <th class="text-end">Updated</th>
                                <th>Source / Reference</th>
                                <th>Updated By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($item->priceHistories as $hist)
                                <tr>
                                    <td class="text-nowrap">{{ $hist->recorded_at?->format('M d, Y H:i') }}</td>
                                    <td class="text-end text-muted">{{ $hist->previous_unit_cost !== null ? '₱' . number_format((float) $hist->previous_unit_cost, 2) : 'Initial' }}</td>
                                    <td class="text-end fw-semibold text-dark">&#8369;{{ number_format((float) $hist->new_unit_cost, 2) }}</td>
                                    <td>
                                        <div>{{ \App\Models\CatalogItem::REFERENCE_TYPES[$hist->pricing_reference_type] ?? 'Unverified' }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $hist->pricing_source_name ?? $hist->pricing_reference_description ?? '—' }}</div>
                                    </td>
                                    <td>{{ $hist->updatedBy?->name ?? 'System' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-3">Legacy item — no price updates recorded yet. Update with a documented pricing reference to start history tracking.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endforeach

@canperm('catalog.edit')
@foreach ($items as $item)
<div class="modal fade" id="editCatalogModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content" style="border-radius: 16px;">
            <form method="POST" action="{{ route('catalog.update', $item) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h6 class="modal-title fw-bold">Edit Catalog Item &amp; Pricing Reference: {{ $item->item_code }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body small">
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label fw-semibold">Item Code</label>
                            <input type="text" name="item_code" value="{{ $item->item_code }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-8">
                            <label class="form-label fw-semibold">Category</label>
                            <select name="category_id" class="form-select form-select-sm" required>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" @selected($item->category_id === $cat->id)>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Item Name</label>
                        <input type="text" name="name" value="{{ $item->name }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Specifications</label>
                        <textarea name="specifications" rows="2" class="form-control form-control-sm">{{ $item->specifications }}</textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label fw-semibold">Unit of Measure</label>
                            <input type="text" name="unit_of_measure" value="{{ $item->unit_of_measure }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Classification</label>
                            <select name="item_type" class="form-select form-select-sm" required>
                                <option value="consumable" @selected($item->item_type === 'consumable')>Consumable (RIS)</option>
                                <option value="semi_expendable" @selected($item->item_type === 'semi_expendable')>Semi-Expendable (ICS)</option>
                                <option value="ppe" @selected($item->item_type === 'ppe')>PPE Equipment (PAR)</option>
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Reorder Level</label>
                            <input type="number" min="0" name="reorder_level" value="{{ $item->reorder_level }}" class="form-control form-control-sm" required>
                        </div>
                    </div>

                    <hr class="my-2">
                    <div class="fw-bold text-success mb-2"><i class="bi bi-journal-check me-1"></i>Estimated Unit Cost &amp; Market Research Basis</div>
                    <div class="row g-2 mb-2">
                        <div class="col-4">
                            <label class="form-label fw-semibold">Estimated Unit Cost (&#8369;)</label>
                            <input type="number" step="0.01" min="0" name="default_unit_cost" value="{{ $item->default_unit_cost }}" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Pricing Reference</label>
                            <select name="pricing_reference_type" class="form-select form-select-sm">
                                <option value="">— Unverified —</option>
                                @foreach ($referenceTypes as $key => $label)
                                    <option value="{{ $key }}" @selected($item->pricing_reference_type === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Price Reference Date</label>
                            <input type="date" name="price_reference_date" value="{{ $item->price_reference_date?->toDateString() }}" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-6">
                            <label class="form-label fw-semibold">Supplier / Source Name</label>
                            <input type="text" name="pricing_source_name" value="{{ $item->pricing_source_name }}" class="form-control form-control-sm">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold">Supporting Document (PDF/JPG/PNG)</label>
                            <input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label fw-semibold">Reference Description</label>
                        <textarea name="pricing_reference_description" rows="2" class="form-control form-control-sm">{{ $item->pricing_reference_description }}</textarea>
                    </div>
                    <div class="form-check mt-2">
                        <input type="checkbox" class="form-check-input" id="catActive{{ $item->id }}" name="is_active" value="1" @checked($item->is_active)>
                        <label class="form-check-label" for="catActive{{ $item->id }}">Item is Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sm btn-success">Save Changes &amp; Log Price History</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach
@endcanperm
@endsection
