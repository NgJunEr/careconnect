<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_type',
        'actor_id',
        'actor_role',
        'action',
        'resource_type',
        'resource_id',
        'patient_id',
        'outcome',
    ];

    protected static function booted(): void
    {
        // Entries are written once and never edited or removed.
        static::updating(fn () => throw new LogicException('Audit entries cannot be changed.'));
        static::deleting(fn () => throw new LogicException('Audit entries cannot be deleted.'));
    }

    public static function record(
        Patient|Staff $actor,
        string $action,
        string $resourceType,
        ?int $resourceId = null,
        ?int $patientId = null,
        string $outcome = 'success',
    ): self {
        $isStaff = $actor instanceof Staff;

        return self::create([
            'actor_type' => $isStaff ? 'staff' : 'patient',
            'actor_id' => $actor->id,
            'actor_role' => $isStaff ? $actor->role->value : null,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'patient_id' => $patientId,
            'outcome' => $outcome,
        ]);
    }
}