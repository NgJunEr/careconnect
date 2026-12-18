<?php

use App\Http\Controllers\Api\V1\AppointmentController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ClinicalRecordController;
use App\Http\Controllers\Api\V1\MedicationRequestController;
use App\Http\Controllers\Api\V1\PatientController;
use App\Http\Controllers\Api\V1\PractitionerController;
use App\Http\Controllers\Api\V1\MedicationAdministrationController;
use Illuminate\Support\Facades\Route;

// All routes here are served under /api/v1 (see bootstrap/app.php).

Route::prefix('auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:patient');
});

Route::middleware('auth:patient')->group(function () {
    Route::get('Patient/me', [PatientController::class, 'me']);

    Route::get('Practitioner', [PractitionerController::class, 'index']);

    Route::get('Appointment', [AppointmentController::class, 'index']);
    Route::post('Appointment', [AppointmentController::class, 'store'])->middleware('throttle:10,1');
    Route::get('Appointment/{appointment}', [AppointmentController::class, 'show'])->whereNumber('appointment');
    Route::delete('Appointment/{appointment}', [AppointmentController::class, 'destroy'])->whereNumber('appointment');

    Route::get('MedicationRequest', [MedicationRequestController::class, 'index']);

    Route::get('MedicationAdministration', [MedicationAdministrationController::class, 'index']);
    Route::post('MedicationAdministration', [MedicationAdministrationController::class, 'store'])->middleware('throttle:30,1');
    Route::delete('MedicationAdministration/{dose}', [MedicationAdministrationController::class, 'destroy'])->whereNumber('dose');

    Route::get('AllergyIntolerance', [ClinicalRecordController::class, 'allergies']);
    Route::get('Condition', [ClinicalRecordController::class, 'conditions']);
    Route::get('Observation', [ClinicalRecordController::class, 'observations']);
});
