<?php

use App\Http\Controllers\ScansController;
use Illuminate\Support\Facades\Route;

// Public quick-scan endpoint (rate-limited)
Route::post('/quick-scan', [ScansController::class, 'quickScan'])
    ->middleware('throttle:10,1')
    ->name('scans.quick');

Route::middleware(['auth', 'verified', 'active'])->prefix('scans')->name('scans.')->group(function () {
    Route::get('/', [ScansController::class, 'index'])
        ->middleware('permission:workspace.view')
        ->name('index');
    Route::post('/', [ScansController::class, 'store'])
        ->middleware(['throttle:20,1', 'permission:scans.run'])
        ->name('store');
    Route::get('/{scan}', [ScansController::class, 'show'])
        ->whereNumber('scan')
        ->middleware('permission:workspace.view')
        ->name('show');
    Route::post('/{scan}/escalate', [ScansController::class, 'escalate'])
        ->whereNumber('scan')
        ->middleware('permission:incidents.manage')
        ->name('escalate');
});
