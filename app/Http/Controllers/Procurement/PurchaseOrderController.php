<?php

namespace App\Http\Controllers\Procurement;

use App\Http\Controllers\Controller;
use App\Models\ProcurementRequest;
use App\Models\ProcurementStatusLog;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Services\ApprovalService;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use App\Services\ProcurementAllocationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit,
        private readonly ApprovalService $approvals,
        private readonly ProcurementAllocationService $allocations
    ) {}

    public function index(): View
    {
        $purchaseOrders = PurchaseOrder::with([
            'procurementRequest.organizationalUnit',
            'items',
            'createdBy',
            'approvedBy',
            'exceptionApprovedBy',
            'deliveries',
        ])->latest('id')->paginate(10);

        $candidatePrs = ProcurementRequest::with(['organizationalUnit', 'items'])
            ->whereIn('status', ['approved', 'bac_processing', 'po_issued'])
            ->latest('id')
            ->get();

        $readyPrs = collect();
        $prItemsPayload = [];

        foreach ($candidatePrs as $pr) {
            $eligibleItems = [];
            foreach ($pr->items as $item) {
                $orderable = $this->allocations->getPrItemOrderableSummary($item);
                if ($orderable['remaining_orderable_quantity'] > 0) {
                    $eligibleItems[] = [
                        'id' => $item->id,
                        'description' => $item->item_description,
                        'uom' => $item->unit_of_measure,
                        'requested_qty' => $orderable['requested_quantity'],
                        'ordered_qty' => $orderable['ordered_quantity'],
                        'remaining_qty' => $orderable['remaining_orderable_quantity'],
                        'estimated_unit_cost' => (float) $item->estimated_unit_cost,
                    ];
                }
            }

            if ($eligibleItems !== []) {
                $readyPrs->push($pr);
                $prItemsPayload[$pr->id] = $eligibleItems;
            }
        }

        return view('procurement.pos.index', compact('purchaseOrders', 'readyPrs', 'prItemsPayload'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'procurement_request_id' => ['required', 'exists:procurement_requests,id'],
            'supplier_name' => ['required', 'string', 'max:255'],
            'supplier_tin' => ['nullable', 'string', 'max:50'],
            'award_reference_no' => ['required', 'string', 'max:100'],
            'award_date' => ['nullable', 'date'],
            'delivery_terms' => ['nullable', 'string', 'max:150'],
            'po_date' => ['required', 'date'],
            'awarded_unit_prices' => ['required', 'array', 'min:1'],
            'awarded_unit_prices.*' => ['required', 'numeric', 'min:0.01'],
            'quantities' => ['nullable', 'array'],
            'quantities.*' => ['nullable', 'integer', 'min:0'],
            'exceeds_estimate_justification' => ['nullable', 'string', 'max:1000'],
        ], [
            'award_reference_no.required' => 'An official award / supplier-selection reference (e.g., NOA or BAC Resolution No.) is required before finalizing a Purchase Order.',
            'awarded_unit_prices.required' => 'Actual awarded unit prices must be entered for each line item.',
        ]);

        $pr = ProcurementRequest::with('items')->findOrFail($validated['procurement_request_id']);

        if (! in_array($pr->status, ['approved', 'bac_processing', 'po_issued'], true)) {
            return back()->withErrors([
                'po' => 'Purchase Orders can only be issued for approved or BAC-processed Procurement Requests.',
            ])->withInput();
        }

        if ($pr->items->isEmpty()) {
            return back()->withErrors(['po' => 'Selected Procurement Request has no line items.']);
        }

        $po = DB::transaction(function () use ($request, $validated, $pr): PurchaseOrder {
            // Lock parent PR row and office budget rows to serialize concurrent PO awards
            ProcurementRequest::whereKey($pr->id)->lockForUpdate()->first();
            $firstPpmpItemId = $pr->items->first()?->ppmp_item_id;
            if ($firstPpmpItemId) {
                $this->allocations->lockAllocationRows((int) $firstPpmpItemId, (int) $pr->organizational_unit_id, (int) $pr->fiscal_year);
            }

            $linePayloads = [];
            $estimatedTotal = 0.0;
            $actualTotal = 0.0;

            foreach ($pr->items as $item) {
                $orderable = $this->allocations->getPrItemOrderableSummary($item);
                $remainingOrderable = $orderable['remaining_orderable_quantity'];
                if ($remainingOrderable <= 0) {
                    continue;
                }

                $qtyToOrder = array_key_exists($item->id, $validated['quantities'] ?? [])
                    ? (int) $validated['quantities'][$item->id]
                    : $remainingOrderable;

                if ($qtyToOrder <= 0) {
                    continue;
                }

                if ($qtyToOrder > $remainingOrderable) {
                    throw ValidationException::withMessages([
                        'quantities' => "Ordered quantity ({$qtyToOrder}) for {$item->item_description} exceeds remaining orderable PR quantity ({$remainingOrderable}).",
                    ]);
                }

                if (! array_key_exists($item->id, $validated['awarded_unit_prices'])) {
                    throw ValidationException::withMessages([
                        'awarded_unit_prices' => "Actual awarded unit price is required for {$item->item_description}.",
                    ]);
                }

                $estUnit = round((float) $item->estimated_unit_cost, 2);
                $estLine = round($qtyToOrder * $estUnit, 2);
                $awardedUnit = round((float) $validated['awarded_unit_prices'][$item->id], 2);
                $actualLine = round($qtyToOrder * $awardedUnit, 2);
                $lineVariance = round($estLine - $actualLine, 2);

                $linePayloads[] = [
                    'pr_item' => $item,
                    'qty' => $qtyToOrder,
                    'est_unit' => $estUnit,
                    'est_line' => $estLine,
                    'awarded_unit' => $awardedUnit,
                    'actual_line' => $actualLine,
                    'line_variance' => $lineVariance,
                ];

                $estimatedTotal += $estLine;
                $actualTotal += $actualLine;
            }

            if ($linePayloads === []) {
                throw ValidationException::withMessages([
                    'po' => 'No remaining orderable line items were selected for this Purchase Order.',
                ]);
            }

            $estimatedTotal = round($estimatedTotal, 2);
            $actualTotal = round($actualTotal, 2);
            $poVariance = round($estimatedTotal - $actualTotal, 2);

            // Validate against remaining office budget allocation (never allow silent budget overrun)
            $budget = $this->allocations->getUnitBudgetSummary((int) $pr->organizational_unit_id, (int) $pr->fiscal_year, $pr->id);
            $existingActivePosForPr = (float) $pr->purchaseOrders()
                ->whereIn('status', ProcurementAllocationService::ACTIVE_PO_STATUSES)
                ->sum('total_amount');

            if ($budget['has_allocation']) {
                $availableForThisPo = round($budget['remaining_budget'] - $existingActivePosForPr, 2);
                if ($actualTotal > $availableForThisPo) {
                    throw ValidationException::withMessages([
                        'awarded_unit_prices' => 'Actual awarded Purchase Order total (PHP '.number_format($actualTotal, 2).') exceeds remaining office budget allocation ceiling (PHP '.number_format(max(0.0, $availableForThisPo), 2).').',
                    ]);
                }
            }

            // If actual awarded total exceeds PR/ABC estimated amount, block automatic issuance
            // and require written justification + Approving Authority exception approval
            $exceedsEstimate = $actualTotal > $estimatedTotal;
            $justification = trim((string) ($validated['exceeds_estimate_justification'] ?? ''));

            if ($exceedsEstimate && $justification === '') {
                throw ValidationException::withMessages([
                    'exceeds_estimate_justification' => 'Actual awarded amount (PHP '.number_format($actualTotal, 2).') exceeds the estimated procurement amount / ABC (PHP '.number_format($estimatedTotal, 2).'). Provide written justification for Approving Authority exception review, or cancel and re-bid per RA 12009 rules.',
                ]);
            }

            $poStatus = $exceedsEstimate ? 'pending_exception_approval' : 'issued';
            $poNo = $this->numbers->generate('purchase_orders', 'po_no', 'PO', (int) $pr->fiscal_year);

            $po = PurchaseOrder::create([
                'po_no' => $poNo,
                'procurement_request_id' => $pr->id,
                'supplier_name' => $validated['supplier_name'],
                'supplier_tin' => $validated['supplier_tin'] ?? null,
                'award_reference_no' => $validated['award_reference_no'],
                'award_date' => $validated['award_date'] ?? $validated['po_date'],
                'po_date' => $validated['po_date'],
                'delivery_terms' => ($validated['delivery_terms'] ?? null) ?: '30 Calendar Days upon receipt',
                'estimated_total_amount' => $estimatedTotal,
                'total_amount' => $actualTotal,
                'price_variance' => $poVariance,
                'exceeds_estimate_justification' => $exceedsEstimate ? $justification : null,
                'status' => $poStatus,
                'created_by_user_id' => $request->user()->id,
            ]);

            foreach ($linePayloads as $line) {
                $prItem = $line['pr_item'];
                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'procurement_request_item_id' => $prItem->id,
                    'catalog_item_id' => $prItem->catalog_item_id,
                    'item_description' => $prItem->item_description,
                    'unit_of_measure' => $prItem->unit_of_measure,
                    'quantity_ordered' => $line['qty'],
                    'estimated_unit_cost' => $line['est_unit'],
                    'estimated_total_cost' => $line['est_line'],
                    'unit_cost' => $line['awarded_unit'],
                    'total_cost' => $line['actual_line'],
                    'price_variance' => $line['line_variance'],
                ]);
            }

            if ($poStatus === 'issued') {
                $previousPrStatus = $pr->status;
                $pr->update(['status' => 'po_issued']);
                ProcurementStatusLog::create([
                    'procurement_request_id' => $pr->id,
                    'status_from' => $previousPrStatus,
                    'status_to' => 'po_issued',
                    'stage' => 'po_issued',
                    'remarks' => "Awarded {$poNo} (Ref: {$validated['award_reference_no']}) to {$validated['supplier_name']}. Est: PHP ".number_format($estimatedTotal, 2).' vs Actual: PHP '.number_format($actualTotal, 2).'.',
                    'recorded_by_user_id' => $request->user()->id,
                    'recorded_at' => now(),
                ]);
            } else {
                ProcurementStatusLog::create([
                    'procurement_request_id' => $pr->id,
                    'status_from' => $pr->status,
                    'status_to' => $pr->status,
                    'stage' => 'noa_issued',
                    'remarks' => "Draft {$poNo} (Ref: {$validated['award_reference_no']}) exceeds estimate and is held pending Approving Authority exception approval.",
                    'recorded_by_user_id' => $request->user()->id,
                    'recorded_at' => now(),
                ]);
            }

            $this->audit->log('po.created', $po, null, [
                'po_no' => $poNo,
                'supplier' => $validated['supplier_name'],
                'award_reference_no' => $validated['award_reference_no'],
                'estimated_total_amount' => $estimatedTotal,
                'actual_total_amount' => $actualTotal,
                'price_variance' => $poVariance,
                'status' => $poStatus,
            ]);

            return $po;
        });

        if ($po->status === 'pending_exception_approval') {
            return back()->with('status', "Purchase Order {$po->po_no} recorded as Pending Exception Approval because the actual awarded total exceeds the estimated procurement amount.");
        }

        return back()->with('status', "Purchase Order {$po->po_no} issued with actual awarded prices and handed off to Version 2 Deliveries & IAR.");
    }

    public function approveException(Request $request, PurchaseOrder $po): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'remarks' => ['required_if:decision,rejected', 'nullable', 'string', 'max:500'],
        ], [
            'remarks.required_if' => 'Remarks are required when rejecting a Purchase Order price exception.',
        ]);

        if ($po->status !== 'pending_exception_approval') {
            return back()->withErrors(['po' => 'Only Purchase Orders pending exception approval can be reviewed here.']);
        }

        if (! $request->user()->canApproveRecord('po.approve', $po->created_by_user_id)) {
            return back()->withErrors([
                'approval' => 'Maker-Checker violation: you cannot approve a Purchase Order exception you prepared, or you lack approval authority.',
            ]);
        }

        DB::transaction(function () use ($request, $po, $validated): void {
            $pr = $po->procurementRequest;
            $decision = $validated['decision'];

            $this->approvals->recordDecision(
                $po,
                $request->user(),
                'po.approve',
                $decision,
                $po->created_by_user_id,
                $validated['remarks'] ?? null
            );

            if ($decision === 'approved') {
                // Re-verify office budget before finalizing issuance
                if ($pr) {
                    $budget = $this->allocations->getUnitBudgetSummary((int) $pr->organizational_unit_id, (int) $pr->fiscal_year, $pr->id, $po->id);
                    $otherPosTotal = (float) $pr->purchaseOrders()
                        ->where('id', '!=', $po->id)
                        ->whereIn('status', ProcurementAllocationService::ACTIVE_PO_STATUSES)
                        ->sum('total_amount');

                    if ($budget['has_allocation'] && (float) $po->total_amount > round($budget['remaining_budget'] - $otherPosTotal, 2)) {
                        throw ValidationException::withMessages([
                            'po' => 'Cannot authorize exception: actual awarded total exceeds remaining office budget allocation.',
                        ]);
                    }
                }

                $po->update([
                    'status' => 'issued',
                    'approved_by_user_id' => $request->user()->id,
                    'approved_at' => now(),
                    'exception_approved_by_user_id' => $request->user()->id,
                    'exception_approved_at' => now(),
                ]);

                if ($pr) {
                    $previousPrStatus = $pr->status;
                    $pr->update(['status' => 'po_issued']);
                    ProcurementStatusLog::create([
                        'procurement_request_id' => $pr->id,
                        'status_from' => $previousPrStatus,
                        'status_to' => 'po_issued',
                        'stage' => 'po_issued',
                        'remarks' => "Exception approved for {$po->po_no} by {$request->user()->name}; PO issued for V2 Delivery.",
                        'recorded_by_user_id' => $request->user()->id,
                        'recorded_at' => now(),
                    ]);
                }

                $this->audit->log('po.exception_approved', $po, ['status' => 'pending_exception_approval'], [
                    'status' => 'issued',
                    'remarks' => $validated['remarks'] ?? null,
                ]);
            } else {
                $po->update(['status' => 'cancelled']);

                if ($pr) {
                    ProcurementStatusLog::create([
                        'procurement_request_id' => $pr->id,
                        'status_from' => $pr->status,
                        'status_to' => $pr->status,
                        'stage' => 'bac_review',
                        'remarks' => "Price exception for {$po->po_no} rejected and PO cancelled. Reason: {$validated['remarks']}",
                        'recorded_by_user_id' => $request->user()->id,
                        'recorded_at' => now(),
                    ]);
                }

                $this->audit->log('po.exception_rejected', $po, ['status' => 'pending_exception_approval'], [
                    'status' => 'cancelled',
                    'remarks' => $validated['remarks'] ?? null,
                ]);
            }
        });

        return back()->with('status', $validated['decision'] === 'approved'
            ? "Price exception authorized — Purchase Order {$po->po_no} is now issued."
            : "Price exception rejected — Purchase Order {$po->po_no} cancelled.");
    }
}
