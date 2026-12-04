<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:staff')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth:staff')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');

    // Placeholder pages: they exist so the access rules can be tested now.
    // Real controllers replace these as each feature is built.
    Route::middleware('role:receptionist,clinician,administrator')
        ->get('patients', fn () => 'Patients (placeholder)');

    Route::middleware('role:clinician')
        ->get('clinical-records', fn () => 'Clinical records (placeholder)');

    Route::middleware('role:administrator')->group(function () {
        Route::get('staff', fn () => 'Staff accounts (placeholder)');
        Route::get('audit', fn () => 'Audit log (placeholder)');
    });
});