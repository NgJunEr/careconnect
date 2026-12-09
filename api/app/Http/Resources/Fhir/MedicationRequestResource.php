<?php

namespace App\Http\Resources\Fhir;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 MedicationRequest (subset): status, intent, medicationCodeableConcept,
 * subject, requester, authoredOn, dosageInstruction.
 */
class MedicationRequestResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return array_filter([
            'resourceType' => 'MedicationRequest',
            'id' => (string) $this->id,
            'status' => $this->status->value,
            'intent' => 'order',
            'medicationCodeableConcept' => ['text' => $this->name],
            'subject' => ['reference' => 'Patient/'.$this->patient_id],
            'requester' => $this->prescriber_id
                ? [
                    'reference' => 'Practitioner/'.$this->prescriber_id,
                    'display' => $this->prescriber?->name,
                ]
                : null,
            'authoredOn' => $this->start_date->format('Y-m-d'),
            'dosageInstruction' => [[
                'text' => $this->dosage_text,
                'timing' => ['repeat' => [
                    'timeOfDay' => array_map(fn (string $time) => $time.':00', $this->dose_times),
                ]],
            ]],
        ], fn ($value) => $value !== null);
    }
}