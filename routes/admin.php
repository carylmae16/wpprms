<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BudgetAllocationController;
use App\Http\Controllers\Admin\CatalogItemController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\OrganizationalUnitController;
use App\Http\Controllers\Admin\ReferenceDataController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->group(function () {
    // Shared Item Catalog (CRUD)
    Route::get('/catalog', [CatalogItemController::class, 'index'])
        ->middleware('permission:catalog.view')
        ->name('catalog.index');
    Route::post('/catalog', [CatalogItemController::class, 'store'])
        ->middleware('permission:catalog.create')
        ->name('catalog.store');
    Route::put('/catalog/{catalogItem}', [CatalogItemController::class, 'update'])
        ->middleware('permission:catalog.edit')
        ->name('catalog.update');
    Route::delete('/catalog/{catalogItem}', [CatalogItemController::class, 'destroy'])
        ->middleware('permission:catalog.edit')
        ->name('catalog.destroy');
    Route::get('/catalog/{catalogItem}/documents/{document}', [CatalogItemController::class, 'downloadDocument'])
        ->middleware('permission:catalog.view')
        ->name('catalog.documents.download');

    // System Administration routes
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [UserController::class, 'index'])
            ->middleware('permission:users.view')
            ->name('users.index');
        Route::get('/users/create', [UserController::class, 'create'])
            ->middleware('permission:users.create')
            ->name('users.create');
        Route::post('/users', [UserController::class, 'store'])
            ->middleware('permission:users.create')
            ->name('users.store');
        Route::get('/users/{user}/edit', [UserController::class, 'edit'])
            ->middleware('permission:users.edit')
            ->name('users.edit');
        Route::put('/users/{user}', [UserController::class, 'update'])
            ->middleware('permission:users.edit')
            ->name('users.update');
        Route::patch('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])
            ->middleware('permission:users.process')
            ->name('users.toggle-status');

        Route::get('/roles', [RoleController::class, 'index'])
            ->middleware('permission:roles.view')
            ->name('roles.index');
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])
            ->middleware('permission:roles.edit')
            ->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])
            ->middleware('permission:roles.edit')
            ->name('roles.update');

        Route::get('/org-units', [OrganizationalUnitController::class, 'index'])
            ->middleware('permission:org_units.view')
            ->name('org-units.index');
        Route::post('/org-units', [OrganizationalUnitController::class, 'store'])
            ->middleware('permission:org_units.create')
            ->name('org-units.store');
        Route::put('/org-units/{orgUnit}', [OrganizationalUnitController::class, 'update'])
            ->middleware('permission:org_units.edit')
            ->name('org-units.update');
        Route::delete('/org-units/{orgUnit}', [OrganizationalUnitController::class, 'destroy'])
            ->middleware('permission:org_units.edit')
            ->name('org-units.destroy');

        Route::get('/employees', [EmployeeController::class, 'index'])
            ->middleware('permission:employees.view')
            ->name('employees.index');
        Route::post('/employees', [EmployeeController::class, 'store'])
            ->middleware('permission:employees.create')
            ->name('employees.store');
        Route::put('/employees/{employee}', [EmployeeController::class, 'update'])
            ->middleware('permission:employees.edit')
            ->name('employees.update');

        // Master Reference Libraries (Division Categories, Item Categories, Procurement Modes, Units of Measurement)
        Route::get('/references', [ReferenceDataController::class, 'index'])
            ->middleware('permission:settings.view,catalog.create')
            ->name('references.index');
        Route::post('/references/divisions', [ReferenceDataController::class, 'storeDivision'])
            ->middleware('permission:settings.edit')
            ->name('references.divisions.store');
        Route::put('/references/divisions/{divisionCategory}', [ReferenceDataController::class, 'updateDivision'])
            ->middleware('permission:settings.edit')
            ->name('references.divisions.update');
        Route::delete('/references/divisions/{divisionCategory}', [ReferenceDataController::class, 'destroyDivision'])
            ->middleware('permission:settings.edit')
            ->name('references.divisions.destroy');

        Route::post('/references/item-categories', [ReferenceDataController::class, 'storeItemCategory'])
            ->middleware('permission:settings.edit,catalog.create')
            ->name('references.item-categories.store');
        Route::put('/references/item-categories/{itemCategory}', [ReferenceDataController::class, 'updateItemCategory'])
            ->middleware('permission:settings.edit,catalog.edit')
            ->name('references.item-categories.update');
        Route::delete('/references/item-categories/{itemCategory}', [ReferenceDataController::class, 'destroyItemCategory'])
            ->middleware('permission:settings.edit,catalog.edit')
            ->name('references.item-categories.destroy');

        Route::post('/references/procurement-modes', [ReferenceDataController::class, 'storeProcurementMode'])
            ->middleware('permission:settings.edit')
            ->name('references.procurement-modes.store');
        Route::put('/references/procurement-modes/{procurementMode}', [ReferenceDataController::class, 'updateProcurementMode'])
            ->middleware('permission:settings.edit')
            ->name('references.procurement-modes.update');
        Route::delete('/references/procurement-modes/{procurementMode}', [ReferenceDataController::class, 'destroyProcurementMode'])
            ->middleware('permission:settings.edit')
            ->name('references.procurement-modes.destroy');

        Route::post('/references/uoms', [ReferenceDataController::class, 'storeUom'])
            ->middleware('permission:settings.edit,catalog.create')
            ->name('references.uoms.store');
        Route::put('/references/uoms/{uom}', [ReferenceDataController::class, 'updateUom'])
            ->middleware('permission:settings.edit,catalog.edit')
            ->name('references.uoms.update');
        Route::delete('/references/uoms/{uom}', [ReferenceDataController::class, 'destroyUom'])
            ->middleware('permission:settings.edit,catalog.edit')
            ->name('references.uoms.destroy');

        // Budget Allocation Management
        Route::get('/budgets', [BudgetAllocationController::class, 'index'])
            ->middleware('permission:settings.view,ppmp.validate,ppmp.approve')
            ->name('budgets.index');
        Route::post('/budgets', [BudgetAllocationController::class, 'store'])
            ->middleware('permission:settings.edit,ppmp.approve')
            ->name('budgets.store');
        Route::put('/budgets/{budget}', [BudgetAllocationController::class, 'update'])
            ->middleware('permission:settings.edit,ppmp.approve')
            ->name('budgets.update');
        Route::delete('/budgets/{budget}', [BudgetAllocationController::class, 'destroy'])
            ->middleware('permission:settings.edit,ppmp.approve')
            ->name('budgets.destroy');

        // System Settings, Submission Deadline & Database Backup
        Route::get('/settings', [SystemSettingController::class, 'index'])
            ->middleware('permission:settings.view')
            ->name('settings.index');
        Route::put('/settings', [SystemSettingController::class, 'update'])
            ->middleware('permission:settings.edit')
            ->name('settings.update');
        Route::put('/settings/deadline', [SystemSettingController::class, 'updateDeadline'])
            ->middleware('permission:settings.edit')
            ->name('settings.deadline');
        Route::post('/settings/backup', [SystemSettingController::class, 'downloadBackup'])
            ->middleware('permission:settings.edit')
            ->name('settings.backup');

        Route::get('/audit-logs', [AuditLogController::class, 'index'])
            ->middleware('permission:audit_logs.view')
            ->name('audit-logs.index');
    });
});
