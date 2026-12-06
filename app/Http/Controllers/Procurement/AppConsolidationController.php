<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\AnnualProcurementPlan;
use App\Models\AppItem;
use App\Models\AppPpmpLink;
use App\Models\Ppmp;
use App\Models\PpmpItem;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AppConsolidationController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit
    ) {}

    public function index(): View
    {
        $apps = AnnualProcurementPlan::with(['consolidatedBy', 'approvedBy', 'items.catalogItem', 'items.ppmpLinks.ppmpItem', 'links'])
            ->latest('id')
            ->get();

        $eligibleItems = PpmpItem::with(['ppmp.organizationalUnit', 'catalogItem'])
            ->where('is_included_in_app', false)
            ->whereHas('ppmp', fn ($q) => $q->where('status', 'approved'))
            ->get();

        $fiscalYear = (int) SystemSetting::getValue('current_fiscal_year', 2026);

        return view('procurement.apps.index', compact('apps', 'eligibleItems', 'fiscalYear'));
    }

    public function consolidate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2024', 'max:2035'],
            'app_type' => ['required', 'in:indicative,final,supplemental'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $eligibleItems = PpmpItem::with('ppmp')
            ->where('is_included_in_app', false)
            ->whereHas('ppmp', fn ($q) => $q->where('status', 'approved')->where('fiscal_year', (int) $validated['fiscal_year']))
            ->get();

        if ($eligibleItems->isEmpty()) {
            return back()->withErrors(['app' => 'No unconsolidated approved PPMP items found for FY '.$validated['fiscal_year'].'.']);
        }

        $app = DB::transaction(function () use ($request, $validated, $eligibleItems): AnnualProcurementPlan {
            $appNo = $this->numbers->generate('apps', 'app_no', 'APP', (int) $validated['fiscal_year']);
            $app = AnnualProcurementPlan::create([
                'app_no' => $appNo,
                'fiscal_year' => (int) $validated['fiscal_year'],
                'app_type' => $validated['app_type'],
                'status' => 'under_review',
                'total_estimated_budget' => 0,
                'consolidated_by_user_id' => $request->user()->id,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $grouped = $eligibleItems->groupBy(fn (PpmpItem $item) => $item->catalog_item_id ? 'cat_'.$item->catalog_item_id : 'desc_'.strtolower($item->item_description));
            $grandTotal = 0.0;

            foreach ($grouped as $group) {
                /** @var PpmpItem $first */
                $first = $group->first();
                $totalQty = (int) $group->sum('quantity');
                $totalBudget = (float) $group->sum('estimated_total_cost');
                $unitCost = $totalQty > 0 ? round($totalBudget / $totalQty, 2) : (float) $first->estimated_unit_cost;
                $q1Total = (int) $group->sum('q1_qty');
                $q2Total = (int) $group->sum('q2_qty');
                $q3Total = (int) $group->sum('q3_qty');
                $q4Total = (int) $group->sum('q4_qty');

                $appItem = AppItem::create([
                    'app_id' => $app->id,
                    'catalog_item_id' => $first->catalog_item_id,
                    'item_description' => $first->item_description,
                    'unit_of_measure' => $first->unit_of_measure,
                    'total_quantity' => $totalQty,
                    'estimated_unit_cost' => $unitCost,
                    'total_estimated_budget' => $totalBudget,
                    'procurement_mode' => $first->procurement_mode,
                    'schedule_notes' => "Q1: {$q1Total} | Q2: {$q2Total} | Q3: {$q3Total} | Q4: {$q4Total}",
                ]);

                foreach ($group as $ppmpItem) {
                    AppPpmpLink::create([
                        'app_id' => $app->id,
                        'app_item_id' => $appItem->id,
                        'ppmp_item_id' => $ppmpItem->id,
                        'consolidated_quantity' => $ppmpItem->quantity,
                    ]);
                    $ppmpItem->update(['is_included_in_app' => true]);
                }

                $grandTotal += $totalBudget;
            }

            $ppmpIds = $eligibleItems->pluck('ppmp_id')->unique();
            Ppmp::whereIn('id', $ppmpIds)->update(['status' => 'consolidated']);

            $app->update(['total_estimated_budget' => $grandTotal]);
            $this->audit->log('app.consolidated', $app, null, ['items_merged' => $eligibleItems->count(), 'budget' => $grandTotal]);

            return $app;
        });

        return back()->with('status', "{$app->app_no} consolidated cleanly with duplicate prevention enforced.");
    }

    public function approve(Request $request, AnnualProcurementPlan $app): RedirectResponse
    {
        if (! $request->user()->canApproveRecord('app.approve', $app->consolidated_by_user_id)) {
            return back()->withErrors(['approval' => 'Maker-Checker violation: you cannot approve an APP you consolidated.']);
        }

        if ($app->status === 'approved') {
            return back()->withErrors(['app' => "{$app->app_no} is already approved."]);
        }

        $app->update([
            'status' => 'approved',
            'approved_by_user_id' => $request->user()->id,
            'approved_at' => now(),
        ]);

        $this->audit->log('app.approved', $app, null, ['status' => 'approved']);

        return back()->with('status', "{$app->app_no} approved and unlocked for Procurement Requests.");
    }

    public function print(AnnualProcurementPlan $app): View
    {
        $app->load(['consolidatedBy', 'approvedBy', 'items.catalogItem', 'items.ppmpLinks.ppmpItem', 'links']);

        return view('procurement.apps.print', compact('app'));
    }
}
