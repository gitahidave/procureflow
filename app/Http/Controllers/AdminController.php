<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $admin = $request->user();
        $companyName = $admin?->company_name;

        $hasKraPin = Schema::hasColumn('users', 'kra_pin');
        $hasStatus = Schema::hasColumn('users', 'status');

        $columns = ['id', 'name', 'email', 'role', 'company_name', 'phone_number', 'created_at'];
        if ($hasKraPin) {
            $columns[] = 'kra_pin';
        }
        if ($hasStatus) {
            $columns[] = 'status';
        }

        $usersQuery = User::query()->select($columns)->latest();
        if ($companyName) {
            $usersQuery->where('company_name', $companyName);
        }
        $users = $usersQuery->get();

        $paymentsQuery = Payment::with([
            'purchaseOrder.supplier:id,company_name',
            'purchaseOrder.rfq:id,title',
        ])->latest();

        if ($companyName) {
            $paymentsQuery->whereHas('purchaseOrder.buyer', function ($q) use ($companyName) {
                $q->where('company_name', $companyName);
            });
        }
        $payments = $paymentsQuery->get();

        $rfqsQuery = Rfq::with('buyer:id,company_name')->latest();
        if ($companyName) {
            $rfqsQuery->whereHas('buyer', function ($q) use ($companyName) {
                $q->where('company_name', $companyName);
            });
        }
        $rfqs = $rfqsQuery->get();

        return Inertia::render('Admin/Index', [
            'users' => $users,
            'payments' => $payments,
            'rfqs' => $rfqs,
            'stats' => [
                'total_users' => $users->count(),
                'pending_users' => $hasStatus ? $users->where('status', 'pending')->count() : 0,
                'suppliers' => $users->where('role', 'supplier')->count(),
            ],
        ]);
    }

    public function storeUser(Request $request)
    {
        $admin = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', Password::defaults()],
            'role' => ['required', 'in:admin,buyer,supplier,finance_admin'],
            'phone_number' => ['required', 'string', 'max:20'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'kra_pin' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'in:active,pending,suspended'],
        ]);

        $companyName = ($validated['role'] === 'supplier' && filled($validated['company_name'] ?? null))
            ? trim($validated['company_name'])
            : $admin->company_name;

        $kraPin = filled($validated['kra_pin'] ?? null)
            ? strtoupper(trim($validated['kra_pin']))
            : ($admin->kra_pin ?: null);

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'company_name' => $companyName,
            'phone_number' => $validated['phone_number'],
            'email_verified_at' => now(),
        ];

        if (Schema::hasColumn('users', 'kra_pin')) {
            $data['kra_pin'] = $kraPin;
        }

        if (Schema::hasColumn('users', 'status')) {
            $data['status'] = $validated['status'] ?? 'active';
        }

        User::create($data);

        return back()->with('success', "User {$validated['name']} successfully onboarded.");
    }

    public function updateUser(Request $request, User $user)
    {
        if ($user->company_name !== $request->user()->company_name) {
            abort(403, 'Unauthorized access to cross-company user data.');
        }

        $validated = $request->validate([
            'role' => ['required', 'in:admin,buyer,supplier,finance_admin'],
            'status' => ['nullable', 'in:active,pending,suspended'],
        ]);

        if ($user->id === $request->user()->id && $validated['role'] !== $user->role) {
            return back()->withErrors(['error' => 'You cannot change your own administrative role.']);
        }

        $updateData = ['role' => $validated['role']];
        if (isset($validated['status']) && Schema::hasColumn('users', 'status')) {
            $updateData['status'] = $validated['status'];
        }

        $user->update($updateData);

        return back()->with('success', "Updated {$user->name}'s account.");
    }

    public function updateUserRole(Request $request, User $user)
    {
        return $this->updateUser($request, $user);
    }

    public function resetUserPassword(Request $request, User $user)
    {
        if ($user->company_name !== $request->user()->company_name) {
            abort(403, 'Unauthorized access to cross-company user data.');
        }

        $validated = $request->validate([
            'password' => ['required', Password::defaults()],
        ]);

        $user->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('success', "Password successfully reset for {$user->name}.");
    }

    public function destroyUser(Request $request, User $user)
    {
        if ($user->company_name !== $request->user()->company_name) {
            abort(403, 'Unauthorized access to cross-company user data.');
        }

        if ($user->id === $request->user()->id) {
            return back()->withErrors(['error' => 'You cannot delete your own account.']);
        }

        $user->delete();

        return back()->with('success', "Account for {$user->name} has been removed.");
    }

    public function closeRfq(Request $request, Rfq $rfq)
    {
        if ($rfq->buyer->company_name !== $request->user()->company_name) {
            abort(403, 'Unauthorized action on cross-company requisition.');
        }

        if ($rfq->status !== 'open') {
            return back()->withErrors(['error' => 'Only open RFQs can be force-closed.']);
        }

        $rfq->update(['status' => 'closed']);
        $rfq->bids()->where('status', 'pending')->update(['status' => 'rejected']);

        return back()->with('success', "RFQ #{$rfq->id} has been closed.");
    }
}
