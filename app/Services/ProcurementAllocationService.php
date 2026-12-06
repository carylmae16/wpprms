<?php

namespace App\Services;

use App\Models\AppPpmpLink;
use App\Models\BudgetAllocation;
use App\Models\DeliveryItem;
use App\Models\PpmpItem;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\PurchaseOrderItem;
use Illuminate\Support\Collection;

class ProcurementAllocationService
{
    /**
     * PR statuses that actively reserve approved PPMP/APP quantities and budget.
     * Because committed quantities are aggregated once per PR across all reserving
     * statuses, moving a PR from submitted -> approved -> bac_processing -> po_issued
     * never causes duplicate deductions.
     *
     * @var list<string>
     */
    public const RESERVING_PR_STATUSES = [
        'submitted',
        'under_review',
        'approved',
        'bac_processing',
        'po_issued',
        'partially_delivered',
        'completed',
    ];

    /**
     * Terminal PR statuses that release reserved quantities and budget.
     *
     * @var list<string>
     */
    public const RELEASING_PR_STATUSES = [
        'cancelled',
        'rejected',
    ];

    /**
     * PO statuses considered active (non-cancelled).
     *
     * @var list<string>
     */
    public const ACTIVE_PO_STATUSES = [
        'draft',
        'pending_exception_approval',
        'issued',
        'partially_delivered',
        'fully_delivered',
        'completed',
    ];

    /**
     * Calculate approved, committed, ordered, delivered, cancelled, and remaining
     * quantities for a specific office-level APP-PPMP allocation link.
     *
     * @return array{
     *     approved_quantity: int,
     *     committed_quantity: int,
     *     approved_pr_quantity: int,
     *     ordered_quantity: int,
     *     delivered_quantity: int,
     *     cancelled_quantity: int,
     *     remaining_quantity: int,
     *     has_inconsistency: bool
     * }
     */
    public function getLinkAllocationSummary(AppPpmpLink $link, ?int $excludePrId = null): array
    {
        $approvedQty = (int) $link->consolidated_quantity;

        $baseQuery = ProcurementRequestItem::query()
            ->where('ppmp_item_id', $link->ppmp_item_id)
            ->when($excludePrId !== null, fn ($q) => $q->where('procurement_request_id', '!=', $excludePrId));

        $committedQty = (int) (clone $baseQuery)
            ->whereHas('procurementRequest', fn ($q) => $q->whereIn('status', self::RESERVING_PR_STATUSES))
            ->sum('quantity_requested');

        $approvedPrQty = (int) (clone $baseQuery)
            ->whereHas('procurementRequest', fn ($q) => $q->whereIn('status', [
                'approved',
                'bac_processing',
                'po_issued',
                'partially_delivered',
                'completed',
            ]))
            ->sum('quantity_requested');

        $cancelledQty = (int) (clone $baseQuery)
            ->whereHas('procurementRequest', fn ($q) => $q->whereIn('status', self::RELEASING_PR_STATUSES))
            ->sum('quantity_requested');

        $prItemIds = ProcurementRequestItem::query()
            ->where('ppmp_item_id', $link->ppmp_item_id)
            ->whereHas('procurementRequest', fn ($q) => $q->whereIn('status', self::RESERVING_PR_STATUSES))
            ->pluck('id');

        $orderedQty = 0;
        $deliveredQty = 0;

        if ($prItemIds->isNotEmpty()) {
            $activePoItemIds = PurchaseOrderItem::query()
                ->whereIn('procurement_request_item_id', $prItemIds)
                ->whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', self::ACTIVE_PO_STATUSES))
                ->pluck('id');

            $orderedQty = (int) PurchaseOrderItem::query()
                ->whereIn('id', $activePoItemIds)
                ->sum('quantity_ordered');

            if ($activePoItemIds->isNotEmpty()) {
                $deliveredQty = (int) DeliveryItem::query()
                    ->whereIn('purchase_order_item_id', $activePoItemIds)
                    ->whereHas('delivery', fn ($q) => $q->whereIn('status', ['accepted', 'partially_accepted', 'recorded']))
                    ->sum('quantity_accepted');
            }
        }

        return [
            'approved_quantity' => $approvedQty,
            'committed_quantity' => $committedQty,
            'approved_pr_quantity' => $approvedPrQty,
            'ordered_quantity' => $orderedQty,
            'delivered_quantity' => $deliveredQty,
            'cancelled_quantity' => $cancelledQty,
            'remaining_quantity' => max(0, $approvedQty - $committedQty),
            'has_inconsistency' => $committedQty > $approvedQty,
        ];
    }

