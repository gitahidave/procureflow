<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationStatusMail;
use App\Models\Company;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rules;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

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

        [$user, $company] = DB::transaction(function () use ($request, $pin) {
            $existingCompany = Company::where('kra_pin', $pin)->first();

            if (!$existingCompany) {
                // Scenario 1: Founding Tenant Setup -> Auto-provision as Active IT Admin
                $createdCompany = Company::create([
                    'kra_pin' => $pin,
                    'name' => $request->company_name,
                    'address' => $request->address,
                    'county' => $request->county,
                ]);

                $createdUser = User::create([
                    'company_id' => $createdCompany->id,
                    'name' => $request->name,
                    'email' => $request->email,
                    'password' => Hash::make($request->password),
                    'role' => 'admin',
                    'status' => 'active',
                    'company_name' => $createdCompany->name,
                    'phone_number' => $request->phone_number,
                ]);

                return [$createdUser, $createdCompany];
            }

            // Scenario 2: Company Already Exists -> Queue Staff Request for Admin Approval
            $pendingUser = User::create([
                'company_id' => $existingCompany->id,
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => 'buyer', // Default pending role until Admin assigns final role
                'status' => 'pending',
                'company_name' => $existingCompany->name,
                'phone_number' => $request->phone_number,
            ]);

            return [$pendingUser, $existingCompany];
        });

        event(new Registered($user));
        Mail::to($user->email)->queue(new RegistrationStatusMail($user, $company));
        Auth::login($user);

        $flashMessage = $user->status === 'pending'
            ? "Account created for {$company->name}. Your access is pending IT Admin approval."
            : "Welcome to ProcureFlow! {$company->name} is ready and you are signed in as IT Admin.";

        return redirect(route('dashboard', absolute: false))
            ->with('status', $flashMessage);
    }
}
