<?php

namespace Tests\Feature;

use App\Models\AnnualProcurementPlan;
use App\Models\BudgetAllocation;
use App\Models\CatalogItem;
use App\Models\DisposalRequest;
use App\Models\DivisionCategory;
use App\Models\Issuance;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\ProcurementMode;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\V1ReferenceSeeder;
use Database\Seeders\WorkflowSampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkflowModulesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->seed(V1ReferenceSeeder::class);
        $this->seed(WorkflowSampleSeeder::class);
    }

    public function test_procurement_and_property_modules_load_for_authorized_roles(): void
    {
        $procurement = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $custodian = User::where('email', 'custodian@wpprms.local')->firstOrFail();

        $this->actingAs($procurement)->get(route('ppmps.index'))->assertOk()->assertSee('PPMP-2026-0001');
        $this->actingAs($procurement)->get(route('apps.index'))->assertOk()->assertSee('APP-2026-0001');
        $this->actingAs($procurement)->get(route('prs.index'))->assertOk()->assertSee('PR-2026-0001');
        $this->actingAs($procurement)->get(route('pos.index'))->assertOk()->assertSee('PO-2026-0001');

        $this->actingAs($custodian)->get(route('deliveries.index'))->assertOk()->assertSee('IAR-2026-0001');
        $this->actingAs($custodian)->get(route('issuances.index'))->assertOk()->assertSee('PAR-2026-0001');
        $this->actingAs($custodian)->get(route('disposals.index'))->assertOk()->assertSee('IIRUP-2026-0001');
    }

    public function test_ppmp_can_be_created_submitted_validated_approved_and_consolidated(): void
    {
        $endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $procurement = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $approver = User::where('email', 'approver@wpprms.local')->firstOrFail();
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $item = CatalogItem::where('item_code', 'SUP-0002')->firstOrFail();

        $this->actingAs($endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2026,
            'organizational_unit_id' => $unit->id,
            'catalog_item_id' => $item->id,
            'quantity' => 10,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $this->assertSame('draft', $ppmp->status);

        $this->actingAs($endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->assertSame('submitted', $ppmp->fresh()->status);

        $this->actingAs($procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'validated',
            'remarks' => 'Complete and accurate.',
        ])->assertRedirect();
        $this->assertSame('validated', $ppmp->fresh()->status);

        $this->actingAs($approver)->post(route('ppmps.approve', $ppmp), [
            'decision' => 'approved',
        ])->assertRedirect();
        $this->assertSame('approved', $ppmp->fresh()->status);

        $this->actingAs($procurement)->post(route('apps.consolidate'), [
            'fiscal_year' => 2026,
            'app_type' => 'supplemental',
        ])->assertRedirect();

        $this->assertSame('consolidated', $ppmp->fresh()->status);
    }

    public function test_disposal_execution_requires_approving_authority_authorization(): void
    {
        $custodian = User::where('email', 'custodian@wpprms.local')->firstOrFail();
        $approver = User::where('email', 'approver@wpprms.local')->firstOrFail();
        $disposal = DisposalRequest::where('disposal_no', 'IIRUP-2026-0001')->firstOrFail();

        // Attempting to execute before authorization must be blocked
        $this->actingAs($custodian)->post(route('disposals.execute', $disposal), [
            'disposal_method' => 'public_auction',
        ])->assertSessionHasErrors('disposal');

        $this->assertSame('pending_authorization', $disposal->fresh()->status);

        // Approving Authority authorizes
        $this->actingAs($approver)->post(route('disposals.authorize', $disposal), [
            'decision' => 'authorized',
            'authorization_remarks' => 'Approved by Disposal Committee.',
        ])->assertRedirect();

        $this->assertSame('authorized', $disposal->fresh()->status);

        // Now Custodian executes final disposal
        $this->actingAs($custodian)->post(route('disposals.execute', $disposal), [
            'disposal_method' => 'public_auction',
            'disposal_details' => 'Sold via public auction.',
        ])->assertRedirect();

        $this->assertSame('disposed', $disposal->fresh()->status);
    }

    public function test_end_user_can_electronically_acknowledge_par_issuance(): void
    {
        $endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $issuance = Issuance::where('issuance_no', 'PAR-2026-0001')->firstOrFail();

        $this->actingAs($endUser)->post(route('issuances.acknowledge', $issuance))->assertRedirect();

        $this->assertSame('acknowledged', $issuance->fresh()->status);
        $this->assertDatabaseHas('receipt_acknowledgments', ['issuance_id' => $issuance->id]);
    }

    public function test_fig5_reference_libraries_budget_deadline_backup_and_print_views_work(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();
        $unit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();

        // Reference Libraries CRUD
        $this->actingAs($admin)->get(route('admin.references.index'))->assertOk()->assertSee('Master Reference Libraries');

        $this->actingAs($admin)->post(route('admin.references.divisions.store'), [
            'code' => 'DIV-TEST',
            'name' => 'Research Division',
        ])->assertRedirect();
        $div = DivisionCategory::where('code', 'DIV-TEST')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.references.divisions.update', $div), [
            'code' => 'DIV-TEST',
            'name' => 'Research & Innovation Division',
        ])->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.references.divisions.destroy', $div))->assertRedirect();
        $this->assertDatabaseMissing('division_categories', ['id' => $div->id]);

        $this->actingAs($admin)->post(route('admin.references.procurement-modes.store'), [
            'code' => 'PM-TEST',
            'name' => 'Repeat Order',
        ])->assertRedirect();
        $mode = ProcurementMode::where('code', 'PM-TEST')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.references.procurement-modes.destroy', $mode))->assertRedirect();

        $this->actingAs($admin)->post(route('admin.references.uoms.store'), [
            'code' => 'UOM-TEST',
            'name' => 'Bottle',
            'abbreviation' => 'btl',
        ])->assertRedirect();
        $uom = UnitOfMeasurement::where('code', 'UOM-TEST')->firstOrFail();
        $this->actingAs($admin)->delete(route('admin.references.uoms.destroy', $uom))->assertRedirect();

        // Budget Allocation CRUD
        $this->actingAs($admin)->get(route('admin.budgets.index'))->assertOk()->assertSee('Budget Allocation Management');
        $this->actingAs($admin)->post(route('admin.budgets.store'), [
            'fiscal_year' => 2026,
            'organizational_unit_id' => $unit->id,
            'allocated_amount' => 250000,
            'fund_source' => 'Special Trust Fund',
        ])->assertRedirect();
        $budget = BudgetAllocation::where('fund_source', 'Special Trust Fund')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.budgets.update', $budget), [
            'allocated_amount' => 300000,
            'fund_source' => 'Special Trust Fund',
        ])->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.budgets.destroy', $budget))->assertRedirect();

        // Submission Deadline & Backup
        $this->actingAs($admin)->put(route('admin.settings.deadline'), [
            'ppmp_submission_deadline' => '2026-12-20',
        ])->assertRedirect();
        $this->assertDatabaseHas('system_settings', ['key' => 'ppmp_submission_deadline', 'value' => '2026-12-20']);
        $this->actingAs($admin)->post(route('admin.settings.backup'))->assertOk();

        // Print PPMP & Print APP
        $procurement = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $ppmp = Ppmp::firstOrFail();
        $app = AnnualProcurementPlan::firstOrFail();
        $this->actingAs($procurement)->get(route('ppmps.print', $ppmp))->assertOk()->assertSee($ppmp->ppmp_no);
        $this->actingAs($procurement)->get(route('apps.print', $app))->assertOk()->assertSee($app->app_no);
    }
}
