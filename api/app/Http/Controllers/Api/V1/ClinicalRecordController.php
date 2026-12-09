<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\AllergyIntoleranceResource;
use App\Http\Resources\Fhir\ConditionResource;
use App\Http\Resources\Fhir\ObservationResource;
use App\Models\Allergy;
use App\Models\AuditLog;
use App\Models\Condition;
use App\Models\Observation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClinicalRecordController extends Controller
{
    public function allergies(Request $request): JsonResponse
    {
        return $this->bundle($request, Allergy::class, AllergyIntoleranceResource::class, 'AllergyIntolerance');
    }

    public function conditions(Request $request): JsonResponse
    {
        return $this->bundle($request, Condition::class, ConditionResource::class, 'Condition');
    }

    public function observations(Request $request): JsonResponse
    {
        return $this->bundle($request, Observation::class, ObservationResource::class, 'Observation', 'effective_at');
    }

    /** A patient only ever sees their own records, newest first. */
    private function bundle(
        Request $request,
        string $model,
        string $resource,
        string $type,
        string $newestBy = 'id',
    ): JsonResponse {
        $patient = $request->user('patient');

        $records = $model::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc($newestBy)
            ->get();

        AuditLog::record($patient, 'read', $type, null, $patient->id);

        return response()->json([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $records->count(),
            'entry' => $records
                ->map(fn ($record) => ['resource' => (new $resource($record))->resolve()])
                ->values(),
        ]);
    }
}