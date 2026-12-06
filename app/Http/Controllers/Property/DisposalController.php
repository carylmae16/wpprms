<?php

namespace App\Http\Controllers\Property;

use App\Http\Controllers\Controller;
use App\Models\CatalogItem;
use App\Models\DisposalItem;
use App\Models\DisposalRequest;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Services\AuditService;
use App\Services\NumberGeneratorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DisposalController extends Controller
{
    public function __construct(
        private readonly NumberGeneratorService $numbers,
        private readonly AuditService $audit
    ) {}

    public function index(): View
    {
        $disposals = DisposalRequest::with(['organizationalUnit', 'reportedBy', 'inspectedBy', 'authorizedBy', 'items.property'])
            ->latest('id')
            ->get();

        $activeProperties = Property::with(['currentUnit', 'currentEmployee'])
            ->whereIn('status', ['in_stock', 'issued', 'returned'])
            ->orderBy('property_no')
            ->get();

        return view('property.disposals.index', compact('disposals', 'activeProperties'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'condition_summary' => ['required', 'string', 'max:150'],
            'inspection_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $property = Property::findOrFail($validated['property_id']);
        $formType = $property->item_classification === CatalogItem::TYPE_PPE ? 'IIRUP' : 'IIRUSP';
        $unitId = $property->current_unit_id ?? $request->user()->employee?->organizational_unit_id ?? 1;

        $disposal = DB::transaction(function () use ($request, $validated, $property, $formType, $unitId): DisposalRequest {
            $disposalNo = $this->numbers->generate('disposal_requests', 'disposal_no', $formType);
            $disposal = DisposalRequest::create([
                'disposal_no' => $disposalNo,
                'form_type' => $formType,
                'organizational_unit_id' => $unitId,
                'reported_by_user_id' => $request->user()->id,
                'status' => 'surrendered',
            ]);

            DisposalItem::create([
                'disposal_request_id' => $disposal->id,
                'property_id' => $property->id,
                'catalog_item_id' => $property->catalog_item_id,
                'quantity' => 1,
                'acquisition_cost' => $property->acquisition_cost,
                'condition_summary' => $validated['condition_summary'],
                'inspection_notes' => $validated['inspection_notes'] ?? null,
                'item_status' => 'pending',
            ]);

            $property->update(['condition' => 'unserviceable', 'status' => 'for_disposal']);

            PropertyAssignment::where('property_id', $property->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now(), 'end_reason' => 'surrendered_for_disposal']);

            $this->audit->log('disposal.reported', $disposal, null, ['disposal_no' => $disposalNo, 'property' => $property->property_no]);

            return $disposal;
        });

        return back()->with('status', "Unserviceable property surrendered under {$disposal->disposal_no} ({$formType}).");
    }

    public function inspect(Request $request, DisposalRequest $disposal): RedirectResponse
    {
        $validated = $request->validate([
            'inspection_findings' => ['required', 'string', 'max:500'],
            'recommended_method' => ['required', 'in:public_auction,transfer_without_cost,donation,sale,destruction_condemnation'],
        ]);

        $disposal->update([
            'status' => 'pending_authorization',
            'inspected_by_user_id' => $request->user()->id,
            'inspected_at' => now(),
            'inspection_findings' => $validated['inspection_findings'],
            'recommended_method' => $validated['recommended_method'],
        ]);

        $disposal->items()->update(['item_status' => 'inspected']);
        $this->audit->log('disposal.inspected', $disposal, null, ['method' => $validated['recommended_method']]);

        return back()->with('status', "{$disposal->disposal_no} inspected and forwarded to Approving Authority for mandatory authorization.");
    }

    public function authorizeDisposal(Request $request, DisposalRequest $disposal): RedirectResponse
    {
        if (! $request->user()->canApproveRecord('disposal.approve', $disposal->reported_by_user_id)) {
            return back()->withErrors(['approval' => 'Maker-Checker violation: you cannot authorize your own disposal request or lack approval scope.']);
        }

        $validated = $request->validate([
            'decision' => ['required', 'in:authorized,rejected'],
            'authorization_remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $disposal->update([
            'status' => $validated['decision'],
            'authorized_by_user_id' => $request->user()->id,
            'authorized_at' => now(),
            'authorization_remarks' => $validated['authorization_remarks'] ?? null,
        ]);

        $disposal->items()->update(['item_status' => $validated['decision']]);
        $this->audit->log('disposal.'.$validated['decision'], $disposal, null, ['remarks' => $validated['authorization_remarks'] ?? null]);

        return back()->with('status', $validated['decision'] === 'authorized'
            ? "{$disposal->disposal_no} formally authorized! Custodian may now execute final disposal."
            : "{$disposal->disposal_no} rejected — item remains un-disposed.");
    }

    public function execute(Request $request, DisposalRequest $disposal): RedirectResponse
    {
        if ($disposal->status !== 'authorized') {
            return back()->withErrors(['disposal' => 'Strict Authorization Gate: property cannot be marked Disposed without formal Approving Authority authorization.']);
        }

        $validated = $request->validate([
            'disposal_method' => ['required', 'in:public_auction,transfer_without_cost,donation,sale,destruction_condemnation'],
            'disposal_details' => ['nullable', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($request, $disposal, $validated): void {
            $disposal->update([
                'status' => 'disposed',
                'disposal_method' => $validated['disposal_method'],
                'disposal_date' => now()->toDateString(),
                'disposal_details' => $validated['disposal_details'] ?? 'Executed per COA-DBM JC 2024-1.',
                'executed_by_user_id' => $request->user()->id,
            ]);

            foreach ($disposal->items as $item) {
                $item->update(['item_status' => 'disposed']);
                if ($item->property_id) {
                    Property::whereKey($item->property_id)->update(['status' => 'disposed']);
                }
            }

            $this->audit->log('disposal.executed', $disposal, null, ['method' => $validated['disposal_method']]);
        });

        return back()->with('status', "{$disposal->disposal_no} completed — property permanently marked Disposed.");
    }
}
