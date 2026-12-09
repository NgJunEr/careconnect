<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordChanged
{
    /** Staff with a temporary password can only reach the change-password page and sign out. */
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('staff')->user()?->must_change_password) {
            return redirect()
                ->route('admin.password.edit')
                ->with('status', 'Please choose your own password before you continue.');
        }

        return $next($request);
    }
}