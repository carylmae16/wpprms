<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\CatalogItem;
use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class Phase1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_exactly_five_primary_roles_are_seeded(): void
    {
        $this->assertSame(5, Role::count());

        $slugs = Role::orderBy('id')->pluck('slug')->all();
        $this->assertSame([
            Role::SYSTEM_ADMIN,
            Role::REQUESTING_OFFICE,
            Role::PROCUREMENT_BAC,
            Role::SUPPLY_CUSTODIAN,
            Role::APPROVING_AUTHORITY,
        ], $slugs);
    }

    public function test_system_admin_does_not_receive_approval_permissions_and_cannot_be_granted_them(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();

        foreach (['ppmp.approve', 'app.approve', 'pr.approve', 'iar.approve', 'issuance.approve', 'disposal.approve'] as $approvalPerm) {
            $this->assertFalse($admin->hasPermission($approvalPerm), "Admin should not hold {$approvalPerm}");
        }

        $adminRole = Role::where('slug', Role::SYSTEM_ADMIN)->firstOrFail();
        $disposalApprovePerm = Permission::where('slug', 'disposal.approve')->firstOrFail();

        $response = $this->actingAs($admin)->put(route('admin.roles.update', $adminRole), [
            'permissions' => [$disposalApprovePerm->id],
        ]);

        $response->assertSessionHasErrors('permissions');
        $this->assertFalse($admin->fresh()->hasPermission('disposal.approve'));
    }

    public function test_procurement_unit_and_bac_secretariat_permissions_are_configurable_within_role_three(): void
    {
        $procurementUser = User::where('email', 'procurement@wpprms.local')->firstOrFail();
        $bacUser = User::where('email', 'bac@wpprms.local')->firstOrFail();

        $this->assertTrue($procurementUser->hasRole(Role::PROCUREMENT_BAC));
        $this->assertTrue($bacUser->hasRole(Role::PROCUREMENT_BAC));

        $this->assertTrue($procurementUser->hasPermission('ppmp.validate'));
        $this->assertTrue($procurementUser->hasPermission('app.create'));

        // BAC Secretariat user has Procurement Unit validation revoked via user_permissions override
        $this->assertFalse($bacUser->hasPermission('ppmp.validate'));
        $this->assertFalse($bacUser->hasPermission('app.create'));
        $this->assertTrue($bacUser->hasPermission('bac.manage_docs'));
        $this->assertTrue($bacUser->hasPermission('po.create'));
    }

    public function test_maker_checker_blocks_approving_own_transaction(): void
    {
        $approver = User::where('email', 'approver@wpprms.local')->firstOrFail();
        $endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();

        $this->assertTrue($approver->canApproveRecord('disposal.approve', $endUser->id));
        $this->assertFalse($approver->canApproveRecord('disposal.approve', $approver->id));
    }

    public function test_login_logout_and_audit_log_immutability(): void
    {
        $response = $this->post(route('login.attempt'), [
            'email' => 'admin@wpprms.local',
            'password' => 'password123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login']);

        $log = AuditLog::firstOrFail();

        $this->expectException(LogicException::class);
        $log->update(['action' => 'tampered']);
    }

    public function test_audit_log_cannot_be_deleted(): void
    {
        $this->post(route('login.attempt'), [
            'email' => 'admin@wpprms.local',
            'password' => 'password123',
        ]);

        $log = AuditLog::firstOrFail();

        $this->expectException(LogicException::class);
        $log->delete();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $user->update(['is_active' => false]);

        $response = $this->post(route('login.attempt'), [
            'email' => 'enduser@wpprms.local',
            'password' => 'password123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_rbac_blocks_end_user_from_admin_pages_and_allows_admin(): void
    {
        $endUser = User::where('email', 'enduser@wpprms.local')->firstOrFail();
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();

        $this->actingAs($endUser)
            ->get(route('admin.users.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('User Management');

        $this->actingAs($endUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Requesting Office / End-User');
    }

    public function test_duplicate_user_account_for_same_employee_is_prevented(): void
    {
        $admin = User::where('email', 'admin@wpprms.local')->firstOrFail();
        $existingEmployee = Employee::where('employee_no', 'EMP-2026-002')->firstOrFail();
        $role = Role::where('slug', Role::REQUESTING_OFFICE)->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.users.store'), [
            'employee_id' => $existingEmployee->id,
            'role_id' => $role->id,
            'name' => 'Duplicate Juan',
            'email' => 'duplicate@wpprms.local',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertSessionHasErrors('employee_id');
    }

    public function test_coa_circular_2022_004_recommended_document_types(): void
    {
        $consumable = CatalogItem::where('item_code', 'SUP-0001')->firstOrFail();
        $semiExpendable = CatalogItem::where('item_code', 'SEMI-0001')->firstOrFail();
        $ppe = CatalogItem::where('item_code', 'PPE-0001')->firstOrFail();

        $this->assertSame('RIS', $consumable->recommendedDocumentType());
        $this->assertSame('ICS', $semiExpendable->recommendedDocumentType());
        $this->assertSame('PAR', $ppe->recommendedDocumentType());
    }
}
