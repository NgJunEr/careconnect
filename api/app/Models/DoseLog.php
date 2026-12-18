<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A dose the patient says they took. Exposed as a FHIR MedicationAdministration. */
class DoseLog extends Model
{
    protected $fillable = [
        'patient_id',
        'medication_id',
        'scheduled_date',
        'scheduled_time',
        'taken_at',
    ];

    protected function casts(): array
    {
        // scheduled_date stays a plain "Y-m-d" string on purpose: it is a calendar day, not a moment.
        return ['taken_at' => 'datetime'];
    }

    public function medication(): BelongsTo
    {
        return $this->belongsTo(Medication::class);
    }
}