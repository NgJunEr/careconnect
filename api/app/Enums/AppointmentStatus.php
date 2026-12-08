<?php

namespace App\Enums;

/** Values are the FHIR R4 Appointment.status codes. */
enum AppointmentStatus: string
{
    case Proposed = 'proposed';   // patient request, waiting for staff
    case Booked = 'booked';       // confirmed by staff
    case Fulfilled = 'fulfilled'; // visit happened
    case NoShow = 'noshow';
    case Cancelled = 'cancelled';

    /** Still open: can be confirmed, rescheduled or cancelled. */
    public function isOpen(): bool
    {
        return in_array($this, [self::Proposed, self::Booked], true);
    }
}