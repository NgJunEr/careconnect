<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function index(): View
    {
        $query = fn () => Appointment::query()->with(['patient', 'practitioner']);

        $this->audit('read');

        return view('admin.appointments.index', [
            'sections' => [
                'Pending requests' => $query()
                    ->where('status', AppointmentStatus::Proposed->value)
                    ->orderBy('requested_start')
                    ->get(),
                'Upcoming' => $query()
                    ->where('status', AppointmentStatus::Booked->value)
                    ->where('start_at', '>', now())
                    ->orderBy('start_at')
                    ->get(),
                // Booked visits whose time has passed still need an outcome.
                'Awaiting outcome' => $query()
                    ->where('status', AppointmentStatus::Booked->value)
                    ->where('start_at', '<=', now())
                    ->orderBy('start_at')
                    ->get(),
            ],
        ]);
    }

    public function show(Appointment $appointment): View
    {
        $this->audit('read', $appointment);

        return view('admin.appointments.show', [
            'appointment' => $appointment->load(['patient', 'practitioner']),
            'clinicians' => $this->clinicians(),
        ]);
    }

    /** The form for booking an appointment for a patient who did not request one. */
    public function create(Patient $patient): View
    {
        return view('admin.appointments.create', [
            'patient' => $patient,
            'clinicians' => $this->clinicians(),
        ]);
    }

    /** Staff-booked: goes straight to "booked" and shows in the patient's app. */
    public function store(Request $request, Patient $patient): RedirectResponse
    {
        $timezone = config('app.clinic_timezone');

        $data = $request->validate([
            'start_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:'.now($timezone)->format('Y-m-d\TH:i')],
            'practitioner_id' => ['required', 'integer', $this->clinicianRule()],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $start = Carbon::createFromFormat('Y-m-d\TH:i', $data['start_at'], $timezone)
            ->startOfMinute()
            ->utc();

        $appointment = Appointment::create([
            'patient_id' => $patient->id,
            'practitioner_id' => $data['practitioner_id'],
            'status' => AppointmentStatus::Booked,
            'requested_start' => $start,
            'start_at' => $start,
            'reason' => $data['reason'],
        ]);

        $this->audit('create', $appointment);

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('status', 'Appointment booked.');
    }

    /** Confirms a request, or reschedules a booking. */
    public function confirm(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->ensure($appointment->status->isOpen(), $appointment, 'This appointment is already closed.');

        $timezone = config('app.clinic_timezone');

        $data = $request->validate([
            // Typed in clinic time, so "after now" is compared in clinic time too.
            'start_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:'.now($timezone)->format('Y-m-d\TH:i')],
            'practitioner_id' => ['required', 'integer', $this->clinicianRule()],
        ]);

        $appointment->update([
            'status' => AppointmentStatus::Booked,
            'start_at' => Carbon::createFromFormat('Y-m-d\TH:i', $data['start_at'], $timezone)
                ->startOfMinute()
                ->utc(),
            'practitioner_id' => $data['practitioner_id'],
        ]);

        return $this->done($appointment, 'Appointment booked.');
    }

    /** Declines a request, or cancels a booking. A reason is always required. */
    public function cancel(Request $request, Appointment $appointment): RedirectResponse
    {
        $this->ensure($appointment->status->isOpen(), $appointment, 'This appointment is already closed.');

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:500'],
        ]);

        $appointment->update([
            'status' => AppointmentStatus::Cancelled,
            'cancellation_reason' => $data['cancellation_reason'],
        ]);

        return $this->done($appointment, 'Appointment cancelled.');
    }

    public function fulfilled(Appointment $appointment): RedirectResponse
    {
        return $this->close($appointment, AppointmentStatus::Fulfilled, 'Marked as fulfilled.');
    }

    public function noshow(Appointment $appointment): RedirectResponse
    {
        return $this->close($appointment, AppointmentStatus::NoShow, 'Marked as no-show.');
    }

    private function close(Appointment $appointment, AppointmentStatus $status, string $message): RedirectResponse
    {
        $this->ensure(
            $appointment->status === AppointmentStatus::Booked && $appointment->start_at?->isPast(),
            $appointment,
            'Only a booked appointment whose time has passed can be closed.'
        );

        $appointment->update(['status' => $status]);

        return $this->done($appointment, $message);
    }

    /** Active clinicians: the only people an appointment can be booked with. */
    private function clinicians()
    {
        return Staff::query()
            ->where('role', Role::Clinician->value)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function clinicianRule()
    {
        return Rule::exists('staff', 'id')->where(
            fn ($query) => $query->where('role', Role::Clinician->value)->where('is_active', true)
        );
    }

    /** Records a refused change, then stops with 409. */
    private function ensure(bool $allowed, Appointment $appointment, string $message): void
    {
        if (! $allowed) {
            $this->audit('update', $appointment, 'denied');

            abort(409, $message);
        }
    }

    private function audit(string $action, ?Appointment $appointment = null, string $outcome = 'success'): void
    {
        AuditLog::record(
            auth('staff')->user(),
            $action,
            'Appointment',
            $appointment?->id,
            $appointment?->patient_id,
            $outcome,
        );
    }

    private function done(Appointment $appointment, string $message): RedirectResponse
    {
        $this->audit('update', $appointment);

        return redirect()
            ->route('admin.appointments.show', $appointment)
            ->with('status', $message);
    }
}