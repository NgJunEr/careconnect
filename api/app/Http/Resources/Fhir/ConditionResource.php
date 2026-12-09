<?php

namespace App\Http\Resources\Fhir;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 Condition (subset): clinicalStatus, code, subject, onsetDateTime,
 * recordedDate.
 */
class ConditionResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return array_filter([
            'resourceType' => 'Condition',
            'id' => (string) $this->id,
            'clinicalStatus' => ['coding' => [[
                'system' => 'http://terminology.hl7.org/CodeSystem/condition-clinical',
                'code' => $this->status,
            ]]],
            'code' => ['text' => $this->name],
            'subject' => ['reference' => 'Patient/'.$this->patient_id],
            'onsetDateTime' => $this->onset_date?->format('Y-m-d'),
            'recordedDate' => $this->created_at->toIso8601String(),
        ], fn ($value) => $value !== null);
    }
}