<?php

namespace App\Models;

use App\Enums\AppointmentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Appointment extends Model
{
    protected $fillable = [
        'patient_id',
        'practitioner_id',
        'status',
        'requested_start',
        'start_at',
        'reason',
        'cancellation_reason',
    ];

    protected function casts(): array
    {
        return [
            'status' => AppointmentStatus::class,
            'requested_start' => 'datetime',
            'start_at' => 'datetime',
        ];
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    public function practitioner(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'practitioner_id');
    }
}