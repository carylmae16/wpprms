<?php

namespace Database\Seeders;

use App\Models\AnnualProcurementPlan;
use App\Models\AppItem;
use App\Models\AppPpmpLink;
use App\Models\CatalogItem;
use App\Models\Delivery;
use App\Models\DeliveryItem;
use App\Models\DisposalItem;
use App\Models\DisposalRequest;
use App\Models\Employee;
use App\Models\InspectionAcceptanceReport;
use App\Models\InventoryStock;
use App\Models\Issuance;
use App\Models\IssuanceItem;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\PpmpItem;
use App\Models\PpmpReview;
use App\Models\ProcurementRequest;
use App\Models\ProcurementRequestItem;
use App\Models\ProcurementStatusLog;
use App\Models\Property;
use App\Models\PropertyAssignment;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;

class WorkflowSampleSeeder extends Seeder
{
    public function run(): void
    {
        if (Ppmp::exists()) {
            return;
        }

        $acctUnit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $ccsUnit = OrganizationalUnit::where('code', 'COL-CCS')->firstOrFail();

        $endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $procurement = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $custodian = User::where('email', 'custodian@wpprms.local')->firstOrFail();
        $approver = User::where('email', 'approver@wpprms.local')->firstOrFail();
        $juan = Employee::where('employee_no', 'EMP-2026-002')->firstOrFail();

        $paper = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $printer = CatalogItem::where('item_code', 'SEMI-0001')->firstOrFail();
        $desktop = CatalogItem::where('item_code', 'PPE-0001')->firstOrFail();

        // 1. Consolidated PPMP (Accounting Office)
        $ppmp1 = Ppmp::create([
            'ppmp_no' => 'PPMP-2026-0001',
            'fiscal_year' => 2026,
            'organizational_unit_id' => $acctUnit->id,
            'prepared_by_user_id' => $endUser->id,
            'revision_no' => 1,
            'status' => 'consolidated',
            'total_estimated_budget' => 128000.00,
            'submitted_at' => now()->subDays(12),
            'approved_by_user_id' => $approver->id,
            'approved_at' => now()->subDays(10),
            'remarks' => 'Annual ICT and office supply requirements for Accounting Office.',
        ]);

        $ppmpItemDesktop = PpmpItem::create([
            'ppmp_id' => $ppmp1->id,
            'catalog_item_id' => $desktop->id,
            'item_description' => $desktop->name,
            'unit_of_measure' => $desktop->unit_of_measure,
            'quantity' => 2,
            'estimated_unit_cost' => 58000.00,
            'estimated_total_cost' => 116000.00,
            'procurement_mode' => 'Competitive Bidding',
            'q1_qty' => 2,
            'is_included_in_app' => true,
        ]);

        $ppmpItemPaper = PpmpItem::create([
            'ppmp_id' => $ppmp1->id,
            'catalog_item_id' => $paper->id,
            'item_description' => $paper->name,
            'unit_of_measure' => $paper->unit_of_measure,
            'quantity' => 50,
            'estimated_unit_cost' => 240.00,
            'estimated_total_cost' => 12000.00,
            'procurement_mode' => 'Shopping',
            'q1_qty' => 25,
            'q2_qty' => 25,
            'is_included_in_app' => true,
        ]);

        PpmpReview::create([
            'ppmp_id' => $ppmp1->id,
            'revision_no' => 1,
            'reviewer_user_id' => $procurement->id,
            'stage' => 'checking_validation',
            'decision' => 'validated',
            'remarks' => 'Checked pricing and item catalog alignment.',
            'reviewed_at' => now()->subDays(11),
        ]);

        // 2. Second PPMP currently Submitted (ready for Procurement Validation demo)
        $ppmp2 = Ppmp::create([
            'ppmp_no' => 'PPMP-2026-0002',
            'fiscal_year' => 2026,
            'organizational_unit_id' => $ccsUnit->id,
            'prepared_by_user_id' => $endUser->id,
            'revision_no' => 1,
            'status' => 'submitted',
            'total_estimated_budget' => 29000.00,
            'submitted_at' => now()->subDay(),
            'remarks' => 'Printers for CCS computer laboratories.',
        ]);

        PpmpItem::create([
            'ppmp_id' => $ppmp2->id,
            'catalog_item_id' => $printer->id,
            'item_description' => $printer->name,
            'unit_of_measure' => $printer->unit_of_measure,
            'quantity' => 2,
            'estimated_unit_cost' => 14500.00,
            'estimated_total_cost' => 29000.00,
            'procurement_mode' => 'Small Value Procurement',
            'q1_qty' => 2,
        ]);

        // 3. Approved APP
        $app = AnnualProcurementPlan::create([
            'app_no' => 'APP-2026-0001',
            'fiscal_year' => 2026,
            'app_type' => 'final',
            'status' => 'approved',
            'total_estimated_budget' => 128000.00,
            'consolidated_by_user_id' => $procurement->id,
            'approved_by_user_id' => $approver->id,
            'approved_at' => now()->subDays(9),
            'remarks' => 'Consolidated FY 2026 Final APP.',
        ]);

        $appDesktop = AppItem::create([
            'app_id' => $app->id,
            'catalog_item_id' => $desktop->id,
            'item_description' => $desktop->name,
            'unit_of_measure' => $desktop->unit_of_measure,
            'total_quantity' => 2,
            'estimated_unit_cost' => 58000.00,
            'total_estimated_budget' => 116000.00,
            'procurement_mode' => 'Competitive Bidding',
        ]);

        $appPaper = AppItem::create([
            'app_id' => $app->id,
            'catalog_item_id' => $paper->id,
            'item_description' => $paper->name,
            'unit_of_measure' => $paper->unit_of_measure,
            'total_quantity' => 50,
            'estimated_unit_cost' => 240.00,
            'total_estimated_budget' => 12000.00,
            'procurement_mode' => 'Shopping',
        ]);

        AppPpmpLink::create(['app_id' => $app->id, 'app_item_id' => $appDesktop->id, 'ppmp_item_id' => $ppmpItemDesktop->id, 'consolidated_quantity' => 2]);
        AppPpmpLink::create(['app_id' => $app->id, 'app_item_id' => $appPaper->id, 'ppmp_item_id' => $ppmpItemPaper->id, 'consolidated_quantity' => 50]);

        // 4. Procurement Request & Purchase Order
        $pr = ProcurementRequest::create([
            'pr_no' => 'PR-2026-0001',
            'fiscal_year' => 2026,
            'organizational_unit_id' => $acctUnit->id,
            'requested_by_user_id' => $endUser->id,
            'ppmp_id' => $ppmp1->id,
            'app_id' => $app->id,
            'purpose' => 'Replacement workstations and bond paper for Accounting Office.',
            'status' => 'po_issued',
            'total_estimated_cost' => 128000.00,
            'submitted_at' => now()->subDays(8),
            'approved_by_user_id' => $approver->id,
            'approved_at' => now()->subDays(7),
        ]);

        $prItemDesktop = ProcurementRequestItem::create([
            'procurement_request_id' => $pr->id,
            'ppmp_item_id' => $ppmpItemDesktop->id,
            'app_item_id' => $appDesktop->id,
            'catalog_item_id' => $desktop->id,
            'item_description' => $desktop->name,
            'unit_of_measure' => $desktop->unit_of_measure,
            'quantity_requested' => 2,
            'estimated_unit_cost' => 58000.00,
            'estimated_total_cost' => 116000.00,
        ]);

        $prItemPaper = ProcurementRequestItem::create([
            'procurement_request_id' => $pr->id,
            'ppmp_item_id' => $ppmpItemPaper->id,
            'app_item_id' => $appPaper->id,
            'catalog_item_id' => $paper->id,
            'item_description' => $paper->name,
            'unit_of_measure' => $paper->unit_of_measure,
            'quantity_requested' => 50,
            'estimated_unit_cost' => 240.00,
            'estimated_total_cost' => 12000.00,
        ]);

        ProcurementStatusLog::create([
            'procurement_request_id' => $pr->id,
            'status_from' => 'approved',
            'status_to' => 'po_issued',
            'stage' => 'po_issued',
            'remarks' => 'Awarded PO-2026-0001 to Visayas ICT & Supply Corp.',
            'recorded_by_user_id' => $procurement->id,
            'recorded_at' => now()->subDays(5),
        ]);

        $po = PurchaseOrder::create([
            'po_no' => 'PO-2026-0001',
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Visayas ICT & Supply Corp.',
            'supplier_tin' => '009-451-220-000',
            'po_date' => now()->subDays(5)->toDateString(),
            'delivery_terms' => '15 Calendar Days',
            'total_amount' => 128000.00,
            'status' => 'fully_delivered',
            'created_by_user_id' => $procurement->id,
        ]);

        $poItemDesktop = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'procurement_request_item_id' => $prItemDesktop->id,
            'catalog_item_id' => $desktop->id,
            'item_description' => $desktop->name,
            'unit_of_measure' => $desktop->unit_of_measure,
            'quantity_ordered' => 2,
            'unit_cost' => 58000.00,
            'total_cost' => 116000.00,
            'quantity_delivered' => 2,
            'quantity_accepted' => 2,
        ]);

        $poItemPaper = PurchaseOrderItem::create([
            'purchase_order_id' => $po->id,
            'procurement_request_item_id' => $prItemPaper->id,
            'catalog_item_id' => $paper->id,
            'item_description' => $paper->name,
            'unit_of_measure' => $paper->unit_of_measure,
            'quantity_ordered' => 50,
            'unit_cost' => 240.00,
            'total_cost' => 12000.00,
            'quantity_delivered' => 50,
            'quantity_accepted' => 50,
        ]);

        // 5. V2 Delivery, Accepted IAR, Stock & Registered Properties
        $delivery = Delivery::create([
            'delivery_no' => 'DEL-2026-0001',
            'purchase_order_id' => $po->id,
            'delivery_receipt_no' => 'DR-88421',
            'invoice_no' => 'SI-44109',
            'delivery_date' => now()->subDays(3)->toDateString(),
            'received_by_user_id' => $custodian->id,
            'status' => 'accepted',
        ]);

        $diDesktop = DeliveryItem::create([
            'delivery_id' => $delivery->id,
            'purchase_order_item_id' => $poItemDesktop->id,
            'catalog_item_id' => $desktop->id,
            'quantity_delivered' => 2,
            'quantity_accepted' => 2,
            'item_classification' => CatalogItem::TYPE_PPE,
        ]);

        DeliveryItem::create([
            'delivery_id' => $delivery->id,
            'purchase_order_item_id' => $poItemPaper->id,
            'catalog_item_id' => $paper->id,
            'quantity_delivered' => 50,
            'quantity_accepted' => 50,
            'item_classification' => CatalogItem::TYPE_CONSUMABLE,
        ]);

        $iar = InspectionAcceptanceReport::create([
            'iar_no' => 'IAR-2026-0001',
            'delivery_id' => $delivery->id,
            'purchase_order_id' => $po->id,
            'inspection_date' => now()->subDays(3)->toDateString(),
            'inspected_by_user_id' => $custodian->id,
            'inspection_result' => 'complete',
            'inspection_remarks' => 'Verified complete and in good working condition.',
            'acceptance_date' => now()->subDays(3)->toDateString(),
            'accepted_by_user_id' => $custodian->id,
            'status' => 'accepted',
        ]);

        InventoryStock::create([
            'catalog_item_id' => $paper->id,
            'quantity_on_hand' => 50,
            'reorder_level' => 20,
            'storage_location' => 'Main Supply Room — Rack A1',
            'last_updated_at' => now()->subDays(3),
        ]);

        StockMovement::create([
            'catalog_item_id' => $paper->id,
            'movement_type' => 'iar_receipt',
            'quantity_change' => 50,
            'balance_after' => 50,
            'reference_type' => InspectionAcceptanceReport::class,
            'reference_id' => $iar->id,
            'performed_by_user_id' => $custodian->id,
            'remarks' => 'Initial stock posted from IAR-2026-0001',
        ]);

        $prop1 = Property::create([
            'property_no' => 'WPPRMS-PPE-2026-0001',
            'serial_no' => 'SN-ICT99201',
            'catalog_item_id' => $desktop->id,
            'delivery_item_id' => $diDesktop->id,
            'iar_id' => $iar->id,
            'purchase_order_item_id' => $poItemDesktop->id,
            'item_classification' => CatalogItem::TYPE_PPE,
            'description' => $desktop->name,
            'acquisition_cost' => 58000.00,
            'acquisition_date' => now()->subDays(3)->toDateString(),
            'condition' => 'serviceable',
            'status' => 'issued',
            'current_unit_id' => $acctUnit->id,
            'current_employee_id' => $juan->id,
        ]);

        Property::create([
            'property_no' => 'WPPRMS-PPE-2026-0002',
            'serial_no' => 'SN-ICT99202',
            'catalog_item_id' => $desktop->id,
            'delivery_item_id' => $diDesktop->id,
            'iar_id' => $iar->id,
            'purchase_order_item_id' => $poItemDesktop->id,
            'item_classification' => CatalogItem::TYPE_PPE,
            'description' => $desktop->name,
            'acquisition_cost' => 58000.00,
            'acquisition_date' => now()->subDays(3)->toDateString(),
            'condition' => 'serviceable',
            'status' => 'in_stock',
        ]);

        // 6. V2 Issuance (PAR awaiting Electronic Receipt Acknowledgment by End-User)
        $issuance = Issuance::create([
            'issuance_no' => 'PAR-2026-0001',
            'document_type' => 'PAR',
            'organizational_unit_id' => $acctUnit->id,
            'accountable_employee_id' => $juan->id,
            'issued_by_user_id' => $custodian->id,
            'issued_at' => now()->subDays(2),
            'status' => 'issued_pending_ack',
            'remarks' => 'Assigned to Accounting Office workstation #1.',
        ]);

        $issItem = IssuanceItem::create([
            'issuance_id' => $issuance->id,
            'catalog_item_id' => $desktop->id,
            'property_id' => $prop1->id,
            'quantity_issued' => 1,
            'unit_cost' => 58000.00,
        ]);

        PropertyAssignment::create([
            'property_id' => $prop1->id,
            'organizational_unit_id' => $acctUnit->id,
            'accountable_employee_id' => $juan->id,
            'issuance_item_id' => $issItem->id,
            'document_type' => 'PAR',
            'document_no' => 'PAR-2026-0001',
            'assigned_at' => now()->subDays(2),
            'assigned_by_user_id' => $custodian->id,
        ]);

        // 7. V2 Disposal Batch awaiting Approving Authority Authorization
        $legacyProp = Property::create([
            'property_no' => 'WPPRMS-PPE-2021-0099',
            'serial_no' => 'SN-OLD2021',
            'catalog_item_id' => $desktop->id,
            'item_classification' => CatalogItem::TYPE_PPE,
            'description' => 'Legacy Desktop Computer Unit (2021)',
            'acquisition_cost' => 52000.00,
            'acquisition_date' => '2021-06-15',
            'condition' => 'unserviceable',
            'status' => 'for_disposal',
            'current_unit_id' => $acctUnit->id,
        ]);

        $disposal = DisposalRequest::create([
            'disposal_no' => 'IIRUP-2026-0001',
            'form_type' => 'IIRUP',
            'organizational_unit_id' => $acctUnit->id,
            'reported_by_user_id' => $endUser->id,
            'status' => 'pending_authorization',
            'inspected_by_user_id' => $custodian->id,
            'inspected_at' => now()->subDay(),
            'inspection_findings' => 'Failed motherboard & power supply; beyond economical repair.',
            'recommended_method' => 'public_auction',
        ]);

        DisposalItem::create([
            'disposal_request_id' => $disposal->id,
            'property_id' => $legacyProp->id,
            'catalog_item_id' => $desktop->id,
            'quantity' => 1,
            'acquisition_cost' => 52000.00,
            'condition_summary' => 'Unserviceable / Obsolete',
            'item_status' => 'inspected',
        ]);
    }
}
