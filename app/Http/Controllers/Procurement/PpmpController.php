<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\PpmpItem;
use App\Models\PpmpReview;
use App\Models\ProcurementMode;
use App\Models\SystemSetting;
use App\Models\User;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PpmpController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit,
        private readonly ApprovalService $approvals
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $query = Ppmp::with(['organizationalUnit', 'preparedBy', 'items'])
            ->withCount('items')
            ->latest('id');

        if ($status = $request->string('status')->trim()->toString()) {
            $query->where('status', $status);
        }

        if ($user->role?->slug === 'requesting_office' && $user->employee?->organizational_unit_id) {
            $query->where('organizational_unit_id', $user->employee->organizational_unit_id);
        }

        $ppmps = $query->paginate(12)->withQueryString();
        $units = OrganizationalUnit::where('is_active', true)->orderBy('name')->get();
        $catalogItems = CatalogItem::where('is_active', true)->orderBy('name')->get();
        $procurementModes = ProcurementMode::where('is_active', true)->orderBy('name')->get();
        $fiscalYear = (int) SystemSetting::getValue('current_fiscal_year', 2026);
        $submissionDeadline = SystemSetting::getValue('ppmp_submission_deadline', '2026-12-15');

        $submittedUnitIds = Ppmp::where('fiscal_year', $fiscalYear)
            ->whereIn('status', ['submitted', 'validated', 'reviewed', 'approved', 'consolidated'])
            ->pluck('organizational_unit_id')
            ->unique()
            ->all();

        $submissionMonitor = [
            'total_units' => $units->where('unit_type', '!=', 'campus')->count(),
            'submitted_units' => count($submittedUnitIds),
            'submitted_unit_ids' => $submittedUnitIds,
        ];

        return view('procurement.ppmps.index', compact(
            'ppmps',
            'units',
            'catalogItems',
            'procurementModes',
            'fiscalYear',
            'submissionDeadline',
            'submissionMonitor'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'fiscal_year' => ['required', 'integer', 'min:2024', 'max:2035'],
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'catalog_item_id' => ['required', 'exists:catalog_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'q1_qty' => ['nullable', 'integer', 'min:0'],
            'q2_qty' => ['nullable', 'integer', 'min:0'],
            'q3_qty' => ['nullable', 'integer', 'min:0'],
            'q4_qty' => ['nullable', 'integer', 'min:0'],
            'procurement_mode' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $user = $request->user();
        if (
            $user->role?->slug === 'requesting_office'
            && $user->employee?->organizational_unit_id
            && (int) $validated['organizational_unit_id'] !== (int) $user->employee->organizational_unit_id
        ) {
            return back()->withErrors([
                'organizational_unit_id' => 'Requesting Office users may only create PPMPs for their assigned organizational unit.',
            ])->withInput();
        }

        $qty = (int) $validated['quantity'];
        $quarters = $this->resolveAndValidateQuarterlySchedule($request, $qty);
        $catalogItem = CatalogItem::findOrFail($validated['catalog_item_id']);

        $ppmp = DB::transaction(function () use ($validated, $user, $catalogItem, $qty, $quarters): Ppmp {
            $ppmpNo = $this->numbers->generate('ppmps', 'ppmp_no', 'PPMP', (int) $validated['fiscal_year']);
            $unitCost = (float) $catalogItem->default_unit_cost;
            $lineTotal = round($qty * $unitCost, 2);

            $ppmp = Ppmp::create([
                'ppmp_no' => $ppmpNo,
                'fiscal_year' => (int) $validated['fiscal_year'],
                'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                'prepared_by_user_id' => $user->id,
                'revision_no' => 1,
                'status' => 'draft',
                'total_estimated_budget' => $lineTotal,
                'remarks' => $validated['remarks'] ?? null,
            ]);

            PpmpItem::create([
                'ppmp_id' => $ppmp->id,
                'catalog_item_id' => $catalogItem->id,
                'item_description' => $catalogItem->name,
                'unit_of_measure' => $catalogItem->unit_of_measure,
                'quantity' => $qty,
                'estimated_unit_cost' => $unitCost,
                'estimated_total_cost' => $lineTotal,
                'procurement_mode' => ($validated['procurement_mode'] ?? null) ?: 'Competitive Bidding / SVP',
                'q1_qty' => $quarters['q1_qty'],
                'q2_qty' => $quarters['q2_qty'],
                'q3_qty' => $quarters['q3_qty'],
                'q4_qty' => $quarters['q4_qty'],
            ]);

            $this->audit->log('ppmp.created', $ppmp, null, [
                'ppmp_no' => $ppmpNo,
                'quarterly_schedule' => $quarters,
            ]);

            return $ppmp;
        });

        return redirect()->route('ppmps.show', $ppmp)->with('status', "PPMP {$ppmp->ppmp_no} created as draft.");
    }

    public function update(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if (! in_array($ppmp->status, ['draft', 'returned'], true)) {
            return back()->withErrors([
                'ppmp' => 'Only draft or returned PPMPs can be edited. Submitted, validated, approved, and consolidated PPMPs are locked.',
            ]);
        }

        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $oldRemarks = $ppmp->remarks;
        $ppmp->update(['remarks' => $validated['remarks'] ?? null]);

        $this->audit->log('ppmp.updated', $ppmp, ['remarks' => $oldRemarks], ['remarks' => $ppmp->remarks]);

        return back()->with('status', 'PPMP remarks / purpose updated.');
    }

    public function show(Request $request, Ppmp $ppmp): View
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        $ppmp->load(['organizationalUnit', 'preparedBy', 'approvedBy', 'items.catalogItem', 'reviews.reviewer.role']);
        $catalogItems = CatalogItem::where('is_active', true)->orderBy('name')->get();
        $procurementModes = ProcurementMode::where('is_active', true)->orderBy('name')->get();

        return view('procurement.ppmps.show', compact('ppmp', 'catalogItems', 'procurementModes'));
    }

    public function print(Request $request, Ppmp $ppmp): View
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        $ppmp->load(['organizationalUnit', 'preparedBy', 'approvedBy', 'items.catalogItem']);

        return view('procurement.ppmps.print', compact('ppmp'));
    }

    public function addItem(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if (! in_array($ppmp->status, ['draft', 'returned'], true)) {
            return back()->withErrors(['ppmp' => 'Only draft or returned PPMPs can be edited. Approved or submitted PPMPs are locked for integrity.']);
        }

        $validated = $request->validate([
            'catalog_item_id' => ['required', 'exists:catalog_items,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'procurement_mode' => ['nullable', 'string', 'max:100'],
            'q1_qty' => ['nullable', 'integer', 'min:0'],
            'q2_qty' => ['nullable', 'integer', 'min:0'],
            'q3_qty' => ['nullable', 'integer', 'min:0'],
            'q4_qty' => ['nullable', 'integer', 'min:0'],
        ]);

        $catalogItem = CatalogItem::findOrFail($validated['catalog_item_id']);
        $qty = (int) $validated['quantity'];
        $quarters = $this->resolveAndValidateQuarterlySchedule($request, $qty);
        $unitCost = (float) $catalogItem->default_unit_cost;

        DB::transaction(function () use ($ppmp, $catalogItem, $validated, $qty, $unitCost, $quarters): void {
            PpmpItem::create([
                'ppmp_id' => $ppmp->id,
                'catalog_item_id' => $catalogItem->id,
                'item_description' => $catalogItem->name,
                'unit_of_measure' => $catalogItem->unit_of_measure,
                'quantity' => $qty,
                'estimated_unit_cost' => $unitCost,
                'estimated_total_cost' => round($qty * $unitCost, 2),
                'procurement_mode' => ($validated['procurement_mode'] ?? null) ?: 'Small Value Procurement',
                'q1_qty' => $quarters['q1_qty'],
                'q2_qty' => $quarters['q2_qty'],
                'q3_qty' => $quarters['q3_qty'],
                'q4_qty' => $quarters['q4_qty'],
            ]);

            $ppmp->recalculateTotal();
            $this->audit->log('ppmp.item_added', $ppmp, null, [
                'item' => $catalogItem->name,
                'qty' => $qty,
                'quarterly_schedule' => $quarters,
            ]);
        });

        return back()->with('status', 'Line item added to PPMP.');
    }

    public function updateItem(Request $request, Ppmp $ppmp, PpmpItem $item): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if ((int) $item->ppmp_id !== (int) $ppmp->id) {
            abort(404, 'Line item does not belong to this PPMP.');
        }

        if (! in_array($ppmp->status, ['draft', 'returned'], true)) {
            return back()->withErrors([
                'ppmp' => 'Only line items in draft or returned PPMPs can be edited. Submitted, validated, approved, and consolidated PPMPs are locked.',
            ]);
        }

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
            'procurement_mode' => ['nullable', 'string', 'max:100'],
            'q1_qty' => ['nullable', 'integer', 'min:0'],
            'q2_qty' => ['nullable', 'integer', 'min:0'],
            'q3_qty' => ['nullable', 'integer', 'min:0'],
            'q4_qty' => ['nullable', 'integer', 'min:0'],
            'ppmp_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $qty = (int) $validated['quantity'];
        $quarters = $this->resolveAndValidateQuarterlySchedule($request, $qty);

        // Preserve recorded estimated unit cost — never allow unauthorized modification from form input
        $recordedUnitCost = (float) $item->estimated_unit_cost;
        $newLineTotal = round($qty * $recordedUnitCost, 2);

        DB::transaction(function () use ($request, $ppmp, $item, $validated, $qty, $quarters, $newLineTotal): void {
            $oldValues = $item->only([
                'quantity',
                'estimated_unit_cost',
                'estimated_total_cost',
                'procurement_mode',
                'q1_qty',
                'q2_qty',
                'q3_qty',
                'q4_qty',
            ]);

            $item->update([
                'quantity' => $qty,
                'estimated_total_cost' => $newLineTotal,
                'procurement_mode' => ($validated['procurement_mode'] ?? null) ?: $item->procurement_mode,
                'q1_qty' => $quarters['q1_qty'],
                'q2_qty' => $quarters['q2_qty'],
                'q3_qty' => $quarters['q3_qty'],
                'q4_qty' => $quarters['q4_qty'],
            ]);

            if ($request->has('ppmp_remarks')) {
                $ppmp->update(['remarks' => $validated['ppmp_remarks']]);
            }

            $ppmp->recalculateTotal();

            $this->audit->log('ppmp.item_updated', $ppmp, $oldValues, $item->fresh()->only([
                'quantity',
                'estimated_unit_cost',
                'estimated_total_cost',
                'procurement_mode',
                'q1_qty',
                'q2_qty',
                'q3_qty',
                'q4_qty',
            ]));
        });

        return back()->with('status', "Updated {$item->item_description} schedule and estimated total.");
    }

    public function removeItem(Request $request, Ppmp $ppmp, PpmpItem $item): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if (! in_array($ppmp->status, ['draft', 'returned'], true) || $item->ppmp_id !== $ppmp->id) {
            return back()->withErrors(['ppmp' => 'Only line items in draft or returned PPMPs can be removed.']);
        }

        DB::transaction(function () use ($ppmp, $item): void {
            $desc = $item->item_description;
            $item->delete();
            $ppmp->recalculateTotal();
            $this->audit->log('ppmp.item_removed', $ppmp, ['item' => $desc], null);
        });

        return back()->with('status', 'Line item removed from PPMP.');
    }

    public function destroy(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if ($ppmp->status !== 'draft') {
            return back()->withErrors(['ppmp' => 'Only draft PPMPs can be deleted. Submitted or approved records are preserved for audit.']);
        }

        $ppmpNo = $ppmp->ppmp_no;
        $this->audit->log('ppmp.deleted', $ppmp, ['ppmp_no' => $ppmpNo], null);
        $ppmp->delete();

        return redirect()->route('ppmps.index')->with('status', "Draft PPMP {$ppmpNo} deleted.");
    }

    public function submit(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $this->authorizeUnitScope($request->user(), $ppmp);

        if (! in_array($ppmp->status, ['draft', 'returned'], true)) {
            return back()->withErrors(['ppmp' => 'This PPMP cannot be submitted in its current status.']);
        }

        $items = $ppmp->items()->get();
        if ($items->isEmpty()) {
            return back()->withErrors(['ppmp' => 'Add at least one item before submitting.']);
        }

        foreach ($items as $item) {
            $qSum = (int) $item->q1_qty + (int) $item->q2_qty + (int) $item->q3_qty + (int) $item->q4_qty;
            if ($qSum !== (int) $item->quantity) {
                return back()->withErrors([
                    'ppmp' => "Cannot submit {$ppmp->ppmp_no}: quarterly schedule for \"{$item->item_description}\" ({$item->q1_qty}/{$item->q2_qty}/{$item->q3_qty}/{$item->q4_qty} = {$qSum}) does not match annual quantity ({$item->quantity}). Edit the line item first.",
                ]);
            }
        }

        $previousStatus = $ppmp->status;
        $ppmp->update([
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $this->audit->log('ppmp.submitted', $ppmp, ['status' => $previousStatus], [
            'status' => 'submitted',
            'revision_no' => $ppmp->revision_no,
            'is_resubmission' => $previousStatus === 'returned',
        ]);

        return back()->with('status', "{$ppmp->ppmp_no} submitted for Procurement Unit checking & validation.");
    }

    public function validatePpmp(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:validated,returned'],
            'remarks' => ['required_if:decision,returned', 'nullable', 'string', 'max:500'],
        ], [
            'remarks.required_if' => 'Remarks are mandatory when returning a PPMP for correction.',
        ]);

        $user = $request->user();
        $requiredPerm = $validated['decision'] === 'validated' ? 'ppmp.validate' : 'ppmp.return';
        if (! $user->hasPermission($requiredPerm)) {
            abort(403, 'You do not have permission to perform this PPMP validation action.');
        }

        if ($ppmp->prepared_by_user_id === $user->id) {
            return back()->withErrors(['ppmp' => 'Maker-Checker violation: you cannot validate your own submitted PPMP.']);
        }

        if ($ppmp->status !== 'submitted') {
            return back()->withErrors(['ppmp' => 'Only submitted PPMPs can undergo checking & validation.']);
        }

        DB::transaction(function () use ($user, $ppmp, $validated): void {
            $decision = $validated['decision'];
            $previousStatus = $ppmp->status;

            PpmpReview::create([
                'ppmp_id' => $ppmp->id,
                'revision_no' => $ppmp->revision_no,
                'reviewer_user_id' => $user->id,
                'stage' => 'checking_validation',
                'decision' => $decision,
                'remarks' => $validated['remarks'] ?? null,
                'reviewed_at' => now(),
            ]);

            $ppmp->update([
                'status' => $decision,
                'revision_no' => $decision === 'returned' ? $ppmp->revision_no + 1 : $ppmp->revision_no,
            ]);

            $this->audit->log('ppmp.'.$decision, $ppmp, ['status' => $previousStatus], [
                'status' => $decision,
                'revision_no' => $ppmp->fresh()->revision_no,
                'remarks' => $validated['remarks'] ?? null,
            ]);
        });

        return back()->with('status', $validated['decision'] === 'validated'
            ? "{$ppmp->ppmp_no} passed checking & validation and is ready for Approving Authority review."
            : "{$ppmp->ppmp_no} returned to Requesting Office for correction (Revision v{$ppmp->fresh()->revision_no}).");
    }

    public function approve(Request $request, Ppmp $ppmp): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'remarks' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ], [
            'remarks.required_if' => 'Remarks are mandatory when rejecting and returning a PPMP.',
        ]);

        $user = $request->user();
        $requiredPerm = $validated['decision'] === 'approved' ? 'ppmp.approve' : 'ppmp.reject';
        if (! $user->canApproveRecord($requiredPerm, $ppmp->prepared_by_user_id)) {
            return back()->withErrors([
                'approval' => 'Maker-Checker violation: you cannot approve or reject your own PPMP, or you lack the required approval authority.',
            ]);
        }

        // Strict sequence: Draft -> Submitted -> Checked/Validated -> Approved -> APP Consolidation
        if (! in_array($ppmp->status, ['validated', 'reviewed'], true)) {
            return back()->withErrors([
                'ppmp' => 'Strict workflow rule: PPMP must pass Procurement Unit checking & validation before it can be approved.',
            ]);
        }

        DB::transaction(function () use ($user, $ppmp, $validated, $requiredPerm): void {
            $decision = $validated['decision'];
            $previousStatus = $ppmp->status;

            PpmpReview::create([
                'ppmp_id' => $ppmp->id,
                'revision_no' => $ppmp->revision_no,
                'reviewer_user_id' => $user->id,
                'stage' => 'approval',
                'decision' => $decision,
                'remarks' => $validated['remarks'] ?? null,
                'reviewed_at' => now(),
            ]);

            $this->approvals->recordDecision(
                $ppmp,
                $user,
                $requiredPerm,
                $decision,
                $ppmp->prepared_by_user_id,
                $validated['remarks'] ?? null
            );

            $ppmp->update([
                'status' => $decision === 'approved' ? 'approved' : 'returned',
                'revision_no' => $decision === 'rejected' ? $ppmp->revision_no + 1 : $ppmp->revision_no,
                'approved_by_user_id' => $decision === 'approved' ? $user->id : null,
                'approved_at' => $decision === 'approved' ? now() : null,
            ]);

            $this->audit->log('ppmp.'.$decision, $ppmp, ['status' => $previousStatus], [
                'status' => $ppmp->fresh()->status,
                'remarks' => $validated['remarks'] ?? null,
            ]);
        });

        return back()->with('status', $validated['decision'] === 'approved'
            ? "{$ppmp->ppmp_no} approved and eligible for APP consolidation."
            : "{$ppmp->ppmp_no} rejected and returned to the Requesting Office (Revision v{$ppmp->fresh()->revision_no}).");
    }

    /**
     * Resolve and validate Q1–Q4 quantities against the annual quantity.
     * Defaults all quantity to Q1 only when no quarterly fields were submitted.
     *
     * @return array{q1_qty: int, q2_qty: int, q3_qty: int, q4_qty: int}
     */
    private function resolveAndValidateQuarterlySchedule(Request $request, int $annualQuantity): array
    {
        $rawFields = [
            'q1_qty' => $request->input('q1_qty'),
            'q2_qty' => $request->input('q2_qty'),
            'q3_qty' => $request->input('q3_qty'),
            'q4_qty' => $request->input('q4_qty'),
        ];

        $hasAnyQuarterInput = collect($rawFields)->contains(
            fn (mixed $value) => $value !== null && $value !== ''
        );

        if (! $hasAnyQuarterInput) {
            return [
                'q1_qty' => $annualQuantity,
                'q2_qty' => 0,
                'q3_qty' => 0,
                'q4_qty' => 0,
            ];
        }

        $q1 = (int) ($rawFields['q1_qty'] ?? 0);
        $q2 = (int) ($rawFields['q2_qty'] ?? 0);
        $q3 = (int) ($rawFields['q3_qty'] ?? 0);
        $q4 = (int) ($rawFields['q4_qty'] ?? 0);

        $sum = $q1 + $q2 + $q3 + $q4;
        if ($sum !== $annualQuantity) {
            throw ValidationException::withMessages([
                'q1_qty' => "Quarterly quantities (Q1: {$q1} + Q2: {$q2} + Q3: {$q3} + Q4: {$q4} = {$sum}) must equal the annual quantity ({$annualQuantity}).",
            ]);
        }

        return [
            'q1_qty' => $q1,
            'q2_qty' => $q2,
            'q3_qty' => $q3,
            'q4_qty' => $q4,
        ];
    }

    private function authorizeUnitScope(User $user, Ppmp $ppmp): void
    {
        if (
            $user->role?->slug === 'requesting_office'
            && $user->employee?->organizational_unit_id
            && (int) $ppmp->organizational_unit_id !== (int) $user->employee->organizational_unit_id
        ) {
            abort(403, 'You may only access PPMP records belonging to your assigned organizational unit.');
        }
    }
}
