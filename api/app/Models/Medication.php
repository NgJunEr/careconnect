<?php

namespace App\Models;

use App\Enums\MedicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Medication extends Model
{
    protected $fillable = [
        'patient_id',
        'prescriber_id',
        'name',
        'dosage_text',
        'dose_times',
        'start_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'dose_times' => 'array',
            'start_date' => 'date',
            'status' => MedicationStatus::class,
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function prescriber(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'prescriber_id');
    }
}