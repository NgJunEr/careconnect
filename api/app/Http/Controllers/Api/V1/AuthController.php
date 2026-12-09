<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Patient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:patients,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'password' => ['required', 'string', 'min:12'],
        ]);

        $patient = Patient::create($data);

        AuditLog::record($patient, 'create', 'Patient', $patient->id, $patient->id);

        return response()->json([
            'token' => $patient->createToken('mobile')->plainTextToken,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $patient = Patient::where('email', $credentials['email'])->first();

        // One generic answer for unknown email, wrong password and locked account.
        if (! $patient || ! $patient->is_active || ! Hash::check($credentials['password'], $patient->password)) {
            // Only real accounts are recorded: an unknown email has no one to record it against.
            if ($patient) {
                AuditLog::record($patient, 'login', 'Session', null, $patient->id, 'denied');
            }

            return response()->json(['message' => 'These details do not match an active account.'], 401);
        }

        AuditLog::record($patient, 'login', 'Session', null, $patient->id);

        return response()->json([
            'token' => $patient->createToken('mobile')->plainTextToken,
        ]);
    }

    public function logout(Request $request): Response
    {
        $patient = $request->user('patient');

        AuditLog::record($patient, 'logout', 'Session', null, $patient->id);

        $patient->currentAccessToken()->delete();

        return response()->noContent();
    }
}