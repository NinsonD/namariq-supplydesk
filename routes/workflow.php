<?php

use App\Http\Controllers\RequestFulfilmentController;
use App\Http\Controllers\SupplyRequestController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'active', 'role:BRANCH_USER'])->group(function (): void {
    Route::prefix('requests')->name('requests.')->group(function (): void {
        Route::get('/', [SupplyRequestController::class, 'index'])->name('index');
        Route::get('/create', [SupplyRequestController::class, 'create'])->name('create');
        Route::post('/', [SupplyRequestController::class, 'store'])->name('store');
        Route::get('/{supplyRequest}', [SupplyRequestController::class, 'show'])->name('show');
        Route::get('/{supplyRequest}/edit', [SupplyRequestController::class, 'edit'])->name('edit');
        Route::put('/{supplyRequest}', [SupplyRequestController::class, 'update'])->name('update');
        Route::post('/{supplyRequest}/submit', [SupplyRequestController::class, 'submit'])->name('submit');
        Route::post('/{supplyRequest}/cancel', [RequestFulfilmentController::class, 'cancel'])->name('cancel');
        Route::get('/{supplyRequest}/pdf', [SupplyRequestController::class, 'pdf'])->name('pdf');
        Route::get('/{supplyRequest}/dispatches/{dispatchId}/pdf', [SupplyRequestController::class, 'pdf'])->whereNumber('dispatchId')->name('dispatch-pdf');
        Route::post('/{supplyRequest}/dispatches/{dispatchId}/receipt', [RequestFulfilmentController::class, 'receipt'])->whereNumber('dispatchId')->name('receipt');
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:HR_ADMIN,SUPER_ADMIN'])->group(function (): void {
    foreach (['approvals', 'preparing', 'dispatches', 'delivery-issues', 'completed'] as $section) {
        Route::get('/'.$section, [SupplyRequestController::class, 'index'])->defaults('section', $section)->name($section);
    }
    Route::prefix('requests')->name('requests.')->group(function (): void {
        Route::get('/', [SupplyRequestController::class, 'index'])->name('index');
        Route::get('/{supplyRequest}', [SupplyRequestController::class, 'show'])->name('show');
        Route::get('/{supplyRequest}/pdf', [SupplyRequestController::class, 'pdf'])->name('pdf');
        Route::get('/{supplyRequest}/dispatches/{dispatchId}/pdf', [SupplyRequestController::class, 'pdf'])->whereNumber('dispatchId')->name('dispatch-pdf');
        Route::post('/{supplyRequest}/approve', [RequestFulfilmentController::class, 'approve'])->name('approve');
        Route::post('/{supplyRequest}/reject', [RequestFulfilmentController::class, 'reject'])->name('reject');
        Route::post('/{supplyRequest}/prepare', [RequestFulfilmentController::class, 'prepare'])->name('prepare');
        Route::post('/{supplyRequest}/dispatch', [RequestFulfilmentController::class, 'dispatch'])->name('dispatch');
        Route::post('/{supplyRequest}/close-balance', [RequestFulfilmentController::class, 'closeBalance'])->name('close-balance');
        Route::post('/{supplyRequest}/issues/{issueId}/resolve', [RequestFulfilmentController::class, 'resolve'])->whereNumber('issueId')->name('resolve');
    });
});
