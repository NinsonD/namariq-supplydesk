<?php

use App\Http\Controllers\AccountResetController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\MasterDataController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['guest', 'throttle:10,1'])->group(function () {
    Route::get('/reset-password/{token}', [AccountResetController::class, 'show'])->name('password.reset');
    Route::post('/reset-password', [AccountResetController::class, 'update'])->name('password.update-from-link');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/catalogue', [CatalogueController::class, 'index'])->middleware('role:BRANCH_USER')->name('catalogue');
    Route::get('/catalogue/images/{material}', [CatalogueController::class, 'image'])->name('catalogue.image');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAll'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'mark'])->whereUuid('id')->name('notifications.read');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware('role:HR_ADMIN,SUPER_ADMIN')->group(function () {
            foreach (['branches', 'categories', 'materials'] as $kind) {
                Route::get($kind, [MasterDataController::class, 'index'])->defaults('kind', $kind)->name($kind.'.index');
                $role = $kind === 'branches' ? 'role:SUPER_ADMIN' : 'role:HR_ADMIN,SUPER_ADMIN';
                Route::post($kind, [MasterDataController::class, 'store'])->middleware($role)->defaults('kind', $kind)->name($kind.'.store');
                Route::patch($kind.'/{id}', [MasterDataController::class, 'update'])->middleware($role)->whereNumber('id')->defaults('kind', $kind)->name($kind.'.update');
            }
        });

        Route::middleware('role:SUPER_ADMIN')->group(function () {
            Route::get('users', [AccountController::class, 'index'])->name('users.index');
            Route::post('users', [AccountController::class, 'store'])->name('users.store');
            Route::patch('users/{account}', [AccountController::class, 'update'])->name('users.update');
            Route::post('users/{account}/reset', [AccountController::class, 'reset'])->middleware('throttle:5,1')->name('users.reset');
            Route::get('settings', [SystemController::class, 'settings'])->name('settings.index');
            Route::patch('settings', [SystemController::class, 'updateSettings'])->name('settings.update');
            Route::get('audit-logs', [SystemController::class, 'audit'])->name('audit-logs.index');
        });
    });
});
