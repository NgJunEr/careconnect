<?php

namespace App\Http\Resources\Fhir;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 AllergyIntolerance (subset): clinicalStatus, criticality, code,
 * patient, reaction, recordedDate.
 */
class AllergyIntoleranceResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return array_filter([
            'resourceType' => 'AllergyIntolerance',
            'id' => (string) $this->id,
            'clinicalStatus' => ['coding' => [[
                'system' => 'http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical',
                'code' => $this->status,
            ]]],
            'criticality' => $this->criticality,
            'code' => ['text' => $this->substance],
            'patient' => ['reference' => 'Patient/'.$this->patient_id],
            'reaction' => $this->reaction
                ? [['manifestation' => [['text' => $this->reaction]]]]
                : null,
            'recordedDate' => $this->created_at->toIso8601String(),
        ], fn ($value) => $value !== null);
    }
}