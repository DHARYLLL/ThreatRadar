<?php

use App\Http\Controllers\Threats\FindingsController;
use App\Http\Controllers\Threats\RiskAssessmentsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->prefix('threats')->name('threats.')->group(function () {
    Route::prefix('findings')->name('findings.')->group(function () {
        Route::get('/', [FindingsController::class, 'index'])
            ->middleware('permission:workspace.view')
            ->name('index');
        Route::get('/{finding}', [FindingsController::class, 'show'])
            ->whereNumber('finding')
            ->middleware('permission:workspace.view')
            ->name('show');
        Route::get('/{finding}/edit', [FindingsController::class, 'edit'])
            ->whereNumber('finding')
            ->middleware('permission:findings.manage')
            ->name('edit');
        Route::put('/{finding}', [FindingsController::class, 'update'])
            ->whereNumber('finding')
            ->middleware('permission:findings.manage')
            ->name('update');
        Route::delete('/{finding}', [FindingsController::class, 'destroy'])
            ->whereNumber('finding')
            ->middleware('permission:findings.manage')
            ->name('destroy');
        Route::post('/{finding}/risk-assessments', [RiskAssessmentsController::class, 'store'])
            ->whereNumber('finding')
            ->middleware('permission:findings.manage')
            ->name('risk.store');
    });
});
