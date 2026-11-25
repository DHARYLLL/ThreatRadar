<?php

use App\Http\Controllers\Admin\AuditLogsController;
use App\Http\Controllers\Admin\RolesController;
use App\Http\Controllers\Admin\UsersController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::prefix('audit-logs')->name('audit-logs.')->middleware('permission:audit.view')->group(function () {
        Route::get('/', [AuditLogsController::class, 'index'])->name('index');
        Route::get('/{auditLog}', [AuditLogsController::class, 'show'])->whereNumber('auditLog')->name('show');
    });
    Route::prefix('users')->name('users.')->middleware('permission:users.manage')->group(function () {
        Route::get('/', [UsersController::class, 'index'])->name('index');
        Route::get('/create', [UsersController::class, 'create'])->name('create');
        Route::post('/', [UsersController::class, 'store'])->name('store');
        Route::get('/{user}', [UsersController::class, 'show'])->whereNumber('user')->name('show');
        Route::get('/{user}/edit', [UsersController::class, 'edit'])->whereNumber('user')->name('edit');
        Route::put('/{user}', [UsersController::class, 'update'])->whereNumber('user')->name('update');
        Route::patch('/{user}/toggle-active', [UsersController::class, 'toggleActive'])->whereNumber('user')->name('toggle-active');
    });

    Route::prefix('roles')->name('roles.')->middleware('permission:roles.manage')->group(function () {
        Route::get('/', [RolesController::class, 'index'])->name('index');
        Route::get('/create', [RolesController::class, 'create'])->name('create');
        Route::post('/', [RolesController::class, 'store'])->name('store');
        Route::get('/{role}', [RolesController::class, 'show'])->whereNumber('role')->name('show');
        Route::get('/{role}/edit', [RolesController::class, 'edit'])->whereNumber('role')->name('edit');
        Route::put('/{role}', [RolesController::class, 'update'])->whereNumber('role')->name('update');
        Route::delete('/{role}', [RolesController::class, 'destroy'])->whereNumber('role')->name('destroy');
    });
});
