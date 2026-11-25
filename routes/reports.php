<?php

use App\Http\Controllers\Reports\ReportsController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [ReportsController::class, 'index'])
        ->middleware('permission:reports.view')
        ->name('index');

    Route::get('/export/csv', [ReportsController::class, 'exportCsv'])
        ->middleware('permission:reports.export')
        ->name('export.csv');

    Route::get('/export/pdf', [ReportsController::class, 'exportPdf'])
        ->middleware('permission:reports.export')
        ->name('export.pdf');
});
