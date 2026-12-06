<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\AppPpmpLink;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\ProcurementStatusLog;
use App\Models\SystemSetting;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use App\Services\ProcurementAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProcurementRequestController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit,
        private readonly ApprovalService $approvals,
        private readonly ProcurementAllocationService $allocations
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $restrictedUnitId = ($user->role?->slug === 'requesting_office' && $user->employee?->organizational_unit_id)
            ? (int) $user->employee->organizational_unit_id
            : null;

        $prQuery = ProcurementRequest::with([
            'organizationalUnit',
            'requestedBy',
            'approvedBy',
            'ppmp',
            'app',
            'items',
            'statusLogs.recordedBy',
            'purchaseOrders',
        ])->latest('id');

        if ($restrictedUnitId !== null) {
            $prQuery->where('organizational_unit_id', $restrictedUnitId);
        }

        $prs = $prQuery->paginate(10);

        $linksQuery = AppPpmpLink::with(['app', 'appItem', 'ppmpItem.ppmp.organizationalUnit'])
            ->whereHas('app', fn ($q) => $q->whereIn('status', ['approved', 'published']))
            ->whereHas('ppmpItem.ppmp', function ($q) use ($restrictedUnitId) {
                $q->whereIn('status', ['approved', 'consolidated']);
                if ($restrictedUnitId !== null) {
                    $q->where('organizational_unit_id', $restrictedUnitId);
                }
            });

        $availableLinks = $linksQuery->get();
        $linkSummaries = $this->allocations->summarizeLinks($availableLinks);

        $fiscalYear = (int) SystemSetting::getValue('current_fiscal_year', 2026);
        $unitIds = $availableLinks
            ->map(fn (AppPpmpLink $l) => $l->ppmpItem?->ppmp?->organizational_unit_id)
            ->filter()
            ->unique()
            ->values();

        if ($restrictedUnitId !== null && ! $unitIds->contains($restrictedUnitId)) {
            $unitIds->push($restrictedUnitId);
        }

        $unitBudgetSummaries = [];
        foreach ($unitIds as $unitId) {
            $budget = $this->allocations->getUnitBudgetSummary((int) $unitId, $fiscalYear);
            if ($budget['has_allocation']) {
                $unitBudgetSummaries[(int) $unitId] = $budget;
            }
        }

        $hasAllocationInconsistencies = collect($linkSummaries)->contains(fn (array $s) => $s['has_inconsistency']);

        return view('procurement.prs.index', compact(
            'prs',
            'availableLinks',
            'linkSummaries',
            'unitBudgetSummaries',
            'fiscalYear',
            'hasAllocationInconsistencies'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'app_ppmp_link_id' => ['required', 'exists:app_ppmp_links,id'],
            'quantity_requested' => ['required', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:500'],
        ]);

        $user = $request->user();
        $link = AppPpmpLink::with(['app', 'appItem', 'ppmpItem.ppmp'])->findOrFail($validated['app_ppmp_link_id']);

        if (! in_array($link->app?->status, ['approved', 'published'], true)) {
            return back()->withErrors([
                'app_ppmp_link_id' => 'Procurement Requests can only reference an approved Annual Procurement Plan (APP).',
            ])->withInput();
        }

        if (! in_array($link->ppmpItem?->ppmp?->status, ['approved', 'consolidated'], true)) {
            return back()->withErrors([
                'app_ppmp_link_id' => 'The linked PPMP is not approved for procurement.',
            ])->withInput();
        }

        $allocationUnitId = (int) $link->ppmpItem->ppmp->organizational_unit_id;
        if (
            $user->role?->slug === 'requesting_office'
            && $user->employee?->organizational_unit_id
            && $allocationUnitId !== (int) $user->employee->organizational_unit_id
        ) {
            abort(403, 'Office allocation violation: you cannot consume another office\'s approved PPMP/APP allocation.');
        }

        $pr = DB::transaction(function () use ($user, $validated, $link, $allocationUnitId): ProcurementRequest {
            $fiscalYear = (int) $link->app->fiscal_year;
            $qty = (int) $validated['quantity_requested'];
            $unitCost = (float) $link->ppmpItem->estimated_unit_cost;
            $total = round($qty * $unitCost, 2);

            // Lock PPMP item and office budget rows to prevent concurrent over-commitment
            $this->allocations->lockAllocationRows((int) $link->ppmp_item_id, $allocationUnitId, $fiscalYear);

            $summary = $this->allocations->getLinkAllocationSummary($link);
            if ($qty > $summary['remaining_quantity']) {
                throw ValidationException::withMessages([
                    'quantity_requested' => "Requested quantity ({$qty} {$link->ppmpItem->unit_of_measure}) exceeds remaining available PPMP/APP allocation ({$summary['remaining_quantity']} remaining out of {$summary['approved_quantity']} approved; {$summary['committed_quantity']} already committed).",
                ]);
            }

            $budget = $this->allocations->getUnitBudgetSummary($allocationUnitId, $fiscalYear);
            if ($budget['has_allocation'] && $total > $budget['remaining_budget']) {
                throw ValidationException::withMessages([
                    'quantity_requested' => 'Estimated request amount (PHP '.number_format($total, 2).') exceeds remaining office budget allocation balance (PHP '.number_format($budget['remaining_budget'], 2).').',
                ]);
            }

            $prNo = $this->numbers->generate('procurement_requests', 'pr_no', 'PR', $fiscalYear);

            $pr = ProcurementRequest::create([
                'pr_no' => $prNo,
                'fiscal_year' => $fiscalYear,
                'organizational_unit_id' => $allocationUnitId,
                'requested_by_user_id' => $user->id,
                'ppmp_id' => $link->ppmpItem->ppmp_id,
                'app_id' => $link->app_id,
                'purpose' => $validated['purpose'],
                'status' => 'submitted',
                'total_estimated_cost' => $total,
                'submitted_at' => now(),
            ]);

            ProcurementRequestItem::create([
                'procurement_request_id' => $pr->id,
                'ppmp_item_id' => $link->ppmp_item_id,
                'app_item_id' => $link->app_item_id,
                'catalog_item_id' => $link->ppmpItem->catalog_item_id,
                'item_description' => $link->ppmpItem->item_description,
                'unit_of_measure' => $link->ppmpItem->unit_of_measure,
                'quantity_requested' => $qty,
                'estimated_unit_cost' => $unitCost,
                'estimated_total_cost' => $total,
            ]);

            ProcurementStatusLog::create([
                'procurement_request_id' => $pr->id,
                'status_from' => 'draft',
                'status_to' => 'submitted',
                'stage' => 'pr_submitted',
                'remarks' => 'Submitted linked strictly to '.$link->ppmpItem->ppmp->ppmp_no.' & '.$link->app->app_no." (Reserved {$qty} {$link->ppmpItem->unit_of_measure}).",
                'recorded_by_user_id' => $user->id,
                'recorded_at' => now(),
            ]);

            $this->audit->log('pr.created', $pr, null, [
                'pr_no' => $prNo,
                'quantity_requested' => $qty,
                'remaining_after' => max(0, $summary['remaining_quantity'] - $qty),
            ]);

            return $pr;
        });

        return back()->with('status', "Procurement Request {$pr->pr_no} submitted and quantity reserved.");
    }

    public function approve(Request $request, ProcurementRequest $pr): RedirectResponse
    {
        if (! $request->user()->canApproveRecord('pr.approve', $pr->requested_by_user_id)) {
            return back()->withErrors(['approval' => 'Maker-Checker violation: you cannot approve your own Procurement Request.']);
        }

        if (! in_array($pr->status, ['submitted', 'under_review'], true)) {
            return back()->withErrors(['pr' => 'Only submitted Procurement Requests can be approved.']);
        }

        DB::transaction(function () use ($request, $pr): void {
            $pr->load('items');

            foreach ($pr->items as $item) {
                $link = AppPpmpLink::where('ppmp_item_id', $item->ppmp_item_id)
                    ->where('app_id', $pr->app_id)
                    ->first();

                if ($link) {
                    $this->allocations->lockAllocationRows((int) $item->ppmp_item_id, (int) $pr->organizational_unit_id, (int) $pr->fiscal_year);
                    $summary = $this->allocations->getLinkAllocationSummary($link, $pr->id);
                    if ((int) $item->quantity_requested > $summary['remaining_quantity']) {
                        throw ValidationException::withMessages([
                            'pr' => "Cannot approve {$pr->pr_no}: requested quantity ({$item->quantity_requested}) exceeds remaining approved PPMP/APP balance ({$summary['remaining_quantity']}).",
                        ]);
                    }
                }
            }

            $budget = $this->allocations->getUnitBudgetSummary((int) $pr->organizational_unit_id, (int) $pr->fiscal_year, $pr->id);
            if ($budget['has_allocation'] && (float) $pr->total_estimated_cost > $budget['remaining_budget']) {
                throw ValidationException::withMessages([
                    'pr' => "Cannot approve {$pr->pr_no}: estimated amount exceeds remaining office budget balance (PHP ".number_format($budget['remaining_budget'], 2).').',
                ]);
            }

            $previous = $pr->status;
            $this->approvals->recordDecision(
                $pr,
                $request->user(),
                'pr.approve',
                'approved',
                $pr->requested_by_user_id,
                $request->input('remarks')
            );

            $pr->update([
                'status' => 'approved',
                'approved_by_user_id' => $request->user()->id,
                'approved_at' => now(),
            ]);

            ProcurementStatusLog::create([
                'procurement_request_id' => $pr->id,
                'status_from' => $previous,
                'status_to' => 'approved',
                'stage' => 'bac_review',
                'remarks' => $request->input('remarks') ?: 'Approved by Approving Authority and endorsed to BAC (reservation maintained without double deduction).',
                'recorded_by_user_id' => $request->user()->id,
                'recorded_at' => now(),
            ]);

            $this->audit->log('pr.approved', $pr, ['status' => $previous], ['status' => 'approved']);
        });

        return back()->with('status', "{$pr->pr_no} approved for BAC processing & Purchase Order.");
    }

    public function reject(Request $request, ProcurementRequest $pr): RedirectResponse
    {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ], [
            'remarks.required' => 'Rejection remarks are required.',
        ]);

        if (! $request->user()->canApproveRecord('pr.reject', $pr->requested_by_user_id)) {
            return back()->withErrors(['approval' => 'Maker-Checker violation: you cannot reject your own Procurement Request or lack rejection authority.']);
        }

        if (! in_array($pr->status, ['submitted', 'under_review'], true)) {
            return back()->withErrors(['pr' => 'Only submitted Procurement Requests can be rejected.']);
        }

        if ($pr->purchaseOrders()->whereIn('status', ProcurementAllocationService::ACTIVE_PO_STATUSES)->exists()) {
            return back()->withErrors(['pr' => 'Cannot reject a Procurement Request that already has an active Purchase Order.']);
        }

        DB::transaction(function () use ($request, $pr, $validated): void {
            $previous = $pr->status;
            $this->approvals->recordDecision(
                $pr,
                $request->user(),
                'pr.reject',
                'rejected',
                $pr->requested_by_user_id,
                $validated['remarks']
            );

            $pr->update(['status' => 'rejected']);

            ProcurementStatusLog::create([
                'procurement_request_id' => $pr->id,
                'status_from' => $previous,
                'status_to' => 'rejected',
                'stage' => 'pr_rejected',
                'remarks' => 'Rejected — reserved PPMP/APP quantity & budget released. Reason: '.$validated['remarks'],
                'recorded_by_user_id' => $request->user()->id,
                'recorded_at' => now(),
            ]);

            $this->audit->log('pr.rejected', $pr, ['status' => $previous], [
                'status' => 'rejected',
                'remarks' => $validated['remarks'],
            ]);
        });

        return back()->with('status', "{$pr->pr_no} rejected and reserved allocation released.");
    }

    public function cancel(Request $request, ProcurementRequest $pr): RedirectResponse
    {
        $validated = $request->validate([
            'remarks' => ['required', 'string', 'max:500'],
        ], [
            'remarks.required' => 'Cancellation remarks are required.',
        ]);

        $user = $request->user();
        if (
            $user->role?->slug === 'requesting_office'
            && $user->employee?->organizational_unit_id
            && (int) $pr->organizational_unit_id !== (int) $user->employee->organizational_unit_id
        ) {
            abort(403, 'You may only cancel Procurement Requests belonging to your assigned organizational unit.');
        }

        if (! in_array($pr->status, ['draft', 'submitted', 'under_review', 'approved', 'bac_processing'], true)) {
            return back()->withErrors(['pr' => 'This Procurement Request cannot be cancelled in its current status.']);
        }

        if ($pr->purchaseOrders()->whereIn('status', ProcurementAllocationService::ACTIVE_PO_STATUSES)->exists()) {
            return back()->withErrors(['pr' => 'Cannot cancel a Procurement Request that already has an active Purchase Order.']);
        }

        DB::transaction(function () use ($user, $pr, $validated): void {
            $previous = $pr->status;
            $pr->update(['status' => 'cancelled']);

            ProcurementStatusLog::create([
                'procurement_request_id' => $pr->id,
                'status_from' => $previous,
                'status_to' => 'cancelled',
                'stage' => 'pr_cancelled',
                'remarks' => 'Cancelled — reserved PPMP/APP quantity & budget released. Reason: '.$validated['remarks'],
                'recorded_by_user_id' => $user->id,
                'recorded_at' => now(),
            ]);

            $this->audit->log('pr.cancelled', $pr, ['status' => $previous], [
                'status' => 'cancelled',
                'remarks' => $validated['remarks'],
            ]);
        });

        return back()->with('status', "{$pr->pr_no} cancelled and reserved allocation released.");
    }

    public function logMilestone(Request $request, ProcurementRequest $pr): RedirectResponse
    {
        $validated = $request->validate([
            'stage' => ['required', 'in:bac_review,philgeps_posted,bid_evaluation,noa_issued'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if (! in_array($pr->status, ['approved', 'bac_processing'], true)) {
            return back()->withErrors(['pr' => 'BAC milestones can only be logged for approved or active BAC-processing Procurement Requests.']);
        }

        $previous = $pr->status;
        $pr->update(['status' => 'bac_processing']);

        ProcurementStatusLog::create([
            'procurement_request_id' => $pr->id,
            'status_from' => $previous,
            'status_to' => 'bac_processing',
            'stage' => $validated['stage'],
            'remarks' => $validated['remarks'] ?? 'Milestone updated by Procurement / BAC.',
            'recorded_by_user_id' => $request->user()->id,
            'recorded_at' => now(),
        ]);

        $this->audit->log('pr.milestone_logged', $pr, null, ['stage' => $validated['stage']]);

        return back()->with('status', "BAC milestone logged for {$pr->pr_no}.");
    }
}