    /**
     * Calculate remaining orderable quantity on a single Procurement Request line item
     * to support partial Purchase Orders cleanly without over-ordering.
     *
     * @return array{requested_quantity: int, ordered_quantity: int, remaining_orderable_quantity: int}
     */
    public function getPrItemOrderableSummary(ProcurementRequestItem $prItem, ?int $excludePoId = null): array
    {
        $requested = (int) $prItem->quantity_requested;

        $ordered = (int) PurchaseOrderItem::query()
            ->where('procurement_request_item_id', $prItem->id)
            ->when($excludePoId !== null, fn ($q) => $q->where('purchase_order_id', '!=', $excludePoId))
            ->whereHas('purchaseOrder', fn ($q) => $q->whereIn('status', self::ACTIVE_PO_STATUSES))
            ->sum('quantity_ordered');

        return [
            'requested_quantity' => $requested,
            'ordered_quantity' => $ordered,
            'remaining_orderable_quantity' => max(0, $requested - $ordered),
        ];
    }

    /**
     * Calculate office-level budget allocation, committed spend, and remaining balance.
     * Prevents double counting when a PR transitions to a PO by counting actual PO totals
     * plus only the unordered portion of the PR estimate.
     *
     * @return array{
     *     has_allocation: bool,
     *     allocated_amount: float,
     *     committed_amount: float,
     *     remaining_budget: float,
     *     has_inconsistency: bool
     * }
     */
    public function getUnitBudgetSummary(
        int $organizationalUnitId,
        int $fiscalYear,
        ?int $excludePrId = null,
        ?int $excludePoId = null
    ): array {
        $allocated = (float) BudgetAllocation::query()
            ->where('organizational_unit_id', $organizationalUnitId)
            ->where('fiscal_year', $fiscalYear)
            ->sum('allocated_amount');

        if ($allocated <= 0.0) {
            return [
                'has_allocation' => false,
                'allocated_amount' => 0.0,
                'committed_amount' => 0.0,
                'remaining_budget' => 0.0,
                'has_inconsistency' => false,
            ];
        }

        $reservingPrs = ProcurementRequest::query()
            ->with([
                'items',
                'purchaseOrders' => fn ($q) => $q->whereIn('status', self::ACTIVE_PO_STATUSES)
                    ->when($excludePoId !== null, fn ($poQ) => $poQ->where('id', '!=', $excludePoId))
                    ->with('items'),
            ])
            ->where('organizational_unit_id', $organizationalUnitId)
            ->where('fiscal_year', $fiscalYear)
            ->whereIn('status', self::RESERVING_PR_STATUSES)
            ->when($excludePrId !== null, fn ($q) => $q->where('id', '!=', $excludePrId))
            ->get();

        $committed = 0.0;
        foreach ($reservingPrs as $pr) {
            if ($pr->purchaseOrders->isEmpty()) {
                $committed += (float) $pr->total_estimated_cost;

                continue;
            }

            // Sum actual PO totals for this PR
            $poTotal = (float) $pr->purchaseOrders->sum('total_amount');

            // Add estimated cost only for any still-unordered PR item quantities
            $orderedByPrItem = [];
            foreach ($pr->purchaseOrders as $po) {
                foreach ($po->items as $poItem) {
                    if ($poItem->procurement_request_item_id) {
                        $orderedByPrItem[$poItem->procurement_request_item_id] = ($orderedByPrItem[$poItem->procurement_request_item_id] ?? 0) + (int) $poItem->quantity_ordered;
                    }
                }
            }

            $unorderedEstimate = 0.0;
            foreach ($pr->items as $prItem) {
                $unorderedQty = max(0, (int) $prItem->quantity_requested - ($orderedByPrItem[$prItem->id] ?? 0));
                $unorderedEstimate += $unorderedQty * (float) $prItem->estimated_unit_cost;
            }

            $committed += $poTotal + $unorderedEstimate;
        }

        $committed = round($committed, 2);
        $remaining = round($allocated - $committed, 2);

        return [
            'has_allocation' => true,
            'allocated_amount' => round($allocated, 2),
            'committed_amount' => $committed,
            'remaining_budget' => max(0.0, $remaining),
            'has_inconsistency' => $committed > $allocated,
        ];
    }

    /**
     * Acquire row-level locks on the PPMP item and office budget allocations inside
     * an active database transaction to serialize concurrent PR/PO submissions.
     */
    public function lockAllocationRows(int $ppmpItemId, int $organizationalUnitId, int $fiscalYear): ?PpmpItem
    {
        BudgetAllocation::query()
            ->where('organizational_unit_id', $organizationalUnitId)
            ->where('fiscal_year', $fiscalYear)
            ->lockForUpdate()
            ->get();

        return PpmpItem::query()
            ->whereKey($ppmpItemId)
            ->lockForUpdate()
            ->first();
    }

    /**
     * Attach allocation summaries to a collection of AppPpmpLink models.
     *
     * @param  Collection<int, AppPpmpLink>  $links
     * @return array<int, array<string, int|bool>>
     */
    public function summarizeLinks(Collection $links): array
    {
        $summaries = [];
        foreach ($links as $link) {
            $summaries[$link->id] = $this->getLinkAllocationSummary($link);
        }

        return $summaries;
    }
}
