<?php

use App\Http\Controllers\Property\DeliveryIarController;
use App\Http\Controllers\Property\DisposalController;
use App\Http\Controllers\Property\IssuanceController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active'])->prefix('property')->group(function () {
    // Deliveries, IAR, Stock Cards & Property Registry
    Route::get('/deliveries', [DeliveryIarController::class, 'index'])
        ->middleware('permission:delivery.view,iar.view,inventory.view')
        ->name('deliveries.index');
    Route::post('/deliveries', [DeliveryIarController::class, 'store'])
        ->middleware('permission:delivery.create')
        ->name('deliveries.store');
    Route::post('/iars/{iar}/accept', [DeliveryIarController::class, 'acceptIar'])
        ->middleware('permission:iar.process,iar.approve')
        ->name('iars.accept');

    // Issuance (RIS / ICS / PAR) & Dual Accountability
    Route::get('/issuances', [IssuanceController::class, 'index'])
        ->middleware('permission:issuance_request.view,issuance.view')
        ->name('issuances.index');
    Route::post('/issuances/requests', [IssuanceController::class, 'storeRequest'])
        ->middleware('permission:issuance_request.create')
        ->name('issuances.requests.store');
    Route::post('/issuances', [IssuanceController::class, 'storeIssuance'])
        ->middleware('permission:issuance.create')
        ->name('issuances.store');
    Route::post('/issuances/{issuance}/acknowledge', [IssuanceController::class, 'acknowledge'])
        ->middleware('permission:issuance.acknowledge')
        ->name('issuances.acknowledge');
    Route::post('/properties/{property}/transfer', [IssuanceController::class, 'transferProperty'])
        ->middleware('permission:property.return')
        ->name('properties.transfer');

    // Disposal Management
    Route::get('/disposals', [DisposalController::class, 'index'])
        ->middleware('permission:disposal.view')
        ->name('disposals.index');
    Route::post('/disposals', [DisposalController::class, 'store'])
        ->middleware('permission:disposal.create')
        ->name('disposals.store');
    Route::post('/disposals/{disposal}/inspect', [DisposalController::class, 'inspect'])
        ->middleware('permission:disposal.process')
        ->name('disposals.inspect');
    Route::post('/disposals/{disposal}/authorize', [DisposalController::class, 'authorizeDisposal'])
        ->middleware('permission:disposal.approve,disposal.reject')
        ->name('disposals.authorize');
    Route::post('/disposals/{disposal}/execute', [DisposalController::class, 'execute'])
        ->middleware('permission:disposal.process')
        ->name('disposals.execute');
});
