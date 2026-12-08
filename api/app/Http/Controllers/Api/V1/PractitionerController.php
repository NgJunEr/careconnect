<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Staff;
use Illuminate\Http\JsonResponse;

class PractitionerController extends Controller
{
    /** Active clinicians a patient may choose in the request form (name only). */
    public function index(): JsonResponse
    {
        $clinicians = Staff::query()
            ->where('role', Role::Clinician->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        return response()->json([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $clinicians->count(),
            'entry' => $clinicians->map(fn (Staff $s) => ['resource' => [
                'resourceType' => 'Practitioner',
                'id' => (string) $s->id,
                'active' => true,
                'name' => [['text' => $s->name]],
            ]])->values(),
        ]);
    }
}