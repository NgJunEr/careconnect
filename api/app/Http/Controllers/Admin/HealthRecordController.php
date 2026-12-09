<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VitalType;
use App\Http\Controllers\Controller;
use App\Models\Allergy;
use App\Models\AuditLog;
use App\Models\Condition;
use App\Models\Observation;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HealthRecordController extends Controller
{
    public function index(Patient $patient): View
    {
        foreach (['AllergyIntolerance', 'Condition', 'Observation'] as $type) {
            $this->audit('read', $type, $patient);
        }

        return view('admin.health.index', [
            'patient' => $patient,
            'allergies' => Allergy::where('patient_id', $patient->id)->orderBy('status')->orderBy('substance')->get(),
            'conditions' => Condition::where('patient_id', $patient->id)->orderBy('status')->orderBy('name')->get(),
            'vitals' => Observation::where('patient_id', $patient->id)->orderByDesc('effective_at')->limit(20)->get(),
            'types' => VitalType::cases(),
            'timezone' => config('app.clinic_timezone'),
        ]);
    }

    public function storeAllergy(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'substance' => ['required', 'string', 'max:255'],
            'reaction' => ['nullable', 'string', 'max:255'],
            'criticality' => ['required', Rule::in(['low', 'high'])],
        ]);

        $allergy = Allergy::create($data + $this->recordedFor($patient));

        $this->audit('create', 'AllergyIntolerance', $patient, $allergy->id);

        return $this->done($patient, 'Allergy added.');
    }

    public function storeCondition(Request $request, Patient $patient): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'onset_date' => ['nullable', 'date', 'before_or_equal:today'],
        ]);

        $condition = Condition::create($data + $this->recordedFor($patient));

        $this->audit('create', 'Condition', $patient, $condition->id);

        return $this->done($patient, 'Condition added.');
    }

    public function storeVital(Request $request, Patient $patient): RedirectResponse
    {
        $timezone = config('app.clinic_timezone');

        $data = $request->validate([
            'type' => ['required', Rule::enum(VitalType::class)],
            'value' => ['required', 'numeric', 'min:1', 'max:500'],
            'value_secondary' => ['nullable', 'required_if:type,blood_pressure', 'numeric', 'min:1', 'max:500'],
            'measured_at' => [
                'required',
                'date_format:Y-m-d\TH:i',
                'before_or_equal:'.now($timezone)->format('Y-m-d\TH:i'),
            ],
        ]);

        $vital = Observation::create([
            'type' => $data['type'],
            'value' => $data['value'],
            // Only blood pressure has a second number.
            'value_secondary' => $data['type'] === VitalType::BloodPressure->value ? $data['value_secondary'] : null,
            'effective_at' => Carbon::parse($data['measured_at'], $timezone)->utc(),
        ] + $this->recordedFor($patient));

        $this->audit('create', 'Observation', $patient, $vital->id);

        return $this->done($patient, 'Vital sign recorded.');
    }

    public function inactivateAllergy(Patient $patient, Allergy $allergy): RedirectResponse
    {
        abort_unless($allergy->patient_id === $patient->id, 404);

        $allergy->update(['status' => 'inactive']);

        $this->audit('update', 'AllergyIntolerance', $patient, $allergy->id);

        return $this->done($patient, 'Allergy marked inactive.');
    }

    public function resolveCondition(Patient $patient, Condition $condition): RedirectResponse
    {
        abort_unless($condition->patient_id === $patient->id, 404);

        $condition->update(['status' => 'resolved']);

        $this->audit('update', 'Condition', $patient, $condition->id);

        return $this->done($patient, 'Condition marked resolved.');
    }

    private function recordedFor(Patient $patient): array
    {
        return ['patient_id' => $patient->id, 'recorder_id' => auth('staff')->id()];
    }

    private function audit(string $action, string $type, Patient $patient, ?int $id = null): void
    {
        AuditLog::record(auth('staff')->user(), $action, $type, $id, $patient->id);
    }

    private function done(Patient $patient, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.health.index', $patient)
            ->with('status', $message);
    }
}