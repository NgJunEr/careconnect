<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Http\Request;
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
        AuditLog::record(auth('staff')->user(), 'read', 'Patient', $patient->id, $patient->id);

        return view('admin.patients.show', ['patient' => $patient]);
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
}