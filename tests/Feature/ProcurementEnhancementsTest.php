<?php

namespace Tests\Feature;

use App\Models\AnnualProcurementPlan;
use App\Models\AppPpmpLink;
use App\Models\BudgetAllocation;
use App\Models\CatalogItem;
use App\Models\CatalogItemPriceHistory;
use App\Models\Delivery;
use App\Models\Document;
use App\Models\Employee;
use App\Models\InspectionAcceptanceReport;
use App\Models\ItemCategory;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\ProcurementRequest;
use App\Models\Property;
use App\Models\PurchaseOrder;
use App\Models\Role;
use App\Models\User;
use App\Services\ProcurementAllocationService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\V1ReferenceSeeder;
use Database\Seeders\WorkflowSampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProcurementEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $endUser;

    protected User $procurement;

    protected User $custodian;

    protected User $approver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(V1ReferenceSeeder::class);
        $this->seed(WorkflowSampleSeeder::class);

        $this->admin = User::where('email', 'admin@wpprms.local')->firstOrFail();
        $this->endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $this->procurement = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $this->custodian = User::where('email', 'custodian@wpprms.local')->firstOrFail();
        $this->approver = User::where('email', 'approver@wpprms.local')->firstOrFail();
    }

    /**
     * Helper: create an approved APP-PPMP allocation for an office & catalog item.
     */
    private function createApprovedAllocation(
        User $preparer,
        OrganizationalUnit $unit,
        CatalogItem $catalogItem,
        int $quantity,
        int $fiscalYear = 2027
    ): AppPpmpLink {
        $this->actingAs($preparer)->post(route('ppmps.store'), [
            'fiscal_year' => $fiscalYear,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $catalogItem->id,
            'quantity' => $quantity,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($preparer)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
            'remarks' => 'Verified complete.',
        ])->assertRedirect();
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
            'remarks' => 'Approved.',
        ])->assertRedirect();

        $this->actingAs($this->procurement)->post(route('apps.consolidate'), [
            'fiscal_year' => $fiscalYear,
            'app_type' => 'indicative',
        ])->assertRedirect();

        $app = AnnualProcurementPlan::latest('id')->firstOrFail();
        $this->actingAs($this->approver)->post(route('apps.approve', $app))->assertRedirect();

        return AppPpmpLink::where('app_id', $app->id)
            ->whereHas('ppmpItem', fn ($q) => $q->where('ppmp_id', $ppmp->id))
            ->firstOrFail();
    }

    // =========================================================================
    // ENHANCEMENT 4: BASIS OF ESTIMATED UNIT COST & MARKET RESEARCH (Cases 1-5)
    // =========================================================================

    public function test_01_create_catalog_item_with_pricing_reference_document_and_history(): void
    {
        Storage::fake('local');
        $category = ItemCategory::firstOrFail();
        $quoteFile = UploadedFile::fake()->create('supplier_quote.pdf', 250, 'application/pdf');

        $this->actingAs($this->procurement)->post(route('catalog.store'), [
            'category_id' => $category->id,
            'item_code' => 'SUP-9001',
            'name' => 'Laser Toner Cartridge Black',
            'specifications' => 'High-yield original cartridge',
            'unit_of_measure' => 'cartridge',
            'item_type' => CatalogItem::TYPE_CONSUMABLE,
            'default_unit_cost' => 3450.00,
            'reorder_level' => 5,
            'pricing_reference_type' => 'supplier_quotation',
            'pricing_source_name' => 'Negros Office Tech Supply',
            'price_reference_date' => now()->subDays(5)->toDateString(),
            'pricing_reference_description' => 'Formal quotation #Q-2026-088.',
            'supporting_document' => $quoteFile,
        ])->assertRedirect(route('catalog.index'));

        $item = CatalogItem::where('item_code', 'SUP-9001')->firstOrFail();
        $this->assertSame('supplier_quotation', $item->pricing_reference_type);
        $this->assertSame('verified', $item->pricingVerificationStatus());
        $this->assertSame($this->procurement->id, $item->price_updated_by_user_id);

        $history = CatalogItemPriceHistory::where('catalog_item_id', $item->id)->firstOrFail();
        $this->assertNull($history->previous_unit_cost);
        $this->assertEquals(3450.00, (float) $history->new_unit_cost);
        $this->assertNotNull($history->document_id);

        $doc = Document::findOrFail($history->document_id);
        Storage::disk('local')->assertExists($doc->storage_path);

        // End-User with catalog.view can view catalog & download supporting document
        $this->actingAs($this->endUser)
            ->get(route('catalog.documents.download', [$item, $doc]))
            ->assertOk();
    }

    public function test_02_updating_catalog_price_logs_history_without_modifying_historical_ppmp_or_pr(): void
    {
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $originalPrice = (float) $item->default_unit_cost; // 240.00
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();

        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);
        $originalPpmpUnitCost = (float) $link->ppmpItem->estimated_unit_cost;
        $originalPpmpTotal = (float) $link->ppmpItem->estimated_total_cost;

        $this->actingAs($this->procurement)->put(route('catalog.update', $item), [
            'category_id' => $item->category_id,
            'item_code' => $item->item_code,
            'name' => $item->name,
            'unit_of_measure' => $item->unit_of_measure,
            'item_type' => $item->item_type,
            'default_unit_cost' => 275.00,
            'reorder_level' => 20,
            'pricing_reference_type' => 'ps_dbm',
            'pricing_source_name' => 'PS-DBM Virtual Store',
            'price_reference_date' => now()->toDateString(),
            'pricing_reference_description' => 'Updated Q2 PS-DBM catalog price.',
        ])->assertRedirect(route('catalog.index'));

        $this->assertEquals(275.00, (float) $item->fresh()->default_unit_cost);
        $history = CatalogItemPriceHistory::where('catalog_item_id', $item->id)->latest('id')->firstOrFail();
        $this->assertEquals($originalPrice, (float) $history->previous_unit_cost);
        $this->assertEquals(275.00, (float) $history->new_unit_cost);
        $this->assertSame('ps_dbm', $history->pricing_reference_type);

        // Historical PPMP item must remain completely untouched
        $this->assertEquals($originalPpmpUnitCost, (float) $link->ppmpItem->fresh()->estimated_unit_cost);
        $this->assertEquals($originalPpmpTotal, (float) $link->ppmpItem->fresh()->estimated_total_cost);
    }

    public function test_03_unauthorized_end_user_cannot_edit_catalog_prices_but_can_view_references(): void
    {
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->get(route('catalog.index'))->assertOk()->assertSee('SUP-0001');

        $this->actingAs($this->endUser)->put(route('catalog.update', $item), [
            'category_id' => $item->category_id,
            'item_code' => $item->item_code,
            'name' => $item->name,
            'unit_of_measure' => $item->unit_of_measure,
            'item_type' => $item->item_type,
            'default_unit_cost' => 1.00,
        ])->assertForbidden();

        $this->assertEquals(240.00, (float) $item->fresh()->default_unit_cost);
    }

    public function test_04_legacy_and_outdated_catalog_items_are_flagged_properly(): void
    {
        $legacyItem = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $this->assertSame('missing_reference', $legacyItem->pricingVerificationStatus());

        $legacyItem->update([
            'pricing_reference_type' => 'market_research',
            'pricing_source_name' => 'Local Survey',
            'price_reference_date' => now()->subDays(220)->toDateString(),
        ]);

        $this->assertSame('outdated', $legacyItem->fresh()->pricingVerificationStatus());
    }

    public function test_05_invalid_catalog_document_upload_rejected_and_unauthenticated_download_blocked(): void
    {
        Storage::fake('local');
        $category = ItemCategory::firstOrFail();
        $badFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');

        $this->actingAs($this->procurement)->post(route('catalog.store'), [
            'category_id' => $category->id,
            'item_code' => 'SUP-BAD1',
            'name' => 'Bad Upload Item',
            'unit_of_measure' => 'piece',
            'item_type' => CatalogItem::TYPE_CONSUMABLE,
            'default_unit_cost' => 100,
            'reorder_level' => 5,
            'supporting_document' => $badFile,
        ])->assertSessionHasErrors('supporting_document');

        // Upload valid file and confirm guest cannot download it
        $validFile = UploadedFile::fake()->create('valid_quote.pdf', 50, 'application/pdf');
        $item = CatalogItem::where('item_code', 'SUP-0002')->firstOrFail();
        $this->actingAs($this->procurement)->put(route('catalog.update', $item), [
            'category_id' => $item->category_id,
            'item_code' => $item->item_code,
            'name' => $item->name,
            'unit_of_measure' => $item->unit_of_measure,
            'item_type' => $item->item_type,
            'default_unit_cost' => 360.00,
            'reorder_level' => 10,
            'pricing_reference_type' => 'supplier_quotation',
            'price_reference_date' => now()->toDateString(),
            'supporting_document' => $validFile,
        ])->assertRedirect(route('catalog.index'));

        $doc = $item->documents()->latest('id')->firstOrFail();
        auth()->logout();
        $this->get(route('catalog.documents.download', [$item, $doc]))->assertRedirect(route('login'));
    }

    // =========================================================================
    // ENHANCEMENT 3: STRICT PPMP APPROVAL SEQUENCE (Cases 6-12)
    // =========================================================================

    public function test_06_strict_ppmp_approval_sequence_end_to_end(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 25,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->assertSame('draft', $ppmp->status);

        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->assertSame('submitted', $ppmp->fresh()->status);

        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
            'remarks' => 'Checked against catalog and mode.',
        ])->assertRedirect();
        $this->assertSame('validated', $ppmp->fresh()->status);

        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
            'remarks' => 'Approved for APP.',
        ])->assertRedirect();
        $this->assertSame('approved', $ppmp->fresh()->status);
        $this->assertSame($this->approver->id, $ppmp->fresh()->approved_by_user_id);
        $this->assertCount(2, $ppmp->reviews()->get());
    }

    public function test_07_direct_approval_from_submitted_ppmp_without_validation_is_blocked(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 15,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();

        // Approving Authority attempts to bypass Checking & Validation
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('ppmp');

        $this->assertSame('submitted', $ppmp->fresh()->status);
        $this->assertNull($ppmp->fresh()->approved_by_user_id);

        // UI for Approving Authority should NOT render the approval button while submitted
        $this->actingAs($this->approver)
            ->get(route('ppmps.show', $ppmp))
            ->assertOk()
            ->assertSee('Awaiting Validation')
            ->assertDontSee('Submit Approval Decision');
    }

    public function test_08_returning_ppmp_requires_mandatory_remarks_and_increments_revision(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 10,
        ]);
        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp));

        // Return without remarks must fail
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'returned',
            'remarks' => '',
        ])->assertSessionHasErrors('remarks');

        $this->assertSame('submitted', $ppmp->fresh()->status);

        // Return with remarks succeeds and increments revision_no
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'returned',
            'remarks' => 'Please verify quarterly distribution.',
        ])->assertRedirect();

        $this->assertSame('returned', $ppmp->fresh()->status);
        $this->assertSame(2, $ppmp->fresh()->revision_no);
    }

    public function test_09_returned_ppmp_can_be_revised_resubmitted_and_must_be_revalidated(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item1 = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $item2 = CatalogItem::where('item_code', 'SUP-0002')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item1->id,
            'quantity' => 10,
        ]);
        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp));
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'returned',
            'remarks' => 'Add missing sign pens.',
        ]);

        // Revise & Resubmit
        $this->actingAs($this->endUser)->post(route('ppmps.items.store', $ppmp), [
            'catalog_item_id' => $item2->id,
            'quantity' => 5,
        ])->assertRedirect();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->assertSame('submitted', $ppmp->fresh()->status);

        // Direct approval after resubmission is STILL blocked until re-validated
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('ppmp');

        // Re-validate then approve succeeds
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
            'remarks' => 'Revision v2 verified.',
        ])->assertRedirect();
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertRedirect();

        $this->assertSame('approved', $ppmp->fresh()->status);
    }

    public function test_10_unapproved_ppmp_cannot_be_consolidated_into_app(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2028,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 20,
        ]);
        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp));
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
        ]);

        // Validated (not yet approved) PPMP must NOT be consolidated
        $this->actingAs($this->procurement)->post(route('apps.consolidate'), [
            'fiscal_year' => 2028,
            'app_type' => 'indicative',
        ])->assertSessionHasErrors('app');

        $this->assertSame('validated', $ppmp->fresh()->status);
    }

    public function test_11_self_approval_and_editing_approved_ppmp_are_blocked(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        // Create a PPMP where approver is somehow the preparer (Maker-Checker check)
        $ppmp = Ppmp::create([
            'ppmp_no' => 'PPMP-2027-SELF',
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'prepared_by_user_id' => $this->approver->id,
            'revision_no' => 1,
            'status' => 'validated',
            'total_estimated_budget' => 2400.00,
        ]);

        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertSessionHasErrors('approval');
        $this->assertSame('validated', $ppmp->fresh()->status);

        // Approved PPMP cannot be edited
        $ppmp->update(['status' => 'approved', 'prepared_by_user_id' => $this->endUser->id]);
        $this->actingAs($this->endUser)->post(route('ppmps.items.store', $ppmp), [
            'catalog_item_id' => $item->id,
            'quantity' => 5,
        ])->assertSessionHasErrors('ppmp');
    }

    public function test_12_unauthorized_roles_cannot_validate_or_approve_ppmps(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 10,
        ]);
        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp));

        // End-User & Custodian cannot validate
        $this->actingAs($this->endUser)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
        ])->assertForbidden();
        $this->actingAs($this->custodian)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
        ])->assertForbidden();

        // Procurement validates, then Procurement & System Admin cannot approve
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
        ])->assertRedirect();

        $this->actingAs($this->procurement)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertForbidden();
        $this->actingAs($this->admin)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertForbidden();
    }

    // =========================================================================
    // ENHANCEMENT 2: REMAINING QUANTITY & BUDGET CONTROL (Cases 13-19)
    // =========================================================================

    public function test_13_cumulative_pr_requests_enforce_remaining_quantity_100_40_30_reject_40(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 100, 2027);
        $service = app(ProcurementAllocationService::class);

        // 1st PR: 40 reams -> Remaining 60
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Q1 Bond Paper Supply',
        ])->assertRedirect();
        $this->assertSame(60, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        // 2nd PR: 30 reams -> Remaining 30
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 30,
            'purpose' => 'Q2 Bond Paper Supply',
        ])->assertRedirect();
        $this->assertSame(30, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        // 3rd PR: 40 reams -> MUST BE REJECTED because only 30 remain
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Excess Request',
        ])->assertSessionHasErrors('quantity_requested');

        $summary = $service->getLinkAllocationSummary($link);
        $this->assertSame(70, $summary['committed_quantity']);
        $this->assertSame(30, $summary['remaining_quantity']);
    }

    public function test_14_pr_status_progression_does_not_double_deduct_quantities(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 100, 2027);
        $service = app(ProcurementAllocationService::class);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Quarterly Supplies',
        ])->assertRedirect();
        $pr = ProcurementRequest::latest('id')->firstOrFail();

        $this->assertSame(40, $service->getLinkAllocationSummary($link)['committed_quantity']);

        // Approve PR -> still 40 committed, NOT 80
        $this->actingAs($this->approver)->post(route('prs.approve', $pr))->assertRedirect();
        $this->assertSame(40, $service->getLinkAllocationSummary($link)['committed_quantity']);
        $this->assertSame(60, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        // Log BAC milestone -> still 40 committed
        $this->actingAs($this->procurement)->post(route('prs.milestone', $pr), [
            'stage' => 'noa_issued',
            'remarks' => 'NOA issued.',
        ])->assertRedirect();
        $this->assertSame(40, $service->getLinkAllocationSummary($link)['committed_quantity']);
        $this->assertSame(60, $service->getLinkAllocationSummary($link)['remaining_quantity']);
    }

    public function test_15_cancelling_or_rejecting_pr_releases_reserved_quantity_and_budget(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);
        $service = app(ProcurementAllocationService::class);

        // Request 40 -> Remaining 10
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Initial Request',
        ])->assertRedirect();
        $pr1 = ProcurementRequest::latest('id')->firstOrFail();
        $this->assertSame(10, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        // Cancel PR -> Releases 40 -> Remaining 50
        $this->actingAs($this->endUser)->post(route('prs.cancel', $pr1), [
            'remarks' => 'Deferred to next quarter.',
        ])->assertRedirect();
        $this->assertSame('cancelled', $pr1->fresh()->status);
        $this->assertSame(50, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        // Submit new PR for 45 -> Remaining 5 -> Approver rejects -> Releases 45 -> Remaining 50
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 45,
            'purpose' => 'Revised Request',
        ])->assertRedirect();
        $pr2 = ProcurementRequest::latest('id')->firstOrFail();
        $this->assertSame(5, $service->getLinkAllocationSummary($link)['remaining_quantity']);

        $this->actingAs($this->approver)->post(route('prs.reject', $pr2), [
            'remarks' => 'Incomplete justification.',
        ])->assertRedirect();
        $this->assertSame('rejected', $pr2->fresh()->status);
        $this->assertSame(50, $service->getLinkAllocationSummary($link)['remaining_quantity']);
    }

    public function test_16_office_level_isolation_prevents_consuming_another_offices_allocation(): void
    {
        $unitA = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $unitB = OrganizationalUnit::where('code', 'COL-CCS')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();

        // Create second requesting office user in COL-CCS
        $empB = Employee::create([
            'employee_no' => 'EMP-2027-CCS',
            'organizational_unit_id' => $unitB->id,
            'first_name' => 'Ana',
            'last_name' => 'Lopez',
            'position' => 'Instructor I',
            'email' => 'ccs@wpprms.local',
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        $endUserB = User::create([
            'employee_id' => $empB->id,
            'role_id' => Role::where('slug', Role::REQUESTING_OFFICE)->firstOrFail()->id,
            'name' => 'Ana Lopez',
            'email' => 'ccs@wpprms.local',
            'password' => 'password123',
            'is_active' => true,
        ]);

        // Both offices prepare PPMPs for the same item and consolidate into one APP
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unitA->id,
            'catalog_item_id' => $item->id,
            'quantity' => 50,
        ]);
        $ppmpA = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmpA));
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmpA), ['decision' => 'validated']);
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmpA), ['decision' => 'approved']);

        $this->actingAs($endUserB)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unitB->id,
            'catalog_item_id' => $item->id,
            'quantity' => 30,
        ]);
        $ppmpB = Ppmp::latest('id')->firstOrFail();
        $this->actingAs($endUserB)->post(route('ppmps.submit', $ppmpB));
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmpB), ['decision' => 'validated']);
        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmpB), ['decision' => 'approved']);

        $this->actingAs($this->procurement)->post(route('apps.consolidate'), [
            'fiscal_year' => 2027,
            'app_type' => 'indicative',
        ])->assertRedirect();
        $app = AnnualProcurementPlan::latest('id')->firstOrFail();
        $this->actingAs($this->approver)->post(route('apps.approve', $app))->assertRedirect();

        $linkA = AppPpmpLink::where('app_id', $app->id)
            ->whereHas('ppmpItem', fn ($q) => $q->where('ppmp_id', $ppmpA->id))
            ->firstOrFail();

        // Office B attempting to request against Office A's link MUST be blocked (403)
        $this->actingAs($endUserB)->post(route('prs.store'), [
            'app_ppmp_link_id' => $linkA->id,
            'quantity_requested' => 10,
            'purpose' => 'Unauthorized cross-office request',
        ])->assertForbidden();
    }

    public function test_17_pr_exceeding_office_budget_allocation_is_rejected(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail(); // 240.00 each
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 100, 2027);

        // Office FY 2027 budget is only PHP 5,000.00
        BudgetAllocation::create([
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'allocated_amount' => 5000.00,
            'fund_source' => 'GAA MOOE',
            'created_by_user_id' => $this->admin->id,
        ]);

        // 30 reams * 240 = 7,200 > 5,000 -> MUST BE REJECTED
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 30,
            'purpose' => 'Exceeds office budget',
        ])->assertSessionHasErrors('quantity_requested');

        // 20 reams * 240 = 4,800 <= 5,000 -> Succeeds
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 20,
            'purpose' => 'Within office budget',
        ])->assertRedirect();
    }

    public function test_18_sequential_locked_requests_cannot_exceed_remaining_balance(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 10, 2027);

        // Two requests each asking for 6 out of 10: first succeeds, second MUST fail
        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 6,
            'purpose' => 'First locked request',
        ])->assertRedirect();

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 6,
            'purpose' => 'Competing locked request',
        ])->assertSessionHasErrors('quantity_requested');

        $summary = app(ProcurementAllocationService::class)->getLinkAllocationSummary($link);
        $this->assertSame(6, $summary['committed_quantity']);
        $this->assertSame(4, $summary['remaining_quantity']);
    }

    public function test_19_partial_purchases_and_partial_deliveries_are_tracked_separately(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 100, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Partial PO and Partial Delivery Test',
        ])->assertRedirect();
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr))->assertRedirect();

        // PO #1 orders 25 out of 40
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier Alpha',
            'award_reference_no' => 'NOA-2027-001',
            'po_date' => '2027-02-01',
            'quantities' => [$prItem->id => 25],
            'awarded_unit_prices' => [$prItem->id => 230.00],
        ])->assertRedirect();
        $po1 = PurchaseOrder::latest('id')->firstOrFail();
        $po1Item = $po1->items()->firstOrFail();

        // PO #2 attempting to order 20 (only 15 left on PR) must be rejected
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier Beta',
            'award_reference_no' => 'NOA-2027-002',
            'po_date' => '2027-02-02',
            'quantities' => [$prItem->id => 20],
            'awarded_unit_prices' => [$prItem->id => 235.00],
        ])->assertSessionHasErrors('quantities');

        // Partial Delivery #1 on PO #1: deliver 10 out of 25
        $this->actingAs($this->custodian)->post(route('deliveries.store'), [
            'purchase_order_id' => $po1->id,
            'delivery_receipt_no' => 'DR-PART-01',
            'delivery_date' => '2027-02-05',
            'delivered_quantities' => [$po1Item->id => 10],
        ])->assertRedirect();
        $iar1 = InspectionAcceptanceReport::latest('id')->firstOrFail();
        $this->actingAs($this->custodian)->post(route('iars.accept', $iar1), [
            'decision' => 'accepted',
        ])->assertRedirect();

        $this->assertSame('partially_delivered', $po1->fresh()->status);

        $summary = app(ProcurementAllocationService::class)->getLinkAllocationSummary($link);
        $this->assertSame(40, $summary['committed_quantity']);
        $this->assertSame(25, $summary['ordered_quantity']);
        $this->assertSame(10, $summary['delivered_quantity']);
    }

    // =========================================================================
    // ENHANCEMENT 1: ESTIMATED VS ACTUAL AWARDED PRICE & PROPERTY (Cases 20-25)
    // =========================================================================

    public function test_20_po_with_favorable_awarded_price_calculates_variance_and_preserves_estimates(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail(); // Est. 240.00
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 100, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 40,
            'purpose' => 'Exact Prompt Scenario Test',
        ])->assertRedirect();
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr))->assertRedirect();

        // Est: 240 * 40 = 9,600 | Actual: 230 * 40 = 9,200 | Favorable Variance: +400
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Visayas Office Supplies Co.',
            'award_reference_no' => 'NOA-2027-010',
            'po_date' => '2027-03-01',
            'awarded_unit_prices' => [$prItem->id => 230.00],
        ])->assertRedirect();

        $po = PurchaseOrder::latest('id')->firstOrFail();
        $poItem = $po->items()->firstOrFail();

        $this->assertSame('issued', $po->status);
        $this->assertSame('NOA-2027-010', $po->award_reference_no);
        $this->assertEquals(9600.00, (float) $po->estimated_total_amount);
        $this->assertEquals(9200.00, (float) $po->total_amount);
        $this->assertEquals(400.00, (float) $po->price_variance);
        $this->assertSame('favorable', $po->varianceType());

        $this->assertEquals(240.00, (float) $poItem->estimated_unit_cost);
        $this->assertEquals(230.00, (float) $poItem->unit_cost);
        $this->assertEquals(400.00, (float) $poItem->price_variance);

        // Original PPMP, APP, and PR estimates remain untouched!
        $this->assertEquals(240.00, (float) $link->ppmpItem->fresh()->estimated_unit_cost);
        $this->assertEquals(9600.00, (float) $pr->fresh()->total_estimated_cost);
        $this->assertEquals(240.00, (float) $prItem->fresh()->estimated_unit_cost);
    }

    public function test_21_po_requires_award_reference_and_blocks_unauthorized_roles(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 10,
            'purpose' => 'Test Award Ref',
        ]);
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr));

        // Missing award_reference_no -> rejected
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier X',
            'po_date' => '2027-03-01',
            'awarded_unit_prices' => [$prItem->id => 235.00],
        ])->assertSessionHasErrors('award_reference_no');

        // Unauthorized End-User & Custodian cannot create PO or record awarded prices
        $this->actingAs($this->endUser)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier X',
            'award_reference_no' => 'NOA-FAKE',
            'po_date' => '2027-03-01',
            'awarded_unit_prices' => [$prItem->id => 100.00],
        ])->assertForbidden();
    }

    public function test_22_po_cannot_be_created_for_unapproved_or_cancelled_pr(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 10,
            'purpose' => 'Unapproved PR',
        ]);
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();

        // PR is still 'submitted' (unapproved) -> PO creation rejected
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier X',
            'award_reference_no' => 'NOA-2027-022',
            'po_date' => '2027-03-01',
            'awarded_unit_prices' => [$prItem->id => 230.00],
        ])->assertSessionHasErrors('po');
    }

    public function test_23_po_exceeding_estimate_requires_justification_and_approving_authority_exception(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail(); // 240.00
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 10,
            'purpose' => 'Unfavorable Variance Test',
        ]);
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr));

        // 1. Exceeds estimate (260 vs 240) WITHOUT justification -> rejected
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier High',
            'award_reference_no' => 'BAC-EXC-001',
            'po_date' => '2027-03-05',
            'awarded_unit_prices' => [$prItem->id => 260.00],
        ])->assertSessionHasErrors('exceeds_estimate_justification');

        // 2. Exceeds estimate WITH written justification -> held as pending_exception_approval
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Supplier High',
            'award_reference_no' => 'BAC-EXC-001',
            'po_date' => '2027-03-05',
            'awarded_unit_prices' => [$prItem->id => 260.00],
            'exceeds_estimate_justification' => 'Market price surge documented via BAC Resolution pending board approval.',
        ])->assertRedirect();

        $po = PurchaseOrder::latest('id')->firstOrFail();
        $this->assertSame('pending_exception_approval', $po->status);
        $this->assertEquals(-200.00, (float) $po->price_variance);
        $this->assertSame('unfavorable', $po->varianceType());

        // 3. Delivery MUST be blocked while PO is pending_exception_approval
        $this->actingAs($this->custodian)->post(route('deliveries.store'), [
            'purchase_order_id' => $po->id,
            'delivery_receipt_no' => 'DR-EARLY',
            'delivery_date' => '2027-03-06',
        ])->assertSessionHasErrors('purchase_order_id');

        // 4. Procurement personnel cannot self-approve the exception (403)
        $this->actingAs($this->procurement)->post(route('pos.approve-exception', $po), [
            'decision' => 'approved',
        ])->assertForbidden();

        // 5. Approving Authority approves exception -> PO becomes issued
        $this->actingAs($this->approver)->post(route('pos.approve-exception', $po), [
            'decision' => 'approved',
            'remarks' => 'Authorized per supplemental budget memo.',
        ])->assertRedirect();

        $this->assertSame('issued', $po->fresh()->status);
        $this->assertSame($this->approver->id, $po->fresh()->exception_approved_by_user_id);
    }

    public function test_24_po_exceeding_office_budget_ceiling_is_rejected(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail(); // 240.00
        $link = $this->createApprovedAllocation($this->endUser, $unit, $item, 50, 2027);

        // Budget allows PR estimate (10 * 240 = 2,400), cap is exactly 2,450
        BudgetAllocation::create([
            'fiscal_year' => 2027,
            'organizational_unit_id' => $unit->id,
            'allocated_amount' => 2450.00,
            'fund_source' => 'GAA MOOE',
            'created_by_user_id' => $this->admin->id,
        ]);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 10,
            'purpose' => 'Budget Cap PO Test',
        ])->assertRedirect();
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr))->assertRedirect();

        // Awarded price 260 * 10 = 2,600 > 2,450 budget ceiling -> strictly rejected even with justification
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Overbudget Supplier',
            'award_reference_no' => 'NOA-OVER-1',
            'po_date' => '2027-03-10',
            'awarded_unit_prices' => [$prItem->id => 260.00],
            'exceeds_estimate_justification' => 'Tried to exceed office budget.',
        ])->assertSessionHasErrors('awarded_unit_prices');
    }

    public function test_25_property_management_receives_actual_awarded_acquisition_cost_not_estimate(): void
    {
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $desktop = CatalogItem::where('item_code', 'PPE-0001')->firstOrFail(); // Est. 58,000.00
        $link = $this->createApprovedAllocation($this->endUser, $unit, $desktop, 2, 2027);

        $this->actingAs($this->endUser)->post(route('prs.store'), [
            'app_ppmp_link_id' => $link->id,
            'quantity_requested' => 2,
            'purpose' => 'Accounting Workstations',
        ])->assertRedirect();
        $pr = ProcurementRequest::latest('id')->firstOrFail();
        $prItem = $pr->items()->firstOrFail();
        $this->actingAs($this->approver)->post(route('prs.approve', $pr))->assertRedirect();

        // Actual awarded unit price is PHP 48,500.00 (lower than 58,000 estimate AND below 50,000 COA threshold!)
        $this->actingAs($this->procurement)->post(route('pos.store'), [
            'procurement_request_id' => $pr->id,
            'supplier_name' => 'Iloilo Tech Systems',
            'award_reference_no' => 'NOA-2027-ICT',
            'po_date' => '2027-04-01',
            'awarded_unit_prices' => [$prItem->id => 48500.00],
        ])->assertRedirect();
        $po = PurchaseOrder::latest('id')->firstOrFail();

        $this->actingAs($this->custodian)->post(route('deliveries.store'), [
            'purchase_order_id' => $po->id,
            'delivery_receipt_no' => 'DR-ICT-2027',
            'delivery_date' => '2027-04-10',
        ])->assertRedirect();
        $delivery = Delivery::latest('id')->firstOrFail();
        $iar = InspectionAcceptanceReport::where('delivery_id', $delivery->id)->firstOrFail();

        $this->actingAs($this->custodian)->post(route('iars.accept', $iar), [
            'decision' => 'accepted',
        ])->assertRedirect();

        $createdProperties = Property::where('iar_id', $iar->id)->get();
        $this->assertCount(2, $createdProperties);

        foreach ($createdProperties as $prop) {
            // Must record ACTUAL AWARDED cost (48,500), NOT planning estimate (58,000)!
            $this->assertEquals(48500.00, (float) $prop->acquisition_cost);
            // Under COA Circular 2022-004 (50,000 threshold), 48,500 is Semi-Expendable (ICS)!
            $this->assertSame(CatalogItem::TYPE_SEMI_EXPENDABLE, $prop->item_classification);
        }

        $this->assertSame('fully_delivered', $po->fresh()->status);
        $this->assertSame('completed', $pr->fresh()->status);
    }
}
