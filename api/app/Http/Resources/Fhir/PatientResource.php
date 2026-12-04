<?php

namespace App\Http\Resources\Fhir;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 Patient (subset): id, active, name, telecom, birthDate.
 */
class PatientResource extends JsonResource
{
    // FHIR resources are returned unwrapped (no "data" key).
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'resourceType' => 'Patient',
            'id' => (string) $this->id,
            'active' => $this->is_active,
            'name' => [['text' => $this->name]],
            'telecom' => array_values(array_filter([
                ['system' => 'email', 'value' => $this->email],
                $this->phone ? ['system' => 'phone', 'value' => $this->phone] : null,
            ])),
            'birthDate' => $this->date_of_birth->format('Y-m-d'),
        ];
    }
}