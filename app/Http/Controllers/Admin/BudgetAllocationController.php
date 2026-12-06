<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BudgetAllocation;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BudgetAllocationController extends Controller
{
    public function __construct(
        private readonly AuditService $audit
    ) {}

    public function index(Request $request): View
    {
        $fiscalYear = (int) ($request->input('fiscal_year') ?: SystemSetting::getValue('current_fiscal_year', 2026));

        $allocations = BudgetAllocation::with(['organizationalUnit', 'createdBy'])
            ->where('fiscal_year', $fiscalYear)
            ->orderByDesc('allocated_amount')
            ->get();

        $ppmpSpentByUnit = Ppmp::where('fiscal_year', $fiscalYear)
            ->selectRaw('organizational_unit_id, SUM(total_estimated_budget) as total_planned')
            ->groupBy('organizational_unit_id')
            ->pluck('total_planned', 'organizational_unit_id');

        $units = OrganizationalUnit::where('is_active', true)->orderBy('name')->get();

        return view('admin.budgets.index', compact('allocations', 'ppmpSpentByUnit', 'units', 'fiscalYear'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2024', 'max:2035'],
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'fund_source' => ['required', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $allocation = BudgetAllocation::updateOrCreate(
            [
                'fiscal_year' => (int) $validated['fiscal_year'],
                'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                'fund_source' => $validated['fund_source'],
            ],
            [
                'allocated_amount' => $validated['allocated_amount'],
                'remarks' => $validated['remarks'] ?? null,
                'created_by_user_id' => $request->user()->id,
            ]
        );

        $this->audit->log('budget.allocated', $allocation, null, $allocation->only(['fiscal_year', 'organizational_unit_id', 'allocated_amount']));

        return back()->with('status', 'Budget allocation saved.');
    }

    public function update(Request $request, BudgetAllocation $budget): RedirectResponse
    {
        $validated = $request->validate([
            'allocated_amount' => ['required', 'numeric', 'min:0'],
            'fund_source' => ['required', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $budget->only(['allocated_amount', 'fund_source']);
        $budget->update($validated);
        $this->audit->log('budget.updated', $budget, $old, $budget->only(['allocated_amount', 'fund_source']));

        return back()->with('status', 'Budget allocation updated.');
    }

    public function destroy(BudgetAllocation $budget): RedirectResponse
    {
        $this->audit->log('budget.deleted', $budget, $budget->only(['fiscal_year', 'organizational_unit_id', 'allocated_amount']), null);
        $budget->delete();

        return back()->with('status', 'Budget allocation deleted.');
    }
}
