<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\PatientResource;
use App\Models\AuditLog;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function me(Request $request): PatientResource
    {
        $patient = $request->user('patient');

        AuditLog::record($patient, 'read', 'Patient', $patient->id, $patient->id);

        return new PatientResource($patient);
    }
}