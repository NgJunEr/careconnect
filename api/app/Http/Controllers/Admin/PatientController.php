<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(): View
    {
        return $this->list();
    }

    /** POST, so patient names and emails never appear in the URL or server logs. */
    public function search(Request $request): View
    {
        $data = $request->validate(['term' => ['nullable', 'string', 'max:100']]);

        return $this->list($data['term'] ?? null);
    }

    public function show(Patient $patient): View
    {
        $this->audit('read', $patient);

        return view('admin.patients.show', ['patient' => $patient]);
    }

    public function create(): View
    {
        return view('admin.patients.form', ['patient' => new Patient]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules() + [
            // Same minimum as registration in the app.
            'password' => ['required', 'string', 'min:12'],
        ]);

        $patient = Patient::create($data + ['is_active' => true]);

        $this->audit('create', $patient);

        return $this->done($patient, 'Patient registered.');
    }

    public function edit(Patient $patient): View
    {
        $this->audit('read', $patient);

        return view('admin.patients.form', ['patient' => $patient]);
    }

    public function update(Request $request, Patient $patient): RedirectResponse
    {
        // No password here: editing details never changes how the patient signs in.
        $patient->update($request->validate($this->rules($patient)));

        $this->audit('update', $patient);

        return $this->done($patient, 'Patient updated.');
    }

    /** Locks the mobile account and signs the patient out everywhere. */
    public function lock(Patient $patient): RedirectResponse
    {
        $patient->update(['is_active' => false]);
        $patient->tokens()->delete();

        $this->audit('update', $patient);

        return $this->done($patient, 'Mobile account locked.');
    }

    public function unlock(Patient $patient): RedirectResponse
    {
        $patient->update(['is_active' => true]);

        $this->audit('update', $patient);

        return $this->done($patient, 'Mobile account unlocked.');
    }

    private function rules(?Patient $patient = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('patients', 'email')->ignore($patient?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before:today'],
        ];
    }

    private function list(?string $term = null): View
    {
        $patients = Patient::query()
            ->when($term, fn ($query) => $query->where(
                fn ($match) => $match
                    ->whereLike('name', "%{$term}%")
                    ->orWhereLike('email', "%{$term}%")
            ))
            ->orderBy('name')
            ->limit(50)
            ->get();

        AuditLog::record(auth('staff')->user(), 'read', 'Patient');

        return view('admin.patients.index', ['patients' => $patients, 'term' => $term]);
    }

    private function audit(string $action, Patient $patient): void
    {
        AuditLog::record(auth('staff')->user(), $action, 'Patient', $patient->id, $patient->id);
    }

    private function done(Patient $patient, string $message): RedirectResponse
    {
        return redirect()
            ->route('admin.patients.show', $patient)
            ->with('status', $message);
    }
}