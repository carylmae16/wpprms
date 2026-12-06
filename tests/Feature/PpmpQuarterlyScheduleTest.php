<?php

namespace Tests\Feature;

use App\Models\AnnualProcurementPlan;
use App\Models\CatalogItem;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\V1ReferenceSeeder;
use Database\Seeders\WorkflowSampleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PpmpQuarterlyScheduleTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $endUser;

    protected User $procurement;

    protected User $custodian;

    protected User $approver;

    protected OrganizationalUnit $finUnit;

    protected CatalogItem $bondPaper;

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
        $this->finUnit = OrganizationalUnit::where('code', 'FIN-ACCT')->firstOrFail();
        $this->bondPaper = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail(); // PHP 240.00
    }

    public function test_valid_quarterly_quantity_distribution_saves_accurately(): void
    {
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 25,
            'q2_qty' => 25,
            'q3_qty' => 25,
            'q4_qty' => 25,
            'procurement_mode' => 'Shopping',
            'remarks' => 'Quarterly office bond paper supply',
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();

        $this->assertSame(100, (int) $item->quantity);
        $this->assertSame(25, (int) $item->q1_qty);
        $this->assertSame(25, (int) $item->q2_qty);
        $this->assertSame(25, (int) $item->q3_qty);
        $this->assertSame(25, (int) $item->q4_qty);
        $this->assertEquals(240.00, (float) $item->estimated_unit_cost);
        $this->assertEquals(24000.00, (float) $item->estimated_total_cost);
        $this->assertEquals(24000.00, (float) $ppmp->total_estimated_budget);
    }

    public function test_all_quantities_can_be_allocated_to_a_single_quarter(): void
    {
        // All 100 allocated to Q3 only
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 0,
            'q2_qty' => 0,
            'q3_qty' => 100,
            'q4_qty' => 0,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();

        $this->assertSame(0, (int) $item->q1_qty);
        $this->assertSame(0, (int) $item->q2_qty);
        $this->assertSame(100, (int) $item->q3_qty);
        $this->assertSame(0, (int) $item->q4_qty);
        $this->assertEquals(24000.00, (float) $item->estimated_total_cost);
    }

    public function test_mismatched_quarterly_quantities_are_rejected_on_create_edit_and_submit(): void
    {
        // Create with Q1-Q4 sum (80) != Annual Qty (100)
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 20,
            'q2_qty' => 20,
            'q3_qty' => 20,
            'q4_qty' => 20,
        ])->assertSessionHasErrors('q1_qty');

        // Create valid draft first
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 100,
            'q2_qty' => 0,
            'q3_qty' => 0,
            'q4_qty' => 0,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();

        // Edit with mismatched sum (110 != 100) -> rejected
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), [
            'quantity' => 100,
            'q1_qty' => 40,
            'q2_qty' => 30,
            'q3_qty' => 20,
            'q4_qty' => 20,
            'procurement_mode' => 'Shopping',
        ])->assertSessionHasErrors('q1_qty');

        // Simulate corrupted/mismatched quarterly data in DB -> submission MUST be blocked
        $item->update(['q1_qty' => 50, 'q2_qty' => 0, 'q3_qty' => 0, 'q4_qty' => 0]);
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))
            ->assertSessionHasErrors('ppmp');
        $this->assertSame('draft', $ppmp->fresh()->status);
    }

    public function test_negative_quarterly_quantities_are_rejected(): void
    {
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 110,
            'q2_qty' => -10,
            'q3_qty' => 0,
            'q4_qty' => 0,
        ])->assertSessionHasErrors('q2_qty');
    }

    public function test_editing_draft_and_returned_line_items_preserves_cost_on_quarter_only_change(): void
    {
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();
        $this->assertSame(100, (int) $item->q1_qty);

        // Changing quarterly distribution alone must NOT change annual estimated cost
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), [
            'quantity' => 100,
            'q1_qty' => 25,
            'q2_qty' => 25,
            'q3_qty' => 25,
            'q4_qty' => 25,
            'procurement_mode' => 'Small Value Procurement',
        ])->assertRedirect();

        $item->refresh();
        $ppmp->refresh();
        $this->assertSame(25, (int) $item->q1_qty);
        $this->assertSame(25, (int) $item->q2_qty);
        $this->assertSame(25, (int) $item->q3_qty);
        $this->assertSame(25, (int) $item->q4_qty);
        $this->assertEquals(24000.00, (float) $item->estimated_total_cost);
        $this->assertEquals(24000.00, (float) $ppmp->total_estimated_budget);

        // Update draft remarks
        $this->actingAs($this->endUser)->put(route('ppmps.update', $ppmp), [
            'remarks' => 'Updated operational purpose for FY 2027.',
        ])->assertRedirect();
        $this->assertSame('Updated operational purpose for FY 2027.', $ppmp->fresh()->remarks);

        // Submit -> Return -> Edit again while returned
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), [
            'decision' => 'returned',
            'remarks' => 'Adjust Q1/Q2 quantities.',
        ])->assertRedirect();

        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), [
            'quantity' => 80,
            'q1_qty' => 20,
            'q2_qty' => 20,
            'q3_qty' => 20,
            'q4_qty' => 20,
            'procurement_mode' => 'Shopping',
        ])->assertRedirect();

        $this->assertSame(80, (int) $item->fresh()->quantity);
        $this->assertEquals(19200.00, (float) $item->fresh()->estimated_total_cost);
        $this->assertEquals(19200.00, (float) $ppmp->fresh()->total_estimated_budget);
    }

    public function test_editing_annual_quantity_recalculates_costs_and_protects_unit_cost(): void
    {
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();

        // Attempt to tamper with estimated_unit_cost while increasing quantity to 120
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), [
            'quantity' => 120,
            'q1_qty' => 30,
            'q2_qty' => 30,
            'q3_qty' => 30,
            'q4_qty' => 30,
            'procurement_mode' => 'Competitive Bidding',
            'estimated_unit_cost' => 1.00, // MUST be ignored!
        ])->assertRedirect();

        $item->refresh();
        $ppmp->refresh();
        $this->assertEquals(240.00, (float) $item->estimated_unit_cost);
        $this->assertEquals(28800.00, (float) $item->estimated_total_cost);
        $this->assertEquals(28800.00, (float) $ppmp->total_estimated_budget);
        $this->assertSame('Competitive Bidding', $item->procurement_mode);
    }

    public function test_unauthorized_roles_other_offices_and_locked_statuses_cannot_edit_line_items(): void
    {
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2027,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 50,
        ])->assertRedirect();

        $ppmp = Ppmp::latest('id')->firstOrFail();
        $item = $ppmp->items()->firstOrFail();

        $payload = [
            'quantity' => 40,
            'q1_qty' => 10,
            'q2_qty' => 10,
            'q3_qty' => 10,
            'q4_qty' => 10,
        ];

        // Unauthorized roles (no ppmp.edit permission) -> 403
        $this->actingAs($this->procurement)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)->assertForbidden();
        $this->actingAs($this->custodian)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)->assertForbidden();
        $this->actingAs($this->approver)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)->assertForbidden();
        $this->actingAs($this->admin)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)->assertForbidden();

        // Another Requesting Office user -> 403
        $ccsUnit = OrganizationalUnit::where('code', 'COL-CCS')->firstOrFail();
        $empOther = Employee::create([
            'employee_no' => 'EMP-2027-OTHER',
            'organizational_unit_id' => $ccsUnit->id,
            'first_name' => 'Liza',
            'last_name' => 'Cruz',
            'position' => 'Staff',
            'email' => 'liza.cruz@wpprms.local',
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        $otherEndUser = User::create([
            'employee_id' => $empOther->id,
            'role_id' => Role::where('slug', Role::REQUESTING_OFFICE)->firstOrFail()->id,
            'name' => 'Liza Cruz',
            'email' => 'liza.cruz@wpprms.local',
            'password' => 'password123',
            'is_active' => true,
        ]);
        $this->actingAs($otherEndUser)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)->assertForbidden();

        // Locked statuses (submitted, validated, approved, consolidated) -> rejected for owner
        $this->actingAs($this->endUser)->post(route('ppmps.submit', $ppmp))->assertRedirect();
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)
            ->assertSessionHasErrors('ppmp');

        $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), ['decision' => 'validated']);
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)
            ->assertSessionHasErrors('ppmp');

        $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), ['decision' => 'approved']);
        $this->actingAs($this->endUser)->put(route('ppmps.items.update', [$ppmp, $item]), $payload)
            ->assertSessionHasErrors('ppmp');

        $this->assertSame(50, (int) $item->fresh()->quantity);
    }

    public function test_quarterly_schedule_displays_in_print_ppmp_and_preserves_in_app_consolidation(): void
    {
        $ccsUnit = OrganizationalUnit::where('code', 'COL-CCS')->firstOrFail();
        $empCcs = Employee::create([
            'employee_no' => 'EMP-2027-CCS2',
            'organizational_unit_id' => $ccsUnit->id,
            'first_name' => 'Mark',
            'last_name' => 'Ramos',
            'position' => 'Instructor II',
            'email' => 'mark.ramos@wpprms.local',
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        $ccsEndUser = User::create([
            'employee_id' => $empCcs->id,
            'role_id' => Role::where('slug', Role::REQUESTING_OFFICE)->firstOrFail()->id,
            'name' => 'Mark Ramos',
            'email' => 'mark.ramos@wpprms.local',
            'password' => 'password123',
            'is_active' => true,
        ]);

        // Office 1 (FIN-ACCT): 100 reams -> 25/25/25/25
        $this->actingAs($this->endUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2029,
            'organizational_unit_id' => $this->finUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 100,
            'q1_qty' => 25,
            'q2_qty' => 25,
            'q3_qty' => 25,
            'q4_qty' => 25,
            'remarks' => 'FIN-ACCT Quarterly Plan',
        ])->assertRedirect();
        $ppmp1 = Ppmp::latest('id')->firstOrFail();

        // Check Print PPMP view shows exact quarterly schedule and budget
        $this->actingAs($this->endUser)
            ->get(route('ppmps.print', $ppmp1))
            ->assertOk()
            ->assertSee('FIN-ACCT Quarterly Plan')
            ->assertSee('24,000.00')
            ->assertSeeInOrder(['100', '25', '25', '25', '25']);

        // Office 2 (COL-CCS): 60 reams -> 10/20/0/30
        $this->actingAs($ccsEndUser)->post(route('ppmps.store'), [
            'fiscal_year' => 2029,
            'organizational_unit_id' => $ccsUnit->id,
            'catalog_item_id' => $this->bondPaper->id,
            'quantity' => 60,
            'q1_qty' => 10,
            'q2_qty' => 20,
            'q3_qty' => 0,
            'q4_qty' => 30,
        ])->assertRedirect();
        $ppmp2 = Ppmp::latest('id')->firstOrFail();

        // Submit, validate, and approve both PPMPs
        foreach ([[$this->endUser, $ppmp1], [$ccsEndUser, $ppmp2]] as [$user, $ppmp]) {
            $this->actingAs($user)->post(route('ppmps.submit', $ppmp))->assertRedirect();
            $this->actingAs($this->procurement)->post(route('ppmps.validate', $ppmp), ['decision' => 'validated'])->assertRedirect();
            $this->actingAs($this->approver)->post(route('ppmps.approve', $ppmp), ['decision' => 'approved'])->assertRedirect();
        }

        // Consolidate into APP
        $this->actingAs($this->procurement)->post(route('apps.consolidate'), [
            'fiscal_year' => 2029,
            'app_type' => 'final',
        ])->assertRedirect();

        $app = AnnualProcurementPlan::latest('id')->with('items.ppmpLinks.ppmpItem')->firstOrFail();
        $appItem = $app->items->firstOrFail();

        // Consolidated totals: 100 + 60 = 160 | Q1: 35, Q2: 45, Q3: 25, Q4: 55 (zero duplicates!)
        $this->assertSame(160, (int) $appItem->total_quantity);
        $this->assertSame('Q1: 35 | Q2: 45 | Q3: 25 | Q4: 55', $appItem->schedule_notes);
        $this->assertSame(['q1' => 35, 'q2' => 45, 'q3' => 25, 'q4' => 55], $appItem->quarterlyTotals());
        $this->assertSame(2, $app->links()->count());

        // Print APP and APP Index show consolidated quarterly totals
        $this->actingAs($this->procurement)
            ->get(route('apps.print', $app))
            ->assertOk()
            ->assertSeeInOrder(['160', '35', '45', '25', '55']);

        $this->actingAs($this->procurement)
            ->get(route('apps.index'))
            ->assertOk()
            ->assertSee('35 / 45 / 25 / 55');
    }
}
