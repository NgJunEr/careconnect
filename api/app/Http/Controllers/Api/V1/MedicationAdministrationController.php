<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\MedicationStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\MedicationAdministrationResource;
use App\Models\AuditLog;
use App\Models\DoseLog;
use App\Models\Medication;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class MedicationAdministrationController extends Controller
{
    /** The patient's calendar day, in the clinic's timezone. */
    private function today(): string
    {
        return now(config('app.clinic_timezone'))->toDateString();
    }

    private function audit(Request $request, string $action, ?int $id = null, string $outcome = 'success'): void
    {
        $patient = $request->user('patient');

        AuditLog::record($patient, $action, 'MedicationAdministration', $id, $patient->id, $outcome);
    }

    /** The doses taken on one day (default today). Only the patient's own. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);

        $logs = DoseLog::query()
            ->where('patient_id', $request->user('patient')->id)
            ->where('scheduled_date', $data['date'] ?? $this->today())
            ->with('medication')
            ->orderBy('scheduled_time')
            ->get();

        $this->audit($request, 'read');

        return response()->json([
            'resourceType' => 'Bundle',
            'type' => 'searchset',
            'total' => $logs->count(),
            'entry' => $logs
                ->map(fn (DoseLog $log) => ['resource' => (new MedicationAdministrationResource($log))->resolve()])
                ->values(),
        ]);
    }

    /** Marks today's dose as taken. Doing it twice is harmless. */
    public function store(Request $request): JsonResponse
    {
        $patient = $request->user('patient');

        $data = $request->validate([
            'medication_id' => ['required', 'integer'],
            'scheduled_time' => ['required', 'date_format:H:i'],
        ]);

        // Someone else's medication looks exactly like one that does not exist.
        $medication = Medication::query()
            ->where('patient_id', $patient->id)
            ->findOrFail($data['medication_id']);

        $today = $this->today();
        $due = $medication->status === MedicationStatus::Active
            && $medication->start_date->toDateString() <= $today
            && in_array($data['scheduled_time'], $medication->dose_times, true);

        if (! $due) {
            $this->audit($request, 'create', null, 'denied');

            return response()->json(['message' => 'That dose is not due for this medication.'], 422);
        }

        $log = DoseLog::firstOrCreate(
            [
                'medication_id' => $medication->id,
                'scheduled_date' => $today,
                'scheduled_time' => $data['scheduled_time'],
            ],
            [
                'patient_id' => $patient->id,
                'taken_at' => now(),
            ],
        );

        $this->audit($request, 'create', $log->id);

        return (new MedicationAdministrationResource($log->load('medication')))
            ->response()
            ->setStatusCode($log->wasRecentlyCreated ? 201 : 200);
    }

    /** Undo a mistaken tap. */
    public function destroy(Request $request, int $dose): Response
    {
        $log = DoseLog::query()
            ->where('patient_id', $request->user('patient')->id)
            ->findOrFail($dose);

        $log->delete();

        $this->audit($request, 'update', $log->id);

        return response()->noContent();
    }
}