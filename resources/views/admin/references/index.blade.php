@extends('layouts.app')

@section('title', 'Reference Libraries')
@section('page-title', 'Master Reference Libraries')
@section('page-subtitle', 'Full CRUD management for Division Categories, Item Categories, Procurement Modes, and Units of Measurement')

@section('content')
<ul class="nav nav-pills gap-2 mb-4" id="refTabs" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#tab-divisions" type="button"><i class="bi bi-diagram-2 me-1"></i>Division Categories ({{ $divisionCategories->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-categories" type="button"><i class="bi bi-tags me-1"></i>Item Categories ({{ $itemCategories->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-modes" type="button"><i class="bi bi-briefcase me-1"></i>Procurement Modes ({{ $procurementModes->count() }})</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#tab-uoms" type="button"><i class="bi bi-rulers me-1"></i>Units of Measurement ({{ $unitsOfMeasurement->count() }})</button></li>
</ul>

<div class="tab-content">
    <!-- 1. Division Categories -->
    <div class="tab-pane fade show active" id="tab-divisions">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header fw-semibold">Division Categories</div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead><tr><th>Code</th><th>Division Category Name</th><th>Description</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach ($divisionCategories as $div)
                                <tr>
                                    <td><code>{{ $div->code }}</code></td>
                                    <td class="fw-semibold text-dark">{{ $div->name }}</td>
                                    <td class="text-muted">{{ $div->description ?? '—' }}</td>
                                    <td class="text-end text-nowrap">
                                        @canperm('settings.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editDiv{{ $div->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.references.divisions.destroy', $div) }}" class="d-inline" onsubmit="return confirm('Delete this division category?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        @endcanperm
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @canperm('settings.edit')
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header fw-semibold">Add Division Category</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.references.divisions.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="DIV-RES" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Research & Extension Division" required></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
                            <button type="submit" class="btn btn-sm btn-success w-100">Add Division Category</button>
                        </form>
                    </div>
                </div>
            </div>
            @endcanperm
        </div>
    </div>

    <!-- 2. Item Categories -->
    <div class="tab-pane fade" id="tab-categories">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header fw-semibold">Item Categories</div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead><tr><th>Code</th><th>Category Name</th><th>Default Type</th><th>Items</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach ($itemCategories as $cat)
                                <tr>
                                    <td><code>{{ $cat->code }}</code></td>
                                    <td class="fw-semibold text-dark">{{ $cat->name }}</td>
                                    <td><span class="badge bg-light text-dark border text-capitalize">{{ str_replace('_', ' ', $cat->default_item_type) }}</span></td>
                                    <td>{{ $cat->catalog_items_count }}</td>
                                    <td class="text-end text-nowrap">
                                        @canperm('settings.edit', 'catalog.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editCat{{ $cat->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.references.item-categories.destroy', $cat) }}" class="d-inline" onsubmit="return confirm('Delete this item category?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        @endcanperm
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @canperm('settings.edit', 'catalog.create')
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header fw-semibold">Add Item Category</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.references.item-categories.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="CAT-LAB" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Laboratory Supplies" required></div>
                            <div class="mb-2">
                                <label class="form-label small fw-semibold">Default Classification</label>
                                <select name="default_item_type" class="form-select form-select-sm" required>
                                    <option value="consumable">Consumable (RIS)</option>
                                    <option value="semi_expendable">Semi-Expendable (ICS)</option>
                                    <option value="ppe">PPE (PAR)</option>
                                </select>
                            </div>
                            <div class="mb-3"><label class="form-label small fw-semibold">COA Account Code</label><input type="text" name="coa_account_code" class="form-control form-control-sm" placeholder="10404080"></div>
                            <button type="submit" class="btn btn-sm btn-success w-100">Add Item Category</button>
                        </form>
                    </div>
                </div>
            </div>
            @endcanperm
        </div>
    </div>

    <!-- 3. Procurement Modes -->
    <div class="tab-pane fade" id="tab-modes">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header fw-semibold">Procurement Modes (RA 12009)</div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead><tr><th>Code</th><th>Procurement Mode</th><th>Description</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach ($procurementModes as $mode)
                                <tr>
                                    <td><code>{{ $mode->code }}</code></td>
                                    <td class="fw-semibold text-dark">{{ $mode->name }}</td>
                                    <td class="text-muted">{{ $mode->description ?? '—' }}</td>
                                    <td class="text-end text-nowrap">
                                        @canperm('settings.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editMode{{ $mode->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.references.procurement-modes.destroy', $mode) }}" class="d-inline" onsubmit="return confirm('Delete this procurement mode?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        @endcanperm
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @canperm('settings.edit')
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header fw-semibold">Add Procurement Mode</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.references.procurement-modes.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="PM-RO" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Mode Name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Repeat Order" required></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Description</label><input type="text" name="description" class="form-control form-control-sm"></div>
                            <button type="submit" class="btn btn-sm btn-success w-100">Add Procurement Mode</button>
                        </form>
                    </div>
                </div>
            </div>
            @endcanperm
        </div>
    </div>

    <!-- 4. Units of Measurement -->
    <div class="tab-pane fade" id="tab-uoms">
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="card">
                    <div class="card-header fw-semibold">Units of Measurement</div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 small">
                            <thead><tr><th>Code</th><th>Unit Name</th><th>Abbreviation</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                @foreach ($unitsOfMeasurement as $uom)
                                <tr>
                                    <td><code>{{ $uom->code }}</code></td>
                                    <td class="fw-semibold text-dark">{{ $uom->name }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $uom->abbreviation }}</span></td>
                                    <td class="text-end text-nowrap">
                                        @canperm('settings.edit', 'catalog.edit')
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editUom{{ $uom->id }}">Edit</button>
                                        <form method="POST" action="{{ route('admin.references.uoms.destroy', $uom) }}" class="d-inline" onsubmit="return confirm('Delete this unit of measurement?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                        @endcanperm
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @canperm('settings.edit', 'catalog.create')
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header fw-semibold">Add Unit of Measurement</div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('admin.references.uoms.store') }}">
                            @csrf
                            <div class="mb-2"><label class="form-label small fw-semibold">Code</label><input type="text" name="code" class="form-control form-control-sm" placeholder="UOM-BTL" required></div>
                            <div class="mb-2"><label class="form-label small fw-semibold">Name</label><input type="text" name="name" class="form-control form-control-sm" placeholder="Bottle" required></div>
                            <div class="mb-3"><label class="form-label small fw-semibold">Abbreviation</label><input type="text" name="abbreviation" class="form-control form-control-sm" placeholder="btl" required></div>
                            <button type="submit" class="btn btn-sm btn-success w-100">Add Unit of Measurement</button>
                        </form>
                    </div>
                </div>
            </div>
            @endcanperm
        </div>
    </div>
