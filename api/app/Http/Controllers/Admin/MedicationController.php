<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MedicationStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Medication;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MedicationController extends Controller
{
    public function index(Patient $patient): View
    {
        $medications = Medication::query()
            ->where('patient_id', $patient->id)
            ->with('prescriber')
            ->orderBy('status')
            ->orderBy('name')
            ->get();

        $this->audit('read', $patient);

        return view('admin.medications.index', [
            'patient' => $patient,
            'medications' => $medications,
            'today' => now(config('app.clinic_timezone'))->format('Y-m-d'),
        ]);
    }

    public function store(Request $request, Patient $patient): RedirectResponse
    {
        // The form has several time boxes: drop the empty ones.
        $request->merge([
            'dose_times' => array_values(array_filter((array) $request->input('dose_times'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'dosage_text' => ['required', 'string', 'max:500'],
            'dose_times' => ['required', 'array', 'max:4'],
            'dose_times.*' => ['date_format:H:i', 'distinct'],
            'start_date' => ['required', 'date'],
        ]);

        sort($data['dose_times']);

        $medication = Medication::create($data + [
            'patient_id' => $patient->id,
            'prescriber_id' => auth('staff')->id(),
            'status' => MedicationStatus::Active,
        ]);

        $this->audit('create', $patient, $medication->id);

        return $this->done($patient, 'Medication added.');
    }

    /** Medications are stopped, never deleted, so the history stays. */
    public function stop(Patient $patient, Medication $medication): RedirectResponse
    {
        abort_unless($medication->patient_id === $patient->id, 404);

        $medication->update(['status' => MedicationStatus::Stopped]);

        $this->audit('update', $patient, $medication->id);

        return $this->done($patient, 'Medication stopped.');
    }

    private function audit(string $action, Patient $patient, ?int $medicationId = null): void
    {
        AuditLog::record(auth('staff')->user(), $action, 'MedicationRequest', $medicationId, $patient->id);
    }

    private function done(Patient $patient, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.medications.index', $patient)
            ->with('status', $message);
    }
}