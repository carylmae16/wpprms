<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleAndPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Exactly five initial primary roles
        $rolesData = [
            [
                'slug' => Role::SYSTEM_ADMIN,
                'name' => 'System Administrator',
                'description' => 'Manages user accounts, roles, permissions, organizational units, employee records, settings, and audit logs. Does not automatically approve procurement, acceptance, issuance, or disposal transactions.',
            ],
            [
                'slug' => Role::REQUESTING_OFFICE,
                'name' => 'Requesting Office / End-User',
                'description' => 'Prepares PPMPs and procurement requests, monitors request status, requests supplies/equipment, acknowledges receipt, holds equipment accountability, and reports/surrenders unserviceable items.',
            ],
            [
                'slug' => Role::PROCUREMENT_BAC,
                'name' => 'Procurement / BAC Personnel',
                'description' => 'Validates and reviews PPMPs, consolidates approved PPMPs into the APP, monitors procurement requests, and manages authorized Procurement Unit and BAC Secretariat workflows.',
            ],
            [
                'slug' => Role::SUPPLY_CUSTODIAN,
                'name' => 'Supply & Property Custodian',
                'description' => 'Records deliveries and IARs, maintains inventory stock and property registries, processes issuance (RIS/ICS/PAR), tracks accountability and returns, and prepares disposal records.',
            ],
            [
                'slug' => Role::APPROVING_AUTHORITY,
                'name' => 'Approving Authority',
                'description' => 'Reviews and authorizes designated procurement, IAR, issuance, and disposal transactions according to institutional delegated authority.',
            ],
        ];

        $roles = [];
        foreach ($rolesData as $roleData) {
            $roles[$roleData['slug']] = Role::updateOrCreate(
                ['slug' => $roleData['slug']],
                [
                    'name' => $roleData['name'],
                    'description' => $roleData['description'],
                    'is_system_role' => true,
                ]
            );
        }

        $permissionsData = [
            // Core Admin
            ['users.view', 'View Users', 'admin', 'view', 'general'],
            ['users.create', 'Create Users', 'admin', 'create', 'general'],
            ['users.edit', 'Edit Users & Roles', 'admin', 'edit', 'general'],
            ['users.process', 'Activate / Deactivate Users', 'admin', 'process', 'general'],
            ['roles.view', 'View Roles & Permissions', 'admin', 'view', 'general'],
            ['roles.edit', 'Configure Role & User Permissions', 'admin', 'edit', 'general'],
            ['org_units.view', 'View Organizational Units', 'admin', 'view', 'general'],
            ['org_units.create', 'Create Organizational Units', 'admin', 'create', 'general'],
            ['org_units.edit', 'Edit Organizational Units', 'admin', 'edit', 'general'],
            ['employees.view', 'View Employees', 'admin', 'view', 'general'],
            ['employees.create', 'Create Employees', 'admin', 'create', 'general'],
            ['employees.edit', 'Edit Employees', 'admin', 'edit', 'general'],
            ['settings.view', 'View System Settings', 'admin', 'view', 'general'],
            ['settings.edit', 'Edit System Settings', 'admin', 'edit', 'general'],
            ['audit_logs.view', 'View Audit Logs', 'admin', 'view', 'general'],

            // Shared Catalog
            ['catalog.view', 'View Item Catalog', 'catalog', 'view', 'general'],
            ['catalog.create', 'Create Catalog Items', 'catalog', 'create', 'general'],
            ['catalog.edit', 'Edit Catalog Items', 'catalog', 'edit', 'general'],

            // Version 1 - PPMP
            ['ppmp.view', 'View PPMPs', 'ppmp', 'view', 'general'],
            ['ppmp.create', 'Create PPMPs', 'ppmp', 'create', 'general'],
            ['ppmp.edit', 'Edit Draft/Returned PPMPs', 'ppmp', 'edit', 'general'],
            ['ppmp.submit', 'Submit PPMPs', 'ppmp', 'submit', 'general'],
            ['ppmp.validate', 'Check & Validate PPMPs', 'ppmp', 'process', 'procurement_unit'],
            ['ppmp.return', 'Return PPMPs for Correction', 'ppmp', 'reject', 'procurement_unit'],
            ['ppmp.review', 'Review Verified PPMPs', 'ppmp', 'process', 'procurement_unit'],
            ['ppmp.approve', 'Approve PPMPs', 'ppmp', 'approve', 'approval_scope'],
            ['ppmp.reject', 'Reject PPMPs', 'ppmp', 'reject', 'approval_scope'],

            // Version 1 - APP Consolidation
            ['app.view', 'View Consolidated APPs', 'app', 'view', 'general'],
            ['app.create', 'Create & Consolidate APP', 'app', 'create', 'procurement_unit'],
            ['app.edit', 'Edit Draft APP', 'app', 'edit', 'procurement_unit'],
            ['app.submit', 'Submit APP for Approval', 'app', 'submit', 'procurement_unit'],
            ['app.approve', 'Approve Consolidated APP', 'app', 'approve', 'approval_scope'],
            ['app.reject', 'Reject Consolidated APP', 'app', 'reject', 'approval_scope'],

            // Version 1 - Procurement Request, BAC & PO Monitoring
            ['pr.view', 'View Procurement Requests', 'procurement_request', 'view', 'general'],
            ['pr.create', 'Create Procurement Requests', 'procurement_request', 'create', 'general'],
            ['pr.edit', 'Edit Draft Procurement Requests', 'procurement_request', 'edit', 'general'],
            ['pr.submit', 'Submit Procurement Requests', 'procurement_request', 'submit', 'general'],
            ['pr.process', 'Monitor & Process Procurement Requests', 'procurement_request', 'process', 'procurement_unit'],
            ['pr.approve', 'Approve Procurement Requests', 'procurement_request', 'approve', 'approval_scope'],
            ['pr.reject', 'Reject Procurement Requests', 'procurement_request', 'reject', 'approval_scope'],
            ['bac.manage_docs', 'Manage BAC Documentation & Milestones', 'bac', 'process', 'bac_secretariat'],
            ['po.view', 'View Purchase Orders', 'purchase_order', 'view', 'general'],
            ['po.create', 'Create Purchase Orders', 'purchase_order', 'create', 'bac_secretariat'],
            ['po.edit', 'Edit Purchase Orders', 'purchase_order', 'edit', 'bac_secretariat'],
            ['po.approve', 'Approve Purchase Orders', 'purchase_order', 'approve', 'approval_scope'],

            // Version 2 - Deliveries, IAR & Inventory
            ['delivery.view', 'View Deliveries', 'inventory', 'view', 'general'],
            ['delivery.create', 'Record PO Deliveries', 'inventory', 'create', 'general'],
            ['iar.view', 'View IAR Records', 'inventory', 'view', 'general'],
            ['iar.create', 'Prepare IAR Records', 'inventory', 'create', 'general'],
            ['iar.process', 'Record Inspection & Acceptance', 'inventory', 'process', 'general'],
            ['iar.approve', 'Review & Approve IAR Records', 'inventory', 'approve', 'approval_scope'],
            ['iar.reject', 'Reject IAR Records', 'inventory', 'reject', 'approval_scope'],
            ['inventory.view', 'View Inventory & Property Registry', 'inventory', 'view', 'general'],
            ['inventory.edit', 'Update Stock & Property Numbers', 'inventory', 'edit', 'general'],

            // Version 2 - Issuance & Accountability
            ['issuance_request.view', 'View Issuance Requests', 'issuance', 'view', 'general'],
            ['issuance_request.create', 'Create Issuance Requests', 'issuance', 'create', 'general'],
            ['issuance_request.edit', 'Edit Draft Issuance Requests', 'issuance', 'edit', 'general'],
            ['issuance_request.submit', 'Submit Issuance Requests', 'issuance', 'submit', 'general'],
            ['issuance_request.process', 'Check Availability & Process Issuance Requests', 'issuance', 'process', 'general'],
            ['issuance.approve', 'Approve Issuance Transactions', 'issuance', 'approve', 'approval_scope'],
            ['issuance.reject', 'Reject Issuance Requests', 'issuance', 'reject', 'approval_scope'],
            ['issuance.view', 'View Issuance Documents (RIS/ICS/PAR)', 'issuance', 'view', 'general'],
            ['issuance.create', 'Issue Supplies & Equipment', 'issuance', 'create', 'general'],
            ['issuance.acknowledge', 'Acknowledge Receipt Electronically', 'issuance', 'process', 'general'],
            ['property.return', 'Process Equipment Returns & Transfers', 'issuance', 'process', 'general'],

            // Version 2 - Disposal
            ['disposal.view', 'View Disposal Records', 'disposal', 'view', 'general'],
            ['disposal.create', 'Report & Surrender Unserviceable Items', 'disposal', 'create', 'general'],
            ['disposal.submit', 'Submit Disposal Batch', 'disposal', 'submit', 'general'],
            ['disposal.process', 'Record Inspection Findings & Execute Authorized Disposal', 'disposal', 'process', 'general'],
            ['disposal.approve', 'Authorize Property Disposal', 'disposal', 'approve', 'approval_scope'],
            ['disposal.reject', 'Reject Disposal Request', 'disposal', 'reject', 'approval_scope'],

            // Reports
            ['reports.procurement', 'View Procurement Reports (V1)', 'reports', 'view', 'general'],
            ['reports.property', 'View Inventory, Issuance & Disposal Reports (V2)', 'reports', 'view', 'general'],
            ['reports.executive', 'View Executive & Approval Reports', 'reports', 'view', 'general'],
        ];

        $permissionIds = [];
        foreach ($permissionsData as [$slug, $name, $module, $action, $groupTag]) {
            $perm = Permission::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'module' => $module,
                    'action' => $action,
                    'group_tag' => $groupTag,
                ]
            );
            $permissionIds[$slug] = $perm->id;
        }

        // Strict default permission map per primary role
        $rolePermissionMap = [
            // Role 1: System Administrator — NO transaction approvals granted!
            Role::SYSTEM_ADMIN => [
                'users.view', 'users.create', 'users.edit', 'users.process',
                'roles.view', 'roles.edit',
                'org_units.view', 'org_units.create', 'org_units.edit',
                'employees.view', 'employees.create', 'employees.edit',
                'settings.view', 'settings.edit',
                'audit_logs.view',
                'catalog.view', 'catalog.create', 'catalog.edit',
            ],

            // Role 2: Requesting Office / End-User
            Role::REQUESTING_OFFICE => [
                'org_units.view', 'employees.view', 'catalog.view',
                'ppmp.view', 'ppmp.create', 'ppmp.edit', 'ppmp.submit',
                'app.view',
                'pr.view', 'pr.create', 'pr.edit', 'pr.submit',
                'delivery.view', 'inventory.view',
                'issuance_request.view', 'issuance_request.create', 'issuance_request.edit', 'issuance_request.submit',
                'issuance.view', 'issuance.acknowledge',
                'disposal.view', 'disposal.create', 'disposal.submit',
                'reports.procurement',
            ],

            // Role 3: Procurement / BAC Personnel (Procurement Unit + BAC sub-permissions can be tuned per user)
            Role::PROCUREMENT_BAC => [
                'org_units.view', 'employees.view',
                'catalog.view', 'catalog.create', 'catalog.edit',
                'ppmp.view', 'ppmp.validate', 'ppmp.return', 'ppmp.review',
                'app.view', 'app.create', 'app.edit', 'app.submit',
                'pr.view', 'pr.process',
                'bac.manage_docs',
                'po.view', 'po.create', 'po.edit',
                'delivery.view', 'iar.view',
                'reports.procurement',
            ],

            // Role 4: Supply & Property Custodian
            Role::SUPPLY_CUSTODIAN => [
                'org_units.view', 'employees.view',
                'catalog.view', 'catalog.create', 'catalog.edit',
                'pr.view', 'po.view',
                'delivery.view', 'delivery.create',
                'iar.view', 'iar.create', 'iar.process',
                'inventory.view', 'inventory.edit',
                'issuance_request.view', 'issuance_request.process',
                'issuance.view', 'issuance.create',
                'property.return',
                'disposal.view', 'disposal.create', 'disposal.submit', 'disposal.process',
                'reports.property',
            ],

            // Role 5: Approving Authority (Individual scopes can be restricted/delegated per user)
            Role::APPROVING_AUTHORITY => [
                'org_units.view', 'employees.view', 'catalog.view', 'audit_logs.view',
                'ppmp.view', 'ppmp.approve', 'ppmp.reject',
                'app.view', 'app.approve', 'app.reject',
                'pr.view', 'pr.approve', 'pr.reject',
                'po.view', 'po.approve',
                'delivery.view', 'iar.view', 'iar.approve', 'iar.reject',
                'inventory.view',
                'issuance_request.view', 'issuance.view', 'issuance.approve', 'issuance.reject',
                'disposal.view', 'disposal.approve', 'disposal.reject',
                'reports.procurement', 'reports.property', 'reports.executive',
            ],
        ];

        foreach ($rolePermissionMap as $roleSlug => $permSlugs) {
            $ids = collect($permSlugs)->map(fn (string $slug) => $permissionIds[$slug])->all();
            $roles[$roleSlug]->permissions()->sync($ids);
        }
    }
}
