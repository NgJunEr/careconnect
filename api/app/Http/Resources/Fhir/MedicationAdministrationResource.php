<?php

namespace App\Http\Resources\Fhir;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 MedicationAdministration (subset): status, medication, subject,
 * effectiveDateTime, request. The scheduled slot ("08:00") is an extension.
 */
class MedicationAdministrationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'resourceType' => 'MedicationAdministration',
            'id' => (string) $this->id,
            'status' => 'completed',
            'medicationCodeableConcept' => ['text' => $this->medication->name],
            'subject' => ['reference' => 'Patient/'.$this->patient_id],
            'effectiveDateTime' => $this->taken_at->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'request' => ['reference' => 'MedicationRequest/'.$this->medication_id],
            'extension' => [[
                'url' => 'scheduled-time',
                'valueString' => $this->scheduled_time,
            ]],
        ];
    }
}