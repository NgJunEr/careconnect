<?php

namespace App\Http\Resources\Fhir;

use App\Enums\VitalType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 Observation (vital signs subset): status, category, code, subject,
 * effectiveDateTime, valueQuantity, or component for blood pressure.
 */
class ObservationResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $pressure = $this->type === VitalType::BloodPressure;

        return array_filter([
            'resourceType' => 'Observation',
            'id' => (string) $this->id,
            'status' => 'final',
            'category' => [['coding' => [[
                'system' => 'http://terminology.hl7.org/CodeSystem/observation-category',
                'code' => 'vital-signs',
            ]]]],
            'code' => $this->loinc($this->type->loinc(), $this->type->label()),
            'subject' => ['reference' => 'Patient/'.$this->patient_id],
            'effectiveDateTime' => $this->effective_at->toIso8601String(),
            'valueQuantity' => $pressure ? null : $this->quantity($this->value),
            'component' => $pressure
                ? [
                    ['code' => $this->loinc('8480-6', 'Systolic'), 'valueQuantity' => $this->quantity($this->value)],
                    ['code' => $this->loinc('8462-4', 'Diastolic'), 'valueQuantity' => $this->quantity($this->value_secondary)],
                ]
                : null,
        ], fn ($value) => $value !== null);
    }

    private function loinc(string $code, string $text): array
    {
        return ['coding' => [['system' => 'http://loinc.org', 'code' => $code]], 'text' => $text];
    }

    private function quantity(float $value): array
    {
        return [
            'value' => $value,
            'unit' => $this->type->unit(),
            'system' => 'http://unitsofmeasure.org',
            'code' => $this->type->unit(),
        ];
    }
}