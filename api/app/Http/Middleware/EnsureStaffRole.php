<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffRole
{
    /**
     * Allow the request only for active staff whose role is in the list.
     * Usage: ->middleware('role:clinician,administrator')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $staff = Auth::guard('staff')->user();

        $allowed = array_map(fn (string $role) => Role::from($role), $roles);

        // Checked on every request, so deactivation takes effect immediately.
        if (! $staff || ! $staff->is_active || ! $staff->hasRole(...$allowed)) {
            abort(403);
        }

        return $next($request);
    }
}