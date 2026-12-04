<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Fhir\PatientResource;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    public function me(Request $request): PatientResource
    {
        return new PatientResource($request->user('patient'));
    }
}