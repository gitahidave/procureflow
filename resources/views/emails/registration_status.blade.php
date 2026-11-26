<x-mail::message>
<a href="{{ config('app.url') }}" style="display: inline-block; text-decoration: none; margin-bottom: 14px;">
    <span style="display: inline-block; vertical-align: middle; background-color: #3730a3; color: #ffffff; font-weight: 800; font-size: 13px; line-height: 28px; width: 28px; height: 28px; text-align: center; border-radius: 7px; margin-right: 8px;">
        P<span style="color: #34d399;">F</span>
    </span>
    <span style="display: inline-block; vertical-align: middle; font-size: 20px; font-weight: 800; letter-spacing: -0.02em; color: #312e81;">
        ProcureFl<span style="color: #059669;">o</span>w
    </span>
</a>

@if ($user->status === 'pending')
# Request Received — Pending IT Admin Approval

Hello **{{ $user->name }}**,

Your account has been registered under **{{ $company->name }}** (KRA PIN: `{{ $company->kra_pin }}`). Because this organization is already active on ProcureFlow, your access is currently **pending approval** from your company's IT Administrator.

<x-mail::panel>
- **Organization:** {{ $company->name }}
- **KRA PIN:** {{ $company->kra_pin }}
- **Account Status:** Pending Approval
- **Registered Email:** {{ $user->email }}
</x-mail::panel>

Once your IT Administrator approves your account and assigns your role (such as Procurement Officer or Finance Admin), you will have full access to your assigned workspace tools.
@else
# Welcome to ProcureFlow — Workspace Ready

Hello **{{ $user->name }}**,

Your organization workspace for **{{ $company->name }}** has been created, and your account is active as the **IT / System Admin**.

<x-mail::panel>
- **Organization:** {{ $company->name }}
- **KRA PIN:** {{ $company->kra_pin }}
- **Assigned Role:** IT / System Admin (`admin`)
- **Account Status:** Active
</x-mail::panel>

You can now sign in to configure your team, onboard Procurement Officers or Finance Admins from the Admin Panel, and manage procurement workflows.
@endif

<x-mail::button :url="route('dashboard')">
Go to Dashboard
</x-mail::button>

Thanks,<br>
**{{ config('app.name') }}**
</x-mail::message>
