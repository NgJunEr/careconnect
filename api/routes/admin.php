<?php

use App\Http\Controllers\Admin\AppointmentController;
use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HealthRecordController;
use App\Http\Controllers\Admin\MedicationController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\PatientController;
use App\Http\Controllers\Admin\StaffController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:staff')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('admin.login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
});

Route::middleware('auth:staff')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('admin.logout');

    // Reachable with a temporary password: it is where staff go to replace it.
    Route::get('password', [PasswordController::class, 'edit'])->name('admin.password.edit');
    Route::put('password', [PasswordController::class, 'update'])
        ->middleware('throttle:5,1')
        ->name('admin.password.update');

    Route::middleware('password.changed')->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('admin.dashboard');

        Route::middleware('role:receptionist,clinician,administrator')
            ->prefix('appointments')
            ->name('admin.appointments.')
            ->controller(AppointmentController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('{appointment}', 'show')->name('show');
                Route::post('{appointment}/confirm', 'confirm')->name('confirm');
                Route::post('{appointment}/cancel', 'cancel')->name('cancel');
                Route::post('{appointment}/fulfilled', 'fulfilled')->name('fulfilled');
                Route::post('{appointment}/noshow', 'noshow')->name('noshow');
            });

        Route::middleware('role:receptionist,clinician,administrator')
            ->prefix('patients/{patient}/appointments')
            ->name('admin.appointments.')
            ->controller(AppointmentController::class)
            ->group(function () {
                Route::get('create', 'create')->whereNumber('patient')->name('create');
                Route::post('/', 'store')->whereNumber('patient')->name('store');
            });

        Route::middleware('role:receptionist,clinician,administrator')
            ->prefix('patients')
            ->name('admin.patients.')
            ->controller(PatientController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->name('store');
                Route::post('search', 'search')->name('search');
                Route::get('create', 'create')->name('create');
                Route::get('{patient}', 'show')->whereNumber('patient')->name('show');
                Route::get('{patient}/edit', 'edit')->whereNumber('patient')->name('edit');
                Route::put('{patient}', 'update')->whereNumber('patient')->name('update');

                // Clinicians may not lock accounts (see the role matrix).
                Route::middleware('role:receptionist,administrator')->group(function () {
                    Route::post('{patient}/lock', 'lock')->whereNumber('patient')->name('lock');
                    Route::post('{patient}/unlock', 'unlock')->whereNumber('patient')->name('unlock');
                });
            });

        // Clinical records: clinicians only (see the role matrix).
        Route::middleware('role:clinician')
            ->prefix('patients/{patient}/medications')
            ->name('admin.medications.')
            ->controller(MedicationController::class)
            ->group(function () {
                Route::get('/', 'index')->whereNumber('patient')->name('index');
                Route::post('/', 'store')->whereNumber('patient')->name('store');
                Route::post('{medication}/stop', 'stop')->whereNumber(['patient', 'medication'])->name('stop');
            });

        Route::middleware('role:clinician')
            ->prefix('patients/{patient}/health')
            ->name('admin.health.')
            ->controller(HealthRecordController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('allergies', 'storeAllergy')->name('allergies.store');
                Route::post('allergies/{allergy}/inactivate', 'inactivateAllergy')->name('allergies.inactivate');
                Route::post('conditions', 'storeCondition')->name('conditions.store');
                Route::post('conditions/{condition}/resolve', 'resolveCondition')->name('conditions.resolve');
                Route::post('vitals', 'storeVital')->name('vitals.store');
            });

        // Placeholder pages: they exist so the access rules can be tested now.
        // Real controllers replace these as each feature is built.
        Route::middleware('role:clinician')
            ->get('clinical-records', fn() => 'Clinical records (placeholder)');

        Route::middleware('role:administrator')->group(function () {
            Route::prefix('staff')
                ->name('admin.staff.')
                ->controller(StaffController::class)
                ->group(function () {
                    Route::get('/', 'index')->name('index');
                    Route::post('/', 'store')->name('store');
                    Route::post('{staff}/role', 'changeRole')->whereNumber('staff')->name('role');
                    Route::post('{staff}/deactivate', 'deactivate')->whereNumber('staff')->name('deactivate');
                    Route::post('{staff}/activate', 'activate')->whereNumber('staff')->name('activate');
                });
            Route::get('audit', [AuditController::class, 'index'])->name('admin.audit.index');
        });
    });
});
