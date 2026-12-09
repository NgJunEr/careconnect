<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\AllergyIntoleranceResource;
use App\Http\Resources\Fhir\ConditionResource;
use App\Models\Allergy;
use App\Models\AuditLog;
use App\Models\Condition;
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

    /** A patient only ever sees their own records. */
    private function bundle(Request $request, string $model, string $resource, string $type): JsonResponse
    {
        $patient = $request->user('patient');

        $records = $model::query()
            ->where('patient_id', $patient->id)
            ->orderByDesc('id')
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