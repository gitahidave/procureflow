<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class RegisteredUserController extends Controller
{
    /**
     * Handle an incoming registration request.
     *
     * @throws \Illuminate\Validation\ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'kra_pin' => ['required', 'string', 'regex:/^[AP]\d{9}[A-Z]$/i'],
            'company_name' => 'required|string|max:255',
            'address' => 'nullable|string|max:255',
            'county' => 'nullable|string|max:100',
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:users',
            'phone_number' => 'required|string|max:20',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $pin = strtoupper(trim($request->kra_pin));

        $user = DB::transaction(function () use ($request, $pin) {
            $company = Company::where('kra_pin', $pin)->first();

            if (!$company) {
                // Scenario 1: Founding Tenant Setup -> Auto-provision as Active IT Admin
                $company = Company::create([
                    'kra_pin' => $pin,
                    'name' => $request->company_name,
                    'address' => $request->address,
                    'county' => $request->county,
                ]);

                return User::create([
                    'company_id' => $company->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'role' => 'admin',
                    'status' => 'active',
                    'company_name' => $company->name,
                    'phone_number' => $request->phone_number,
                ]);
            }

            // Scenario 2: Company Already Exists -> Queue Staff Request for Admin Approval
            return User::create([
                'company_id' => $company->id,
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'buyer', // Default pending role until Admin assigns final role
                'status' => 'pending',
                'company_name' => $company->name,
                'phone_number' => $request->phone_number,
            ]);
        });

        event(new Registered($user));
        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
