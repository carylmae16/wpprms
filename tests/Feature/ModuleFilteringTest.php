<?php

namespace Tests\Feature;

use App\Models\CatalogItem;
use App\Models\ItemCategory;
use App\Models\OrganizationalUnit;
use App\Models\Ppmp;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleFilteringTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_catalog_filters_by_item_type_coa_shorthand_search_and_pricing_status(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();

        $consumable = CatalogItem::where('item_type', CatalogItem::TYPE_CONSUMABLE)->firstOrFail();
        $ppe = CatalogItem::where('item_type', CatalogItem::TYPE_PPE)->firstOrFail();

        // Dropdown classification filter
        $this->actingAs($admin)
            ->get(route('catalog.index', ['item_type' => CatalogItem::TYPE_CONSUMABLE]))
            ->assertOk()
            ->assertSee($consumable->item_code)
            ->assertDontSee($ppe->item_code);

        // COA form shorthand search (RIS -> consumable, PAR -> ppe)
        $this->actingAs($admin)
            ->get(route('catalog.index', ['search' => 'RIS']))
            ->assertOk()
            ->assertSee($consumable->item_code)
            ->assertDontSee($ppe->item_code);

        $this->actingAs($admin)
            ->get(route('catalog.index', ['search' => 'PAR']))
            ->assertOk()
            ->assertSee($ppe->item_code)
            ->assertDontSee($consumable->item_code);

        // Pricing verification status filter
        $consumable->update([
            'pricing_reference_type' => null,
            'price_reference_date' => null,
        ]);
        $ppe->update([
            'pricing_reference_type' => 'ps_dbm',
            'price_reference_date' => now()->toDateString(),
        ]);

        $this->actingAs($admin)
            ->get(route('catalog.index', ['pricing_status' => 'missing_reference']))
            ->assertOk()
            ->assertSee($consumable->item_code)
            ->assertDontSee($ppe->item_code);

        $this->actingAs($admin)
            ->get(route('catalog.index', ['pricing_status' => 'verified']))
            ->assertOk()
            ->assertSee($ppe->item_code)
            ->assertDontSee($consumable->item_code);
    }

    public function test_ppmp_status_filter_works(): void
    {
        $bac = User::where('email', 'bac@wpprms.local')->firstOrFail();
        $unit = OrganizationalUnit::firstOrFail();

        $approvedPpmp = Ppmp::create([
            'ppmp_no' => 'PPMP-2026-TEST-APP',
            'fiscal_year' => 2026,
            'organizational_unit_id' => $unit->id,
            'prepared_by_user_id' => $bac->id,
            'status' => 'approved',
            'total_estimated_budget' => 10000,
        ]);
        $draftPpmp = Ppmp::create([
            'ppmp_no' => 'PPMP-2026-TEST-DRF',
            'fiscal_year' => 2026,
            'organizational_unit_id' => $unit->id,
            'prepared_by_user_id' => $bac->id,
            'status' => 'draft',
            'total_estimated_budget' => 5000,
        ]);

        $this->actingAs($bac)
            ->get(route('ppmps.index', ['status' => 'approved']))
            ->assertOk()
            ->assertSee($approvedPpmp->ppmp_no)
            ->assertDontSee($draftPpmp->ppmp_no);
    }

    public function test_admin_users_employees_org_units_and_audit_logs_filters_work(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();
        $bacRole = Role::where('slug', Role::PROCUREMENT_BAC)->firstOrFail();
        $unit = OrganizationalUnit::firstOrFail();

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role_id' => $bacRole->id]))
            ->assertOk()
            ->assertSee('bac@wpprms.local')
            ->assertDontSee('admin@wpprms.local');

        $this->actingAs($admin)
            ->get(route('admin.employees.index', ['organizational_unit_id' => $unit->id]))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.org-units.index', ['search' => $unit->code]))
            ->assertOk()
            ->assertSee($unit->code);

        $this->actingAs($admin)
            ->get(route('admin.audit-logs.index', ['user_id' => $admin->id]))
            ->assertOk();
    }

    public function test_catalog_item_code_auto_generates_when_left_blank_and_accepts_manual_override(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();
        $category = ItemCategory::firstOrFail();

        $this->actingAs($admin)
            ->post(route('catalog.store'), [
                'category_id' => $category->id,
                'item_code' => '',
                'name' => 'Auto Coded Stapler',
                'unit_of_measure' => 'piece',
                'item_type' => CatalogItem::TYPE_CONSUMABLE,
                'default_unit_cost' => 150,
                'reorder_level' => 5,
            ])
            ->assertRedirect(route('catalog.index'));

        $this->assertDatabaseHas('catalog_items', [
            'name' => 'Auto Coded Stapler',
            'item_code' => 'SUP-0003',
        ]);

        $this->actingAs($admin)
            ->post(route('catalog.store'), [
                'category_id' => $category->id,
                'item_code' => '',
                'name' => 'Auto Coded Projector',
                'unit_of_measure' => 'unit',
                'item_type' => CatalogItem::TYPE_PPE,
                'default_unit_cost' => 65000,
                'reorder_level' => 0,
            ])
            ->assertRedirect(route('catalog.index'));

        $this->assertDatabaseHas('catalog_items', [
            'name' => 'Auto Coded Projector',
            'item_code' => 'PPE-0002',
        ]);

        $this->actingAs($admin)
            ->post(route('catalog.store'), [
                'category_id' => $category->id,
                'item_code' => 'PSDBM-9999',
                'name' => 'Manual Code Item',
                'unit_of_measure' => 'box',
                'item_type' => CatalogItem::TYPE_SEMI_EXPENDABLE,
                'default_unit_cost' => 5000,
                'reorder_level' => 1,
            ])
            ->assertRedirect(route('catalog.index'));

        $this->assertDatabaseHas('catalog_items', [
            'name' => 'Manual Code Item',
            'item_code' => 'PSDBM-9999',
        ]);
    }
}
