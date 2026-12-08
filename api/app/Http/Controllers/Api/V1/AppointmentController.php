<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\AppointmentResource;
use App\Models\Appointment;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    /** A patient only ever sees their own appointments. */
    private function own(Request $request): Builder
    {
        return Appointment::query()->where('patient_id', $request->user('patient')->id);
    }

    private function audit(Request $request, string $action, ?int $id = null, string $outcome = 'success'): void
    {
        $patient = $request->user('patient');

        AuditLog::record($patient, $action, 'Appointment', $id, $patient->id, $outcome);
    }

    public function index(Request $request): JsonResponse
    {
        $appointments = $this->own($request)
            ->with('practitioner')
            ->orderByRaw('COALESCE(start_at, requested_start) ASC')
            ->get();

        $this->audit($request, 'read');

        return response()->json([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $appointments->count(),
            'entry' => $appointments
                ->map(fn (Appointment $a) => ['resource' => (new AppointmentResource($a))->resolve()])
                ->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'requested_start' => ['required', 'date', 'after:now'],
            'practitioner_id' => [
                'nullable',
                'integer',
                Rule::exists('staff', 'id')->where(
                    fn ($query) => $query->where('role', Role::Clinician->value)->where('is_active', true)
                ),
            ],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $appointment = Appointment::create([
            'patient_id' => $request->user('patient')->id,
            'status' => AppointmentStatus::Proposed,
            // Always store UTC, whatever offset the client sent.
            'requested_start' => Carbon::parse($data['requested_start'])->setTimezone('UTC'),
            'practitioner_id' => $data['practitioner_id'] ?? null,
            'reason' => $data['reason'],
        ]);

        $this->audit($request, 'create', $appointment->id);

        return (new AppointmentResource($appointment->load('practitioner')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, int $appointment): AppointmentResource
    {
        // Someone else's appointment looks exactly like one that does not exist.
        $model = $this->own($request)->with('practitioner')->findOrFail($appointment);

        $this->audit($request, 'read', $model->id);

        return new AppointmentResource($model);
    }

    /** DELETE = the patient cancels their own appointment. */
    public function destroy(Request $request, int $appointment): JsonResponse|AppointmentResource
    {
        $model = $this->own($request)->with('practitioner')->findOrFail($appointment);

        $closed = ! $model->status->isOpen()
            || ($model->status === AppointmentStatus::Booked && $model->start_at?->isPast());

        if ($closed) {
            $this->audit($request, 'update', $model->id, 'denied');

            return response()->json(['message' => 'This appointment can no longer be cancelled.'], 409);
        }

        $model->update([
            'status' => AppointmentStatus::Cancelled,
            'cancellation_reason' => 'Cancelled by patient',
        ]);

        $this->audit($request, 'update', $model->id);

        return new AppointmentResource($model);
    }
}