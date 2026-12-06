<?php

namespace App\Http\Controllers\Property;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\InspectionAcceptanceReport;
use App\Models\InventoryStock;
use App\Models\Property;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\SystemSetting;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeliveryIarController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit
    ) {}

    public function index(): View
    {
        $deliveries = Delivery::with(['purchaseOrder', 'receivedBy', 'items.purchaseOrderItem', 'iar'])
            ->latest('id')
            ->get();

        $openPos = PurchaseOrder::with('items')
            ->whereIn('status', ['issued', 'partially_delivered'])
            ->latest('id')
            ->get();

        $stocks = InventoryStock::with('catalogItem')->orderByDesc('updated_at')->get();
        $movements = StockMovement::with(['catalogItem', 'performedBy'])->latest('created_at')->limit(15)->get();
        $properties = Property::with(['catalogItem', 'currentUnit', 'currentEmployee', 'iar'])->latest('id')->get();

        return view('property.deliveries.index', compact('deliveries', 'openPos', 'stocks', 'movements', 'properties'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'purchase_order_id' => ['required', 'exists:purchase_orders,id'],
            'delivery_receipt_no' => ['required', 'string', 'max:100'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'delivery_date' => ['required', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'delivered_quantities' => ['nullable', 'array'],
            'delivered_quantities.*' => ['nullable', 'integer', 'min:0'],
        ]);

        $po = PurchaseOrder::with('items.catalogItem')->findOrFail($validated['purchase_order_id']);

        if (! in_array($po->status, ['issued', 'partially_delivered'], true)) {
            return back()->withErrors([
                'purchase_order_id' => 'Deliveries can only be recorded for issued or partially delivered Purchase Orders.',
            ])->withInput();
        }

        $threshold = (float) SystemSetting::getValue('capitalization_threshold_php', 50000);

        $delivery = DB::transaction(function () use ($request, $validated, $po, $threshold): Delivery {
            $deliveryNo = $this->numbers->generate('deliveries', 'delivery_no', 'DEL');
            $iarNo = $this->numbers->generate('inspection_acceptance_reports', 'iar_no', 'IAR');

            $delivery = Delivery::create([
                'delivery_no' => $deliveryNo,
                'purchase_order_id' => $po->id,
                'delivery_receipt_no' => $validated['delivery_receipt_no'],
                'invoice_no' => $validated['invoice_no'] ?? null,
                'delivery_date' => $validated['delivery_date'],
                'received_by_user_id' => $request->user()->id,
                'status' => 'received_pending_inspection',
                'remarks' => $validated['remarks'] ?? null,
            ]);

            $recordedCount = 0;
            foreach ($po->items as $poItem) {
                $remaining = max(0, (int) $poItem->quantity_ordered - (int) $poItem->quantity_accepted);
                if ($remaining === 0) {
                    continue;
                }

                $qtyDelivered = array_key_exists($poItem->id, $validated['delivered_quantities'] ?? [])
                    ? (int) $validated['delivered_quantities'][$poItem->id]
                    : $remaining;

                if ($qtyDelivered <= 0) {
                    continue;
                }

                if ($qtyDelivered > $remaining) {
                    throw ValidationException::withMessages([
                        'delivered_quantities' => "Delivered quantity ({$qtyDelivered}) for {$poItem->item_description} exceeds remaining undelivered PO balance ({$remaining}).",
                    ]);
                }

                $isConsumable = $poItem->catalogItem?->item_type === CatalogItem::TYPE_CONSUMABLE;
                $classification = $isConsumable
                    ? CatalogItem::TYPE_CONSUMABLE
                    : ((float) $poItem->unit_cost >= $threshold ? CatalogItem::TYPE_PPE : CatalogItem::TYPE_SEMI_EXPENDABLE);

                DeliveryItem::create([
                    'delivery_id' => $delivery->id,
                    'purchase_order_item_id' => $poItem->id,
                    'catalog_item_id' => $poItem->catalog_item_id,
                    'quantity_delivered' => $qtyDelivered,
                    'item_classification' => $classification,
                ]);
                $recordedCount++;
            }

            if ($recordedCount === 0) {
                throw ValidationException::withMessages([
                    'purchase_order_id' => 'No remaining undelivered quantities found on this Purchase Order.',
                ]);
            }

            InspectionAcceptanceReport::create([
                'iar_no' => $iarNo,
                'delivery_id' => $delivery->id,
                'purchase_order_id' => $po->id,
                'status' => 'draft',
            ]);

            $this->audit->log('delivery.recorded', $delivery, null, ['delivery_no' => $deliveryNo, 'iar_no' => $iarNo]);

            return $delivery;
        });

        return back()->with('status', "Delivery {$delivery->delivery_no} recorded with draft IAR awaiting inspection & acceptance.");
    }

    public function acceptIar(Request $request, InspectionAcceptanceReport $iar): RedirectResponse
    {
        if ($iar->status === 'accepted') {
            return back()->withErrors(['iar' => 'This IAR has already been accepted and posted to inventory.']);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:accepted,rejected'],
            'inspection_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $iar->load(['delivery.items.purchaseOrderItem', 'purchaseOrder']);

        DB::transaction(function () use ($request, $iar, $validated): void {
            if ($validated['decision'] === 'rejected') {
                foreach ($iar->delivery->items as $dItem) {
                    $dItem->update([
                        'quantity_accepted' => 0,
                        'quantity_rejected' => $dItem->quantity_delivered,
                        'rejection_reason' => $validated['inspection_remarks'] ?? 'Failed quality inspection',
                    ]);
                }

                $iar->update([
                    'inspection_date' => now()->toDateString(),
                    'inspected_by_user_id' => $request->user()->id,
                    'inspection_result' => 'rejected',
                    'inspection_remarks' => $validated['inspection_remarks'] ?? 'Rejected during inspection',
                    'status' => 'rejected',
                ]);
                $iar->delivery->update(['status' => 'rejected']);
                $this->audit->log('iar.rejected', $iar, null, ['status' => 'rejected']);

                return;
            }

            foreach ($iar->delivery->items as $dItem) {
                $qty = $dItem->quantity_delivered;
                $dItem->update(['quantity_accepted' => $qty, 'quantity_rejected' => 0]);

                $poItem = $dItem->purchaseOrderItem;
                $poItem->increment('quantity_delivered', $qty);
                $poItem->increment('quantity_accepted', $qty);

                if ($dItem->item_classification === CatalogItem::TYPE_CONSUMABLE && $dItem->catalog_item_id) {
                    $stock = InventoryStock::firstOrCreate(
                        ['catalog_item_id' => $dItem->catalog_item_id],
                        ['quantity_on_hand' => 0, 'reorder_level' => 10, 'storage_location' => 'Main Supply Room']
                    );
                    $stock->increment('quantity_on_hand', $qty);
                    $stock->update(['last_updated_at' => now()]);

                    StockMovement::create([
                        'catalog_item_id' => $dItem->catalog_item_id,
                        'movement_type' => 'iar_receipt',
                        'quantity_change' => $qty,
                        'balance_after' => $stock->fresh()->quantity_on_hand,
                        'reference_type' => InspectionAcceptanceReport::class,
                        'reference_id' => $iar->id,
                        'performed_by_user_id' => $request->user()->id,
                        'remarks' => "Accepted via {$iar->iar_no}",
                    ]);
                } else {
                    $prefix = $dItem->item_classification === CatalogItem::TYPE_PPE ? 'WPPRMS-PPE' : 'WPPRMS-SEMI';
                    for ($i = 0; $i < $qty; $i++) {
                        $propNo = $this->numbers->generate('properties', 'property_no', $prefix);
                        Property::create([
                            'property_no' => $propNo,
                            'serial_no' => 'SN-'.strtoupper(substr(md5($propNo.$i.now()), 0, 8)),
                            'catalog_item_id' => $dItem->catalog_item_id,
                            'delivery_item_id' => $dItem->id,
                            'iar_id' => $iar->id,
                            'purchase_order_item_id' => $poItem->id,
                            'item_classification' => $dItem->item_classification,
                            'description' => $poItem->item_description,
                            'acquisition_cost' => $poItem->unit_cost,
                            'acquisition_date' => now()->toDateString(),
                            'condition' => 'serviceable',
                            'status' => 'in_stock',
                        ]);
                    }
                }
            }

            $iar->update([
                'inspection_date' => now()->toDateString(),
                'inspected_by_user_id' => $request->user()->id,
                'inspection_result' => 'complete',
                'inspection_remarks' => $validated['inspection_remarks'] ?? 'Verified complete and in good order.',
                'acceptance_date' => now()->toDateString(),
                'accepted_by_user_id' => $request->user()->id,
                'status' => 'accepted',
            ]);
            $iar->delivery->update(['status' => 'accepted']);

            $po = $iar->purchaseOrder()->with('items', 'procurementRequest.items')->first();
            if ($po) {
                $allItemsAccepted = $po->items->every(
                    fn ($pi) => (int) $pi->quantity_accepted >= (int) $pi->quantity_ordered
                );
                $po->update(['status' => $allItemsAccepted ? 'fully_delivered' : 'partially_delivered']);

                if ($po->procurementRequest) {
                    $pr = $po->procurementRequest;
                    $prFullyDelivered = $allItemsAccepted && $pr->items->every(function ($prItem) {
                        $acceptedForPrItem = PurchaseOrderItem::where('procurement_request_item_id', $prItem->id)
                            ->whereHas('purchaseOrder', fn ($q) => $q->whereNotIn('status', ['cancelled']))
                            ->sum('quantity_accepted');

                        return (int) $acceptedForPrItem >= (int) $prItem->quantity_requested;
                    });

                    $pr->update(['status' => $prFullyDelivered ? 'completed' : 'partially_delivered']);
                }
            }

            $this->audit->log('iar.accepted', $iar, null, ['iar_no' => $iar->iar_no]);
        });

        return back()->with('status', $validated['decision'] === 'accepted'
            ? "{$iar->iar_no} accepted! Items posted to Consumable Stock & Property Registry."
            : "{$iar->iar_no} marked Rejected — zero items posted to inventory.");
    }
}
