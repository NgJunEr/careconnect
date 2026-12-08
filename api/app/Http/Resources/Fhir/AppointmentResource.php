<?php

namespace App\Http\Resources\Fhir;

use App\Enums\AppointmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * FHIR R4 Appointment (subset): status, start, requestedPeriod, reasonCode,
 * cancelationReason (R4 spelling), participant.
 */
class AppointmentResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        $booked = $this->status === AppointmentStatus::Booked;

        $participants = [
            ['actor' => ['reference' => 'Patient/'.$this->patient_id], 'status' => 'accepted'],
        ];

        if ($this->practitioner_id) {
            $participants[] = [
                'actor' => [
                    'reference' => 'Practitioner/'.$this->practitioner_id,
                    'display' => $this->practitioner?->name,
                ],
                'status' => $booked || $this->start_at ? 'accepted' : 'needs-action',
            ];
        }

        return array_filter([
            'resourceType' => 'Appointment',
            'id' => (string) $this->id,
            'status' => $this->status->value,
            'start' => $this->start_at?->toIso8601String(),
            'requestedPeriod' => $this->requested_start
                ? [['start' => $this->requested_start->toIso8601String()]]
                : null,
            'reasonCode' => $this->reason ? [['text' => $this->reason]] : null,
            'cancelationReason' => $this->cancellation_reason
                ? ['text' => $this->cancellation_reason]
                : null,
            'participant' => $participants,
        ], fn ($value) => $value !== null);
    }
}