</div>

<!-- Edit Modals -->
@foreach ($divisionCategories as $div)
<div class="modal fade" id="editDiv{{ $div->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;">
<form method="POST" action="{{ route('admin.references.divisions.update', $div) }}">@csrf @method('PUT')
<div class="modal-header"><h6 class="modal-title fw-bold">Edit Division Category</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body small">
  <div class="mb-2"><label class="form-label fw-semibold">Code</label><input type="text" name="code" value="{{ $div->code }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Name</label><input type="text" name="name" value="{{ $div->name }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Description</label><input type="text" name="description" value="{{ $div->description }}" class="form-control form-control-sm"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Save</button></div>
</form></div></div></div>
@endforeach

@foreach ($itemCategories as $cat)
<div class="modal fade" id="editCat{{ $cat->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;">
<form method="POST" action="{{ route('admin.references.item-categories.update', $cat) }}">@csrf @method('PUT')
<div class="modal-header"><h6 class="modal-title fw-bold">Edit Item Category</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body small">
  <div class="mb-2"><label class="form-label fw-semibold">Code</label><input type="text" name="code" value="{{ $cat->code }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Name</label><input type="text" name="name" value="{{ $cat->name }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Classification</label><select name="default_item_type" class="form-select form-select-sm"><option value="consumable" @selected($cat->default_item_type==='consumable')>Consumable</option><option value="semi_expendable" @selected($cat->default_item_type==='semi_expendable')>Semi-Expendable</option><option value="ppe" @selected($cat->default_item_type==='ppe')>PPE</option></select></div>
  <div class="mb-2"><label class="form-label fw-semibold">COA Code</label><input type="text" name="coa_account_code" value="{{ $cat->coa_account_code }}" class="form-control form-control-sm"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Save</button></div>
</form></div></div></div>
@endforeach

@foreach ($procurementModes as $mode)
<div class="modal fade" id="editMode{{ $mode->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;">
<form method="POST" action="{{ route('admin.references.procurement-modes.update', $mode) }}">@csrf @method('PUT')
<div class="modal-header"><h6 class="modal-title fw-bold">Edit Procurement Mode</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body small">
  <div class="mb-2"><label class="form-label fw-semibold">Code</label><input type="text" name="code" value="{{ $mode->code }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Name</label><input type="text" name="name" value="{{ $mode->name }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Description</label><input type="text" name="description" value="{{ $mode->description }}" class="form-control form-control-sm"></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Save</button></div>
</form></div></div></div>
@endforeach

@foreach ($unitsOfMeasurement as $uom)
<div class="modal fade" id="editUom{{ $uom->id }}" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px;">
<form method="POST" action="{{ route('admin.references.uoms.update', $uom) }}">@csrf @method('PUT')
<div class="modal-header"><h6 class="modal-title fw-bold">Edit Unit of Measurement</h6><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body small">
  <div class="mb-2"><label class="form-label fw-semibold">Code</label><input type="text" name="code" value="{{ $uom->code }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Name</label><input type="text" name="name" value="{{ $uom->name }}" class="form-control form-control-sm" required></div>
  <div class="mb-2"><label class="form-label fw-semibold">Abbreviation</label><input type="text" name="abbreviation" value="{{ $uom->abbreviation }}" class="form-control form-control-sm" required></div>
</div>
<div class="modal-footer"><button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-sm btn-success">Save</button></div>
</form></div></div></div>
@endforeach
@endsection
