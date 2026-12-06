<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizationalUnit;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrganizationalUnitController extends Controller
{
    public function __construct(
        protected AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $query = OrganizationalUnit::with('parent')->withCount('employees');

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        $units = $query->orderBy('code')->paginate(15)->withQueryString();
        $parentUnits = OrganizationalUnit::where('is_active', true)->orderBy('name')->get();

        return view('admin.org_units.index', compact('units', 'parentUnits'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:organizational_units,id'],
            'code' => ['required', 'string', 'max:50', 'unique:organizational_units,code'],
            'name' => ['required', 'string', 'max:255'],
            'unit_type' => ['required', 'in:campus,college,department,office'],
        ]);

        $unit = OrganizationalUnit::create($validated + ['is_active' => true]);

        $this->auditService->log('org_unit.created', $unit, null, $unit->only(['code', 'name', 'unit_type']));

        return redirect()->route('admin.org-units.index')
            ->with('status', "Organizational unit {$unit->name} created.");
    }

    public function update(Request $request, OrganizationalUnit $orgUnit): RedirectResponse
    {
        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:organizational_units,id', Rule::notIn([$orgUnit->id])],
            'code' => ['required', 'string', 'max:50', Rule::unique('organizational_units', 'code')->ignore($orgUnit->id)],
            'name' => ['required', 'string', 'max:255'],
            'unit_type' => ['required', 'in:campus,college,department,office'],
            'is_active' => ['boolean'],
        ]);

        $old = $orgUnit->only(['parent_id', 'code', 'name', 'unit_type', 'is_active']);
        $orgUnit->update($validated + ['is_active' => $request->boolean('is_active', false)]);

        $this->auditService->log('org_unit.updated', $orgUnit, $old, $orgUnit->fresh()->only(['parent_id', 'code', 'name', 'unit_type', 'is_active']));

        return redirect()->route('admin.org-units.index')
            ->with('status', "Organizational unit {$orgUnit->name} updated.");
    }

    public function destroy(OrganizationalUnit $orgUnit): RedirectResponse
    {
        if ($orgUnit->employees()->exists() || $orgUnit->children()->exists()) {
            return back()->withErrors(['org_unit' => 'Cannot delete unit that still has employees or child units assigned. Deactivate it instead.']);
        }

        $name = $orgUnit->name;
        $this->auditService->log('org_unit.deleted', $orgUnit, ['code' => $orgUnit->code, 'name' => $name], null);
        $orgUnit->delete();

        return redirect()->route('admin.org-units.index')
            ->with('status', "Organizational unit {$name} deleted.");
    }
}
