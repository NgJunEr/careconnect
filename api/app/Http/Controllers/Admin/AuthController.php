<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Staff;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('admin.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $email = $credentials['email'];

        // Only active staff may sign in.
        $credentials['is_active'] = true;

        if (! Auth::guard('staff')->attempt($credentials)) {
            // Only real accounts are recorded: an unknown email has no one to record it against.
            $account = Staff::where('email', $email)->first();

            if ($account) {
                AuditLog::record($account, 'login', 'Session', null, null, 'denied');
            }

            // One generic message: do not reveal whether the account exists or is inactive.
            return back()
                ->withErrors(['email' => 'These details do not match an active staff account.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        AuditLog::record(Auth::guard('staff')->user(), 'login', 'Session');

        return redirect()->intended('/admin');
    }

    public function logout(Request $request): RedirectResponse
    {
        AuditLog::record(Auth::guard('staff')->user(), 'logout', 'Session');

        Auth::guard('staff')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}