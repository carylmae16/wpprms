<?php

use App\Http\Controllers\Procurement\AppConsolidationController;
use App\Http\Controllers\Procurement\PpmpController;
use App\Http\Controllers\Procurement\ProcurementRequestController;
use App\Http\Controllers\Procurement\PurchaseOrderController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->prefix('procurement')->group(function () {
    // PPMP Management
    Route::get('/ppmps', [PpmpController::class, 'index'])
        ->middleware('permission:ppmp.view')
        ->name('ppmps.index');
    Route::post('/ppmps', [PpmpController::class, 'store'])
        ->middleware('permission:ppmp.create')
        ->name('ppmps.store');
    Route::get('/ppmps/{ppmp}', [PpmpController::class, 'show'])
        ->middleware('permission:ppmp.view')
        ->name('ppmps.show');
    Route::put('/ppmps/{ppmp}', [PpmpController::class, 'update'])
        ->middleware('permission:ppmp.edit')
        ->name('ppmps.update');
    Route::get('/ppmps/{ppmp}/print', [PpmpController::class, 'print'])
        ->middleware('permission:ppmp.view')
        ->name('ppmps.print');
    Route::post('/ppmps/{ppmp}/items', [PpmpController::class, 'addItem'])
        ->middleware('permission:ppmp.edit,ppmp.create')
        ->name('ppmps.items.store');
    Route::put('/ppmps/{ppmp}/items/{item}', [PpmpController::class, 'updateItem'])
        ->middleware('permission:ppmp.edit')
        ->name('ppmps.items.update');
    Route::delete('/ppmps/{ppmp}/items/{item}', [PpmpController::class, 'removeItem'])
        ->middleware('permission:ppmp.edit,ppmp.create')
        ->name('ppmps.items.destroy');
    Route::delete('/ppmps/{ppmp}', [PpmpController::class, 'destroy'])
        ->middleware('permission:ppmp.edit,ppmp.create')
        ->name('ppmps.destroy');
    Route::post('/ppmps/{ppmp}/submit', [PpmpController::class, 'submit'])
        ->middleware('permission:ppmp.submit')
        ->name('ppmps.submit');
    Route::post('/ppmps/{ppmp}/validate', [PpmpController::class, 'validatePpmp'])
        ->middleware('permission:ppmp.validate,ppmp.return')
        ->name('ppmps.validate');
    Route::post('/ppmps/{ppmp}/approve', [PpmpController::class, 'approve'])
        ->middleware('permission:ppmp.approve,ppmp.reject')
        ->name('ppmps.approve');

    // APP Consolidation
    Route::get('/apps', [AppConsolidationController::class, 'index'])
        ->middleware('permission:app.view')
        ->name('apps.index');
    Route::post('/apps/consolidate', [AppConsolidationController::class, 'consolidate'])
        ->middleware('permission:app.create')
        ->name('apps.consolidate');
    Route::post('/apps/{app}/approve', [AppConsolidationController::class, 'approve'])
        ->middleware('permission:app.approve')
        ->name('apps.approve');
    Route::get('/apps/{app}/print', [AppConsolidationController::class, 'print'])
        ->middleware('permission:app.view')
        ->name('apps.print');

    // Procurement Requests & Monitoring
    Route::get('/requests', [ProcurementRequestController::class, 'index'])
        ->middleware('permission:pr.view')
        ->name('prs.index');
    Route::post('/requests', [ProcurementRequestController::class, 'store'])
        ->middleware('permission:pr.create')
        ->name('prs.store');
    Route::post('/requests/{pr}/approve', [ProcurementRequestController::class, 'approve'])
        ->middleware('permission:pr.approve')
        ->name('prs.approve');
    Route::post('/requests/{pr}/reject', [ProcurementRequestController::class, 'reject'])
        ->middleware('permission:pr.reject')
        ->name('prs.reject');
    Route::post('/requests/{pr}/cancel', [ProcurementRequestController::class, 'cancel'])
        ->middleware('permission:pr.edit,pr.process,pr.reject')
        ->name('prs.cancel');
    Route::post('/requests/{pr}/milestone', [ProcurementRequestController::class, 'logMilestone'])
        ->middleware('permission:pr.process,bac.manage_docs')
        ->name('prs.milestone');

    // Purchase Orders
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])
        ->middleware('permission:po.view')
        ->name('pos.index');
    Route::post('/purchase-orders', [PurchaseOrderController::class, 'store'])
        ->middleware('permission:po.create')
        ->name('pos.store');
    Route::post('/purchase-orders/{po}/approve-exception', [PurchaseOrderController::class, 'approveException'])
        ->middleware('permission:po.approve')
        ->name('pos.approve-exception');
});
