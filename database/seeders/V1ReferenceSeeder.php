<?php

namespace Database\Seeders;

use App\Models\BudgetAllocation;
use App\Models\DivisionCategory;
use App\Models\OrganizationalUnit;
use App\Models\ProcurementMode;
use App\Models\SystemSetting;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use Illuminate\Database\Seeder;

class V1ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $divisions = [
            ['code' => 'DIV-EXEC', 'name' => 'Executive & Administrative Division', 'description' => 'Office of the President and administrative offices'],
            ['code' => 'DIV-ACAD', 'name' => 'Academic Affairs Division', 'description' => 'Colleges and academic departments'],
            ['code' => 'DIV-FIN', 'name' => 'Finance & Budget Division', 'description' => 'Accounting, Budget, and Cashiering offices'],
            ['code' => 'DIV-PROC', 'name' => 'Procurement & Supply Division', 'description' => 'Procurement Unit, BAC Secretariat, and Supply Office'],
        ];
        foreach ($divisions as $div) {
            DivisionCategory::updateOrCreate(['code' => $div['code']], $div + ['is_active' => true]);
        }

        $modes = [
            ['code' => 'PM-CB', 'name' => 'Competitive Bidding', 'description' => 'Standard public bidding under RA 12009'],
            ['code' => 'PM-SVP', 'name' => 'Small Value Procurement', 'description' => 'Alternative mode for eligible thresholds'],
            ['code' => 'PM-SHOP', 'name' => 'Shopping', 'description' => 'Ordinary/regular office supplies & equipment'],
            ['code' => 'PM-DC', 'name' => 'Direct Contracting', 'description' => 'Single-source proprietary or exclusive items'],
            ['code' => 'PM-NP', 'name' => 'Negotiated Procurement', 'description' => 'Agency-to-Agency or emergency cases'],
        ];
        foreach ($modes as $mode) {
            ProcurementMode::updateOrCreate(['code' => $mode['code']], $mode + ['is_active' => true]);
        }

        $uoms = [
            ['code' => 'UOM-UNIT', 'name' => 'Unit', 'abbreviation' => 'unit'],
            ['code' => 'UOM-SET', 'name' => 'Set', 'abbreviation' => 'set'],
            ['code' => 'UOM-REAM', 'name' => 'Ream', 'abbreviation' => 'ream'],
            ['code' => 'UOM-BOX', 'name' => 'Box', 'abbreviation' => 'box'],
            ['code' => 'UOM-PC', 'name' => 'Piece', 'abbreviation' => 'pc'],
            ['code' => 'UOM-PACK', 'name' => 'Pack', 'abbreviation' => 'pack'],
        ];
        foreach ($uoms as $uom) {
            UnitOfMeasurement::updateOrCreate(['code' => $uom['code']], $uom + ['is_active' => true]);
        }

        // Seed PPMP Submission Deadline setting
        SystemSetting::updateOrCreate(
            ['key' => 'ppmp_submission_deadline'],
            [
                'value' => '2026-12-15',
                'value_type' => 'string',
                'group' => 'procurement',
                'description' => 'Official institutional deadline for End-User Unit PPMP submissions.',
            ]
        );

        // Seed sample FY 2026 Budget Allocations
        $admin = User::where('email', 'admin@wpprms.local')->first();
        $unitBudgets = [
            'FIN-ACCT' => 500000.00,
            'COL-CCS' => 850000.00,
            'ADMIN-ICT' => 600000.00,
            'SUPPLY-OFF' => 350000.00,
        ];

        foreach ($unitBudgets as $code => $amount) {
            $unit = OrganizationalUnit::where('code', $code)->first();
            if ($unit) {
                BudgetAllocation::updateOrCreate(
                    [
                        'fiscal_year' => 2026,
                        'organizational_unit_id' => $unit->id,
                        'fund_source' => 'General Appropriations Act (GAA)',
                    ],
                    [
                        'allocated_amount' => $amount,
                        'remarks' => 'FY 2026 Annual Operating Budget Allocation',
                        'created_by_user_id' => $admin?->id,
                    ]
                );
            }
        }
    }
}
