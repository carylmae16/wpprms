<?php

namespace Database\Seeders;

use App\Models\ApprovalRule;
use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'institution_name',
                'value' => 'WPPRMS Institution',
                'value_type' => 'string',
                'group' => 'general',
                'description' => 'Official institution name displayed on dashboards and printable government forms.',
            ],
            [
                'key' => 'institution_acronym',
                'value' => 'WPPRMS',
                'value_type' => 'string',
                'group' => 'general',
                'description' => 'Short acronym used in property numbers and headers.',
            ],
            [
                'key' => 'current_fiscal_year',
                'value' => '2026',
                'value_type' => 'integer',
                'group' => 'procurement',
                'description' => 'Default fiscal year for PPMP preparation and APP consolidation.',
            ],
            [
                'key' => 'catalog_price_validity_days',
                'value' => '180',
                'value_type' => 'integer',
                'group' => 'procurement',
                'description' => 'Maximum age in days before a Catalog Item pricing reference is flagged as Outdated (configurable per institutional policy).',
            ],
            [
                'key' => 'capitalization_threshold_php',
                'value' => '50000',
                'value_type' => 'decimal',
                'group' => 'property',
                'description' => 'COA Circular No. 2022-004 capitalization threshold in PHP. Equipment >= threshold uses PAR (PPE); below threshold uses ICS (Semi-Expendable).',
            ],
            [
                'key' => 'low_value_semi_expendable_threshold_php',
                'value' => '5000',
                'value_type' => 'decimal',
                'group' => 'property',
                'description' => 'Optional COA distinction between Low-Value (< P5,000) and High-Value (P5,000 to < P50,000) semi-expendable property.',
            ],
            [
                'key' => 'property_number_prefix',
                'value' => 'WPPRMS',
                'value_type' => 'string',
                'group' => 'property',
                'description' => 'Prefix used when generating official property numbers.',
            ],
        ];

        foreach ($settings as $setting) {
            SystemSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }

        // Configurable default approval rules (editable to match actual institutional delegation of authority)
        $rules = [
            ['ppmp', 1, 'ppmp.approve', null, null, 'all', true, 'Configurable PPMP final approval step.'],
            ['app', 1, 'app.approve', null, null, 'all', true, 'Configurable APP approval before publication.'],
            ['procurement_request', 1, 'pr.approve', null, null, 'all', true, 'Configurable Procurement Request approval step.'],
            ['iar', 1, 'iar.approve', null, null, 'all', true, 'Approving Authority review of Inspection and Acceptance Report.'],
            ['issuance', 1, 'issuance.approve', null, null, 'all', true, 'Configurable approval for equipment/supply issuance when required.'],
            ['disposal', 1, 'disposal.approve', null, null, 'all', true, 'Mandatory authorization before marking any property as officially disposed.'],
        ];

        foreach ($rules as [$module, $step, $perm, $min, $max, $scope, $required, $notes]) {
            ApprovalRule::updateOrCreate(
                ['module_type' => $module, 'step_order' => $step],
                [
                    'approver_permission' => $perm,
                    'min_amount' => $min,
                    'max_amount' => $max,
                    'organizational_unit_scope' => $scope,
                    'is_required' => $required,
                    'is_active' => true,
                    'notes' => $notes,
                ]
            );
        }
    }
}
