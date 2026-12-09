<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StaffController extends Controller
{
    public function index(): View
    {
        AuditLog::record(auth('staff')->user(), 'read', 'Staff');

        return view('admin.staff.index', [
            'accounts' => Staff::orderBy('name')->get(),
            'roles' => Role::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('staff', 'email')],
            'role' => ['required', Rule::enum(Role::class)],
            'password' => ['required', 'string', 'min:12'],
        ]);

        // The password is temporary: the new person must choose their own at first sign-in.
        $staff = Staff::create($data + ['is_active' => true, 'must_change_password' => true]);

        $this->audit('create', $staff);

        return $this->done('Staff account created.');
    }

    public function changeRole(Request $request, Staff $staff): RedirectResponse
    {
        if ($this->isSelf($staff)) {
            return $this->refuse('You cannot change your own role.');
        }

        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)]]);

        $staff->update($data);

        $this->audit('update', $staff);

        return $this->done('Role updated.');
    }

    public function deactivate(Staff $staff): RedirectResponse
    {
        if ($this->isSelf($staff)) {
            return $this->refuse('You cannot deactivate your own account.');
        }

        // Access stops on the next request: the role check looks at is_active every time.
        $staff->update(['is_active' => false]);

        $this->audit('update', $staff);

        return $this->done('Account deactivated.');
    }

    public function activate(Staff $staff): RedirectResponse
    {
        $staff->update(['is_active' => true]);

        $this->audit('update', $staff);

        return $this->done('Account activated.');
    }

    /** An administrator can never remove their own access, so one always remains. */
    private function isSelf(Staff $staff): bool
    {
        return $staff->is(auth('staff')->user());
    }

    private function refuse(string $message): RedirectResponse
    {
        return redirect()->route('admin.staff.index')->withErrors(['staff' => $message]);
    }

    private function audit(string $action, Staff $staff): void
    {
        AuditLog::record(auth('staff')->user(), $action, 'Staff', $staff->id);
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('admin.staff.index')->with('status', $message);
    }
}