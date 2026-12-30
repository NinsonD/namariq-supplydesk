<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', fn () => Inertia::render('Login'))->name('login');
    Route::post('/login', [SessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'branch'])->name('dashboard');
    Route::get('/settings', fn () => Inertia::render('Account'))->name('account');
    Route::patch('/settings/password', [SessionController::class, 'password'])->middleware('throttle:10,1')->name('account.password');
});

Route::middleware(['auth', 'active', 'role:HR_ADMIN,SUPER_ADMIN'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'staff'])->name('dashboard');
    Route::get('/reports', ReportController::class)->name('reports');
});

require __DIR__.'/workflow.php';
require __DIR__.'/admin.php';
