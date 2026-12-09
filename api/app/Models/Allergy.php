<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Allergy extends Model
{
    protected $fillable = ['patient_id', 'recorder_id', 'substance', 'reaction', 'criticality', 'status'];

    protected $attributes = ['status' => 'active', 'criticality' => 'low'];
}