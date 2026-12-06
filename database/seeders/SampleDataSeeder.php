<?php

namespace Database\Seeders;

use App\Models\CatalogItem;
use App\Models\Employee;
use App\Models\ItemCategory;
use App\Models\OrganizationalUnit;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        // Organizational Units (supports multi-campus / department hierarchy)
        $mainCampus = OrganizationalUnit::updateOrCreate(
            ['code' => 'MAIN-CAMPUS'],
            ['name' => 'Main Campus', 'unit_type' => 'campus', 'is_active' => true]
        );

        $units = [
            ['code' => 'ADMIN-PRES', 'name' => 'Office of the President', 'unit_type' => 'office', 'parent_id' => $mainCampus->id],
            ['code' => 'ADMIN-ICT', 'name' => 'Management Information Systems Office', 'unit_type' => 'office', 'parent_id' => $mainCampus->id],
            ['code' => 'FIN-ACCT', 'name' => 'Accounting Office', 'unit_type' => 'office', 'parent_id' => $mainCampus->id],
            ['code' => 'PROC-UNIT', 'name' => 'Procurement Unit & BAC Secretariat', 'unit_type' => 'office', 'parent_id' => $mainCampus->id],
            ['code' => 'SUPPLY-OFF', 'name' => 'Supply and Property Management Office', 'unit_type' => 'office', 'parent_id' => $mainCampus->id],
            ['code' => 'COL-CCS', 'name' => 'College of Computer Studies', 'unit_type' => 'college', 'parent_id' => $mainCampus->id],
        ];

        $unitMap = ['MAIN-CAMPUS' => $mainCampus];
        foreach ($units as $u) {
            $unitMap[$u['code']] = OrganizationalUnit::updateOrCreate(['code' => $u['code']], $u + ['is_active' => true]);
        }

        // Sample Employees & Linked User Accounts (1 account per employee, 5 primary roles)
        $roleMap = Role::pluck('id', 'slug');

        $demoUsers = [
            [
                'employee_no' => 'EMP-2026-001',
                'first_name' => 'System',
                'last_name' => 'Administrator',
                'position' => 'Information Systems Analyst',
                'unit_code' => 'ADMIN-ICT',
                'email' => 'admin@wpprms.local',
                'role_slug' => Role::SYSTEM_ADMIN,
            ],
            [
                'employee_no' => 'EMP-2026-002',
                'first_name' => 'Juan',
                'last_name' => 'Dela Cruz',
                'position' => 'Accountant II',
                'unit_code' => 'FIN-ACCT',
                'email' => 'enduser@wpprms.local',
                'role_slug' => Role::REQUESTING_OFFICE,
            ],
            [
                'employee_no' => 'EMP-2026-003',
                'first_name' => 'Elena',
                'last_name' => 'Reyes',
                'position' => 'Administrative Officer IV (Procurement)',
                'unit_code' => 'PROC-UNIT',
                'email' => 'procurement@wpprms.local',
                'role_slug' => Role::PROCUREMENT_BAC,
            ],
            [
                'employee_no' => 'EMP-2026-004',
                'first_name' => 'Marco',
                'last_name' => 'Villanueva',
                'position' => 'Supply Officer III',
                'unit_code' => 'SUPPLY-OFF',
                'email' => 'custodian@wpprms.local',
                'role_slug' => Role::SUPPLY_CUSTODIAN,
            ],
            [
                'employee_no' => 'EMP-2026-005',
                'first_name' => 'Dr. Roberto',
                'last_name' => 'Mendoza',
                'position' => 'Vice President for Administration & Finance',
                'unit_code' => 'ADMIN-PRES',
                'email' => 'approver@wpprms.local',
                'role_slug' => Role::APPROVING_AUTHORITY,
            ],
        ];

        foreach ($demoUsers as $d) {
            $employee = Employee::updateOrCreate(
                ['employee_no' => $d['employee_no']],
                [
                    'organizational_unit_id' => $unitMap[$d['unit_code']]->id,
                    'first_name' => $d['first_name'],
                    'last_name' => $d['last_name'],
                    'position' => $d['position'],
                    'email' => $d['email'],
                    'employment_status' => 'active',
                    'is_active' => true,
                ]
            );

            User::updateOrCreate(
                ['email' => $d['email']],
                [
                    'employee_id' => $employee->id,
                    'role_id' => $roleMap[$d['role_slug']],
                    'name' => $employee->full_name,
                    'password' => 'password123',
                    'is_active' => true,
                ]
            );
        }

        // Additional employee without login yet (demonstrates employees can hold property accountability cleanly)
        Employee::updateOrCreate(
            ['employee_no' => 'EMP-2026-006'],
            [
                'organizational_unit_id' => $unitMap['FIN-ACCT']->id,
                'first_name' => 'Maria',
                'last_name' => 'Santos',
                'position' => 'Administrative Assistant II',
                'email' => 'maria.santos@wpprms.local',
                'employment_status' => 'active',
                'is_active' => true,
            ]
        );

        // Demonstrate configurable BAC Secretariat user (Role 3 with Procurement Unit validation revoked)
        $bacEmp = Employee::updateOrCreate(
            ['employee_no' => 'EMP-2026-007'],
            [
                'organizational_unit_id' => $unitMap['PROC-UNIT']->id,
                'first_name' => 'Carlo',
                'last_name' => 'Bautista',
                'position' => 'BAC Secretariat Staff',
                'email' => 'bac@wpprms.local',
                'employment_status' => 'active',
                'is_active' => true,
            ]
        );

        $bacUser = User::updateOrCreate(
            ['email' => 'bac@wpprms.local'],
            [
                'employee_id' => $bacEmp->id,
                'role_id' => $roleMap[Role::PROCUREMENT_BAC],
                'name' => $bacEmp->full_name,
                'password' => 'password123',
                'is_active' => true,
            ]
        );

        // Revoke PPMP validation/APP consolidation for BAC-only staff as an example of configurable permissions
        $unitOnlyPermIds = Permission::whereIn('slug', ['ppmp.validate', 'ppmp.return', 'app.create'])->pluck('id');
        foreach ($unitOnlyPermIds as $permId) {
            $bacUser->customPermissions()->syncWithoutDetaching([
                $permId => ['is_granted' => false],
            ]);
        }

        // Sample Item Categories & Standardized Catalog Items
        $categories = [
            ['code' => 'CAT-OFF', 'name' => 'Office Supplies', 'default_item_type' => CatalogItem::TYPE_CONSUMABLE, 'coa_account_code' => '10404010'],
            ['code' => 'CAT-SEMI-ICT', 'name' => 'Semi-Expendable ICT Equipment', 'default_item_type' => CatalogItem::TYPE_SEMI_EXPENDABLE, 'coa_account_code' => '10405030'],
            ['code' => 'CAT-PPE-ICT', 'name' => 'ICT Equipment (PPE)', 'default_item_type' => CatalogItem::TYPE_PPE, 'coa_account_code' => '10605030'],
            ['code' => 'CAT-FURN', 'name' => 'Furniture and Fixtures', 'default_item_type' => CatalogItem::TYPE_SEMI_EXPENDABLE, 'coa_account_code' => '10406010'],
        ];

        $catMap = [];
        foreach ($categories as $c) {
            $catMap[$c['code']] = ItemCategory::updateOrCreate(['code' => $c['code']], $c + ['is_active' => true]);
        }

        $items = [
            ['item_code' => 'SUP-0001', 'category' => 'CAT-OFF', 'name' => 'Bond Paper A4 (80gsm)', 'specifications' => '500 sheets per ream, substance 20 / 80gsm', 'unit_of_measure' => 'ream', 'item_type' => CatalogItem::TYPE_CONSUMABLE, 'default_unit_cost' => 240.00, 'reorder_level' => 20],
            ['item_code' => 'SUP-0002', 'category' => 'CAT-OFF', 'name' => 'Sign Pen Black (0.5mm)', 'specifications' => 'Liquid gel ink, box of 12', 'unit_of_measure' => 'box', 'item_type' => CatalogItem::TYPE_CONSUMABLE, 'default_unit_cost' => 360.00, 'reorder_level' => 10],
            ['item_code' => 'SEMI-0001', 'category' => 'CAT-SEMI-ICT', 'name' => 'All-in-One Ink Tank Printer', 'specifications' => 'Print/Scan/Copy, Wi-Fi enabled', 'unit_of_measure' => 'unit', 'item_type' => CatalogItem::TYPE_SEMI_EXPENDABLE, 'default_unit_cost' => 14500.00, 'reorder_level' => 2],
            ['item_code' => 'SEMI-0002', 'category' => 'CAT-FURN', 'name' => 'Ergonomic Office Chair', 'specifications' => 'Mesh back, hydraulic height adjustment', 'unit_of_measure' => 'unit', 'item_type' => CatalogItem::TYPE_SEMI_EXPENDABLE, 'default_unit_cost' => 6500.00, 'reorder_level' => 3],
            ['item_code' => 'PPE-0001', 'category' => 'CAT-PPE-ICT', 'name' => 'Desktop Computer Set', 'specifications' => 'Core i7, 16GB RAM, 512GB NVMe SSD, 24-inch Monitor, UPS', 'unit_of_measure' => 'set', 'item_type' => CatalogItem::TYPE_PPE, 'default_unit_cost' => 58000.00, 'reorder_level' => 1],
        ];

        foreach ($items as $item) {
            CatalogItem::updateOrCreate(
                ['item_code' => $item['item_code']],
                [
                    'category_id' => $catMap[$item['category']]->id,
                    'name' => $item['name'],
                    'specifications' => $item['specifications'],
                    'unit_of_measure' => $item['unit_of_measure'],
                    'item_type' => $item['item_type'],
                    'default_unit_cost' => $item['default_unit_cost'],
                    'reorder_level' => $item['reorder_level'],
                    'is_active' => true,
                ]
            );
        }
    }
}
