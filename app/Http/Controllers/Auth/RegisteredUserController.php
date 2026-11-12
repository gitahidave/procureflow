<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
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
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'role' => 'required|in:buyer,supplier,finance_admin',
            'company_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:255',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        // Supplier Safety Check:
        // Suppliers are external vendors and should never be bootstrapped as company admins.
        if ($request->role === 'supplier') {
            $assignedRole = 'supplier';
        } else {
            // Check if any internal staff (admin, buyer, finance_admin) already exists for this company
            $companyHasStaff = User::where('company_name', $request->company_name)
                ->whereIn('role', ['admin', 'buyer', 'finance_admin'])
                ->exists();

            // Bootstrap first internal staff member as 'admin', otherwise honor their selected role
            $assignedRole = !$companyHasStaff ? 'admin' : ($request->role ?? 'buyer');
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $assignedRole,
            'company_name' => $request->company_name,
            'phone_number' => $request->phone_number,
        ]);

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
