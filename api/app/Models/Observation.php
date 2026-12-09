<?php

namespace App\Models;

use App\Enums\VitalType;
use Illuminate\Database\Eloquent\Model;

class Observation extends Model
{
    protected $fillable = ['patient_id', 'recorder_id', 'type', 'value', 'value_secondary', 'effective_at'];

    protected function casts(): array
    {
        return [
            'type' => VitalType::class,
            'value' => 'float',
            'value_secondary' => 'float',
            'effective_at' => 'datetime',
        ];
    }
}