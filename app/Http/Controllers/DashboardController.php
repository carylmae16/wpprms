<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CatalogItem;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load(['role', 'employee.organizationalUnit']);

        $stats = [
            'fiscal_year' => SystemSetting::getValue('current_fiscal_year', 2026),
            'capitalization_threshold' => SystemSetting::getValue('capitalization_threshold_php', 50000),
            'users_count' => User::where('is_active', true)->count(),
            'employees_count' => Employee::where('is_active', true)->count(),
            'org_units_count' => OrganizationalUnit::where('is_active', true)->count(),
            'catalog_items_count' => CatalogItem::where('is_active', true)->count(),
            'ppmps_count' => DB::table('ppmps')->count(),
            'prs_count' => DB::table('procurement_requests')->count(),
            'properties_count' => DB::table('properties')->count(),
            'disposals_count' => DB::table('disposal_requests')->count(),
        ];

        $catalogCounts = CatalogItem::where('is_active', true)
            ->selectRaw('item_type, COUNT(*) as total')
            ->groupBy('item_type')
            ->pluck('total', 'item_type');

        $catalogBreakdown = [
            'consumable' => (int) ($catalogCounts['consumable'] ?? 0),
            'semi_expendable' => (int) ($catalogCounts['semi_expendable'] ?? 0),
            'ppe' => (int) ($catalogCounts['ppe'] ?? 0),
        ];

        $roleBreakdown = Role::withCount(['users', 'permissions'])
            ->orderBy('id')
            ->get(['id', 'name', 'slug']);

        $recentAuditLogs = $user->hasPermission('audit_logs.view')
            ? AuditLog::with('user')->latest('created_at')->limit(8)->get()
            : collect();

        return view('dashboard.index', compact(
            'user',
            'stats',
            'catalogBreakdown',
            'roleBreakdown',
            'recentAuditLogs'
        ));
    }
}
