<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\MedicationRequestResource;
use App\Models\AuditLog;
use App\Models\Medication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicationRequestController extends Controller
{
    /** A patient only ever sees their own medications. */
    public function index(Request $request): JsonResponse
    {
        $patient = $request->user('patient');

        $medications = Medication::query()
            ->where('patient_id', $patient->id)
            ->with('prescriber')
            ->orderBy('name')
            ->get();

        AuditLog::record($patient, 'read', 'MedicationRequest', null, $patient->id);

        return response()->json([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $medications->count(),
            'entry' => $medications
                ->map(fn (Medication $m) => ['resource' => (new MedicationRequestResource($m))->resolve()])
                ->values(),
        ]);
    }
}