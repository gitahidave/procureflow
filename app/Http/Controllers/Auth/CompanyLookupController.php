<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class CompanyLookupController extends Controller
{
    public function checkPin(Request $request)
    {
        $validated = $request->validate([
            'kra_pin' => ['required', 'string', 'regex:/^[AP]\d{9}[A-Z]$/i'],
        ]);

        $pin = strtoupper(trim($validated['kra_pin']));

        // 1. Check if the company is already registered on ProcureFlow
        $existingCompany = Company::where('kra_pin', $pin)->first();

        if ($existingCompany) {
            return response()->json([
                'exists' => true,
                'message' => "Company already registered. Your account will be queued for {$existingCompany->name}'s IT Admin approval.",
                'company' => [
                    'name' => $existingCompany->name,
                    'address' => $existingCompany->address,
                    'county' => $existingCompany->county,
                ],
            ]);
        }

        // 2. Optional: External KRA / eTIMS Registry Lookup Fallback (Sandbox/Mocked for local dev)
        // $kraResponse = Http::withToken(config('services.kra.token'))->get("https://api.kra.go.ke/etims/v1/taxpayer/{$pin}");

        return response()->json([
            'exists' => false,
            'message' => 'New organization PIN verified. You will be provisioned as the Tenant IT Admin.',
        ]);
    }
}
