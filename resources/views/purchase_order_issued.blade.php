<x-mail::message>
# Purchase Order Issued — PO #{{ $purchaseOrder->id }}

Hello **{{ $purchaseOrder->supplier->name }}** ({{ $purchaseOrder->supplier->company_name }}),

Congratulations! Your quote for **{{ $purchaseOrder->rfq->title }}** has been accepted by **{{ $purchaseOrder->buyer->company_name }}**. A formal Purchase Order has been generated.

<x-mail::panel>
- **Purchase Order ID:** PO-{{ $purchaseOrder->id }}
- **RFQ Reference:** {{ $purchaseOrder->rfq->title }}
- **Approved Amount:** KES {{ number_format($purchaseOrder->total_amount, 2) }}
- **Delivery Timeline:** {{ $purchaseOrder->bid->delivery_days }} Days
- **Settlement Method:** M-Pesa ({{ $purchaseOrder->supplier->phone_number }})
</x-mail::panel>

<x-mail::button :url="route('purchase-orders.index')">
View Purchase Order
</x-mail::button>

Please prepare the items for dispatch according to the agreed schedule. You will receive an automated M-Pesa disbursement notification once Finance processes the settlement.

Thanks,<br>
**{{ config('app.name') }}**
</x-mail::message>
