<?php

namespace App\Enums;

/** Values are FHIR R4 MedicationRequest.status codes. */
enum MedicationStatus: string
{
    case Active = 'active';
    case Stopped = 'stopped';
}