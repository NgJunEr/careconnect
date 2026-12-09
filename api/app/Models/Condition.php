<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Condition extends Model
{
    protected $fillable = ['patient_id', 'recorder_id', 'name', 'onset_date', 'status'];

    protected $attributes = ['status' => 'active'];

    protected function casts(): array
    {
        return ['onset_date' => 'date'];
    }
}