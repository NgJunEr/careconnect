<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(): View
    {
        return view('admin.password.edit');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password:staff'],
            'password' => ['required', 'string', 'min:12', 'confirmed', 'different:current_password'],
        ]);

        $staff = auth('staff')->user();

        $staff->update([
            'password' => $data['password'],
            'must_change_password' => false,
        ]);

        AuditLog::record($staff, 'update', 'Staff', $staff->id);

        return redirect()->route('admin.dashboard')->with('status', 'Password changed.');
    }
}