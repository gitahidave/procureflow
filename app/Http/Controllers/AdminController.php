<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function index()
    {
        return Inertia::render('Admin/Index', [
            'users' => User::latest()->get(['id', 'name', 'email', 'role', 'company_name', 'phone_number', 'created_at']),
            'payments' => Payment::with(['purchaseOrder.supplier:id,company_name', 'purchaseOrder.rfq:id,title'])
                ->latest()
                ->get(),
            'rfqs' => Rfq::with('buyer:id,company_name')->latest()->get(),
        ]);
    }

    // Create / Onboard a new user account directly from the UI
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', Password::defaults()],
            'role' => 'required|in:admin,buyer,supplier,finance_admin',
            'company_name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'company_name' => $validated['company_name'],
            'phone_number' => $validated['phone_number'],
            'email_verified_at' => now(), // Auto-verify internal staff accounts
        ]);

        return back()->with('success', "User {$validated['name']} created with role {$validated['role']}.");
    }

    // Update a user's RBAC role
    public function updateUserRole(Request $request, User $user)
    {
        $validated = $request->validate([
            'role' => 'required|in:admin,buyer,supplier,finance_admin',
        ]);

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'You cannot change your own role.']);
        }

        $user->update(['role' => $validated['role']]);

        return back()->with('success', "Updated {$user->name}'s role to {$validated['role']}.");
    }

    // Reset a staff member's password
    public function resetUserPassword(Request $request, User $user)
    {
        $validated = $request->validate([
            'password' => ['required', Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Password reset for {$user->name}.");
    }

    // Remove / Offboard a user
    public function destroyUser(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('success', "Account for {$user->name} removed.");
    }

    // Force-close a stalled RFQ
    public function closeRfq(Rfq $rfq)
    {
        if ($rfq->status !== 'open') {
            return back()->withErrors(['error' => 'Only open RFQs can be force-closed.']);
        }

        $rfq->update(['status' => 'closed']);
        $rfq->bids()->where('status', 'pending')->update(['status' => 'rejected']);

        return back()->with('success', "RFQ #{$rfq->id} has been closed.");
    }
}
