<?php

namespace App\Http\Controllers\Property;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\Employee;
use App\Models\InventoryStock;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\IssuanceRequest;
use App\Models\IssuanceRequestItem;
use App\Models\OrganizationalUnit;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\ReceiptAcknowledgment;
use App\Models\StockMovement;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IssuanceController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit
    ) {}

    public function index(): View
    {
        $requests = IssuanceRequest::with(['organizationalUnit', 'requestedBy', 'targetEmployee', 'items.catalogItem'])
            ->latest('id')
            ->get();

        $issuances = Issuance::with(['organizationalUnit', 'accountableEmployee', 'issuedBy', 'items.catalogItem', 'items.property', 'acknowledgment'])
            ->latest('id')
            ->get();

        $assignments = PropertyAssignment::with(['property', 'organizationalUnit', 'accountableEmployee'])
            ->latest('assigned_at')
            ->limit(25)
            ->get();

        $inStockProperties = Property::where('status', 'in_stock')->orderBy('property_no')->get();
        $issuedProperties = Property::with(['currentUnit', 'currentEmployee'])->where('status', 'issued')->orderBy('property_no')->get();
        $consumableStocks = InventoryStock::with('catalogItem')->where('quantity_on_hand', '>', 0)->get();
        $units = OrganizationalUnit::where('is_active', true)->orderBy('name')->get();
        $employees = Employee::with('organizationalUnit')->where('is_active', true)->orderBy('last_name')->get();
        $catalogItems = CatalogItem::where('is_active', true)->orderBy('name')->get();

        return view('property.issuances.index', compact(
            'requests',
            'issuances',
            'assignments',
            'inStockProperties',
            'issuedProperties',
            'consumableStocks',
            'units',
            'employees',
            'catalogItems'
        ));
    }

    public function storeRequest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'target_employee_id' => ['required', 'exists:employees,id'],
            'catalog_item_id' => ['required', 'exists:catalog_items,id'],
            'quantity_requested' => ['required', 'integer', 'min:1'],
            'purpose' => ['required', 'string', 'max:500'],
        ]);

        $req = DB::transaction(function () use ($request, $validated): IssuanceRequest {
            $reqNo = $this->numbers->generate('issuance_requests', 'request_no', 'IRQ');
            $req = IssuanceRequest::create([
                'request_no' => $reqNo,
                'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                'requested_by_user_id' => $request->user()->id,
                'target_employee_id' => (int) $validated['target_employee_id'],
                'purpose' => $validated['purpose'],
                'status' => 'submitted',
            ]);

            IssuanceRequestItem::create([
                'issuance_request_id' => $req->id,
                'catalog_item_id' => (int) $validated['catalog_item_id'],
                'quantity_requested' => (int) $validated['quantity_requested'],
            ]);

            $this->audit->log('issuance_request.submitted', $req, null, ['request_no' => $reqNo]);

            return $req;
        });

        return back()->with('status', "Supply / Equipment Request {$req->request_no} submitted.");
    }

    public function storeIssuance(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'issuance_mode' => ['required', 'in:property,consumable'],
            'organizational_unit_id' => ['required', 'exists:organizational_units,id'],
            'accountable_employee_id' => ['required', 'exists:employees,id'],
            'property_id' => ['nullable', 'required_if:issuance_mode,property', 'exists:properties,id'],
            'catalog_item_id' => ['nullable', 'required_if:issuance_mode,consumable', 'exists:catalog_items,id'],
            'quantity_issued' => ['nullable', 'required_if:issuance_mode,consumable', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        if ($validated['issuance_mode'] === 'property') {
            $property = Property::findOrFail($validated['property_id']);
            if ($property->status !== 'in_stock') {
                return back()->withErrors(['property_id' => 'Only in-stock properties can be issued.']);
            }

            $docType = $property->item_classification === CatalogItem::TYPE_PPE ? 'PAR' : 'ICS';

            $issuance = DB::transaction(function () use ($request, $validated, $property, $docType): Issuance {
                $issuanceNo = $this->numbers->generate('issuances', 'issuance_no', $docType);
                $issuance = Issuance::create([
                    'issuance_no' => $issuanceNo,
                    'document_type' => $docType,
                    'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                    'accountable_employee_id' => (int) $validated['accountable_employee_id'],
                    'issued_by_user_id' => $request->user()->id,
                    'issued_at' => now(),
                    'status' => 'issued_pending_ack',
                    'remarks' => $validated['remarks'] ?? null,
                ]);

                $item = IssuanceItem::create([
                    'issuance_id' => $issuance->id,
                    'catalog_item_id' => $property->catalog_item_id ?? CatalogItem::firstOrFail()->id,
                    'property_id' => $property->id,
                    'quantity_issued' => 1,
                    'unit_cost' => $property->acquisition_cost,
                ]);

                $property->update([
                    'status' => 'issued',
                    'current_unit_id' => (int) $validated['organizational_unit_id'],
                    'current_employee_id' => (int) $validated['accountable_employee_id'],
                ]);

                PropertyAssignment::create([
                    'property_id' => $property->id,
                    'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                    'accountable_employee_id' => (int) $validated['accountable_employee_id'],
                    'issuance_item_id' => $item->id,
                    'document_type' => $docType,
                    'document_no' => $issuanceNo,
                    'assigned_at' => now(),
                    'assigned_by_user_id' => $request->user()->id,
                    'remarks' => $validated['remarks'] ?? null,
                ]);

                $this->audit->log('issuance.created', $issuance, null, ['issuance_no' => $issuanceNo, 'property' => $property->property_no]);

                return $issuance;
            });

            return back()->with('status', "{$issuance->issuance_no} ({$docType}) issued with dual accountability (Office + Employee).");
        }

        // Consumable issuance (RIS) with row locking
        $issuance = DB::transaction(function () use ($request, $validated): ?Issuance {
            $stock = InventoryStock::where('catalog_item_id', $validated['catalog_item_id'])
                ->lockForUpdate()
                ->first();

            $qty = (int) $validated['quantity_issued'];
            if (! $stock || $stock->quantity_on_hand < $qty) {
                return null;
            }

            $catalogItem = CatalogItem::findOrFail($validated['catalog_item_id']);
            $issuanceNo = $this->numbers->generate('issuances', 'issuance_no', 'RIS');

            $issuance = Issuance::create([
                'issuance_no' => $issuanceNo,
                'document_type' => 'RIS',
                'organizational_unit_id' => (int) $validated['organizational_unit_id'],
                'accountable_employee_id' => (int) $validated['accountable_employee_id'],
                'issued_by_user_id' => $request->user()->id,
                'issued_at' => now(),
                'status' => 'issued_pending_ack',
                'remarks' => $validated['remarks'] ?? null,
            ]);

            IssuanceItem::create([
                'issuance_id' => $issuance->id,
                'catalog_item_id' => $catalogItem->id,
                'quantity_issued' => $qty,
                'unit_cost' => $catalogItem->default_unit_cost,
            ]);

            $stock->decrement('quantity_on_hand', $qty);
            $stock->update(['last_updated_at' => now()]);

            StockMovement::create([
                'catalog_item_id' => $catalogItem->id,
                'movement_type' => 'issuance',
                'quantity_change' => -$qty,
                'balance_after' => $stock->fresh()->quantity_on_hand,
                'reference_type' => Issuance::class,
                'reference_id' => $issuance->id,
                'performed_by_user_id' => $request->user()->id,
                'remarks' => "Issued via {$issuanceNo}",
            ]);

            $this->audit->log('issuance.ris_created', $issuance, null, ['issuance_no' => $issuanceNo, 'qty' => $qty]);

            return $issuance;
        });

        if (! $issuance) {
            return back()->withErrors(['quantity_issued' => 'Insufficient stock on hand for this consumable item.']);
        }

        return back()->with('status', "{$issuance->issuance_no} (RIS) issued and deducted from Stock Card ledger.");
    }

    public function acknowledge(Request $request, Issuance $issuance): RedirectResponse
    {
        if ($issuance->status === 'acknowledged') {
            return back()->withErrors(['ack' => 'This issuance document has already been acknowledged.']);
        }

        DB::transaction(function () use ($request, $issuance): void {
            ReceiptAcknowledgment::create([
                'issuance_id' => $issuance->id,
                'acknowledged_by_user_id' => $request->user()->id,
                'employee_id' => $request->user()->employee_id ?? $issuance->accountable_employee_id,
                'acknowledged_at' => now(),
                'confirmation_method' => 'portal_click',
                'ip_address' => $request->ip(),
                'remarks' => 'Electronically acknowledged via WPPRMS portal.',
            ]);

            $issuance->update(['status' => 'acknowledged']);

            PropertyAssignment::where('document_no', $issuance->issuance_no)
                ->whereNull('ended_at')
                ->update([
                    'acknowledged_at' => now(),
                    'acknowledged_by_user_id' => $request->user()->id,
                ]);

            $this->audit->log('issuance.acknowledged', $issuance, null, ['issuance_no' => $issuance->issuance_no]);
        });

        return back()->with('status', "{$issuance->issuance_no} electronically acknowledged with timestamp & IP recorded.");
    }

    public function transferProperty(Request $request, Property $property): RedirectResponse
    {
        $validated = $request->validate([
            'new_unit_id' => ['required', 'exists:organizational_units,id'],
            'new_employee_id' => ['required', 'exists:employees,id'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $property, $validated): void {
            PropertyAssignment::where('property_id', $property->id)
                ->whereNull('ended_at')
                ->update([
                    'ended_at' => now(),
                    'end_reason' => 'transferred',
                ]);

            $ptrNo = $this->numbers->generate('property_assignments', 'document_no', 'PTR');

            PropertyAssignment::create([
                'property_id' => $property->id,
                'organizational_unit_id' => (int) $validated['new_unit_id'],
                'accountable_employee_id' => (int) $validated['new_employee_id'],
                'document_type' => 'PTR',
                'document_no' => $ptrNo,
                'assigned_at' => now(),
                'assigned_by_user_id' => $request->user()->id,
                'remarks' => $validated['remarks'] ?? 'Reassigned via Property Transfer Report',
            ]);

            $property->update([
                'current_unit_id' => (int) $validated['new_unit_id'],
                'current_employee_id' => (int) $validated['new_employee_id'],
            ]);

            $this->audit->log('property.transferred', $property, null, ['ptr_no' => $ptrNo]);
        });

        return back()->with('status', "{$property->property_no} transferred — previous accountability preserved in immutable history.");
    }
}
