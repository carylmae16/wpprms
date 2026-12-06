<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\DivisionCategory;
use App\Models\ItemCategory;
use App\Models\ProcurementMode;
use App\Models\UnitOfMeasurement;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceDataController extends Controller
{
    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(): View
    {
        $divisionCategories = DivisionCategory::orderBy('code')->get();
        $itemCategories = ItemCategory::withCount('catalogItems')->orderBy('code')->get();
        $procurementModes = ProcurementMode::orderBy('code')->get();
        $unitsOfMeasurement = UnitOfMeasurement::orderBy('code')->get();

        return view('admin.references.index', compact(
            'divisionCategories',
            'itemCategories',
            'procurementModes',
            'unitsOfMeasurement'
        ));
    }

    // Division Categories CRUD
    public function storeDivision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:division_categories,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $div = DivisionCategory::create($validated + ['is_active' => true]);
        $this->audit->log('division_category.created', $div, null, $div->only(['code', 'name']));

        return back()->with('status', "Division category {$div->name} added.");
    }

    public function updateDivision(Request $request, DivisionCategory $divisionCategory): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('division_categories', 'code')->ignore($divisionCategory->id)],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $divisionCategory->update($validated + ['is_active' => $request->boolean('is_active', true)]);
        $this->audit->log('division_category.updated', $divisionCategory, null, $divisionCategory->only(['code', 'name']));

        return back()->with('status', "Division category {$divisionCategory->name} updated.");
    }

    public function destroyDivision(DivisionCategory $divisionCategory): RedirectResponse
    {
        $name = $divisionCategory->name;
        $this->audit->log('division_category.deleted', $divisionCategory, ['name' => $name], null);
        $divisionCategory->delete();

        return back()->with('status', "Division category {$name} deleted.");
    }

    // Item Categories CRUD
    public function storeItemCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:item_categories,code'],
            'name' => ['required', 'string', 'max:150'],
            'default_item_type' => ['required', 'in:consumable,semi_expendable,ppe'],
            'coa_account_code' => ['nullable', 'string', 'max:50'],
        ]);

        $cat = ItemCategory::create($validated + ['is_active' => true]);
        $this->audit->log('item_category.created', $cat, null, $cat->only(['code', 'name']));

        return back()->with('status', "Item category {$cat->name} added.");
    }

    public function updateItemCategory(Request $request, ItemCategory $itemCategory): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('item_categories', 'code')->ignore($itemCategory->id)],
            'name' => ['required', 'string', 'max:150'],
            'default_item_type' => ['required', 'in:consumable,semi_expendable,ppe'],
            'coa_account_code' => ['nullable', 'string', 'max:50'],
        ]);

        $itemCategory->update($validated + ['is_active' => $request->boolean('is_active', true)]);
        $this->audit->log('item_category.updated', $itemCategory, null, $itemCategory->only(['code', 'name']));

        return back()->with('status', "Item category {$itemCategory->name} updated.");
    }

    public function destroyItemCategory(ItemCategory $itemCategory): RedirectResponse
    {
        if (CatalogItem::where('category_id', $itemCategory->id)->exists()) {
            return back()->withErrors(['category' => 'Cannot delete item category that still has catalog items assigned.']);
        }

        $name = $itemCategory->name;
        $this->audit->log('item_category.deleted', $itemCategory, ['name' => $name], null);
        $itemCategory->delete();

        return back()->with('status', "Item category {$name} deleted.");
    }

    // Procurement Modes CRUD
    public function storeProcurementMode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:procurement_modes,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $mode = ProcurementMode::create($validated + ['is_active' => true]);
        $this->audit->log('procurement_mode.created', $mode, null, $mode->only(['code', 'name']));

        return back()->with('status', "Procurement mode {$mode->name} added.");
    }

    public function updateProcurementMode(Request $request, ProcurementMode $procurementMode): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('procurement_modes', 'code')->ignore($procurementMode->id)],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $procurementMode->update($validated + ['is_active' => $request->boolean('is_active', true)]);
        $this->audit->log('procurement_mode.updated', $procurementMode, null, $procurementMode->only(['code', 'name']));

        return back()->with('status', "Procurement mode {$procurementMode->name} updated.");
    }

    public function destroyProcurementMode(ProcurementMode $procurementMode): RedirectResponse
    {
        $name = $procurementMode->name;
        $this->audit->log('procurement_mode.deleted', $procurementMode, ['name' => $name], null);
        $procurementMode->delete();

        return back()->with('status', "Procurement mode {$name} deleted.");
    }

    // Units of Measurement CRUD
    public function storeUom(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:units_of_measurement,code'],
            'name' => ['required', 'string', 'max:100'],
            'abbreviation' => ['required', 'string', 'max:30'],
        ]);

        $uom = UnitOfMeasurement::create($validated + ['is_active' => true]);
        $this->audit->log('uom.created', $uom, null, $uom->only(['code', 'name', 'abbreviation']));

        return back()->with('status', "Unit of measurement {$uom->name} added.");
    }

    public function updateUom(Request $request, UnitOfMeasurement $uom): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', Rule::unique('units_of_measurement', 'code')->ignore($uom->id)],
            'name' => ['required', 'string', 'max:100'],
            'abbreviation' => ['required', 'string', 'max:30'],
        ]);

        $uom->update($validated + ['is_active' => $request->boolean('is_active', true)]);
        $this->audit->log('uom.updated', $uom, null, $uom->only(['code', 'name', 'abbreviation']));

        return back()->with('status', "Unit of measurement {$uom->name} updated.");
    }

    public function destroyUom(UnitOfMeasurement $uom): RedirectResponse
    {
        $name = $uom->name;
        $this->audit->log('uom.deleted', $uom, ['name' => $name], null);
        $uom->delete();

        return back()->with('status', "Unit of measurement {$name} deleted.");
    }
}
