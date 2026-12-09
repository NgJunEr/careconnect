<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'actor_type' => ['nullable', Rule::in(['patient', 'staff'])],
            'actor_id' => ['nullable', 'integer'],
            'patient_id' => ['nullable', 'integer'],
            'action' => ['nullable', Rule::in(['read', 'create', 'update', 'login', 'logout'])],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $query = AuditLog::query()->latest('id');

        foreach (['actor_type', 'actor_id', 'patient_id', 'action'] as $column) {
            if (filled($filters[$column] ?? null)) {
                $query->where($column, $filters[$column]);
            }
        }

        if (filled($filters['date'] ?? null)) {
            // The date is a clinic day; the database is in UTC.
            $day = Carbon::createFromFormat('Y-m-d', $filters['date'], config('app.clinic_timezone'));

            $query->whereBetween('created_at', [
                $day->copy()->startOfDay()->utc(),
                $day->copy()->endOfDay()->utc(),
            ]);
        }

        $entries = $query->simplePaginate(25)->withQueryString();

        // Looking at the log is recorded too (after the query, so it is not in this page).
        AuditLog::record(auth('staff')->user(), 'read', 'AuditLog');

        return view('admin.audit.index', ['entries' => $entries, 'filters' => $filters]);
    }
}