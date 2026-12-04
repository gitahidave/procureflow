<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\DeliveryProof;
use App\Models\PurchaseOrder;
use App\Services\CloudinaryUploadService;
use App\Services\EtimsInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;

class PurchaseOrderController extends Controller
{
    // Display list of Purchase Orders with search and status filtering
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'status']);

        $orders = PurchaseOrder::with([
            'rfq',
            'buyer',
            'supplier',
            'payments' => fn ($query) => $query->latest(),
            'deliveryProofs.user',
        ])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $cleanId = preg_replace('/^PO-/i', '', trim($search));

                $query->where(function ($q) use ($search, $cleanId) {
                    if ($cleanId !== '' && is_numeric($cleanId)) {
                        $q->where('id', (int) $cleanId);
                    }

                    $q->orWhereHas('rfq', function ($rfqQuery) use ($search) {
                        $rfqQuery->where('title', 'like', "%{$search}%");
                    })->orWhereHas('buyer', function ($buyerQuery) use ($search) {
                        $buyerQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('company_name', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%");
                    });
                });
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->get()
            ->each(function (PurchaseOrder $order) {
                $order->setAttribute('latest_payment', $order->payments->first());
            });

        return Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders' => $orders,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    // Award a winning bid and create a Purchase Order
    public function store(Request $request, Bid $bid): RedirectResponse
    {
        $bid->loadMissing('rfq');
        $rfq = $bid->rfq;

        if (! $rfq) {
            return back()->with('error', 'Associated RFQ could not be found.');
        }

        abort_unless((int) $request->user()->id === (int) $rfq->user_id, 403, 'You are not authorized to award bids for this RFQ.');

        if ($rfq->status !== 'open' || $bid->status !== 'pending') {
            return back()->with('error', 'Only pending bids on an open RFQ can be awarded.');
        }

        DB::transaction(function () use ($request, $bid, $rfq) {
            $lockedRfq = $rfq->newQuery()->lockForUpdate()->findOrFail($rfq->id);

            if ($lockedRfq->status !== 'open') {
                return;
            }

            $bid->update(['status' => 'accepted']);

            $lockedRfq->bids()
                ->where('id', '!=', $bid->id)
                ->where('status', 'pending')
                ->update(['status' => 'rejected']);

            $lockedRfq->update(['status' => 'awarded']);

            $poNumber = 'PO-' . now()->format('Ymd') . '-' . strtoupper(Str::random(5));

            PurchaseOrder::create([
                'po_number' => $poNumber,
                'rfq_id' => $lockedRfq->id,
                'bid_id' => $bid->id,
                'buyer_id' => $request->user()->id,
                'supplier_id' => $bid->user_id ?? $bid->supplier_id,
                'company_id' => $lockedRfq->company_id ?? $request->user()->company_id,
                'total_amount' => $bid->bid_amount,
                'status' => 'issued',
            ]);
        });

        return redirect()
            ->route('rfqs.index')
            ->with('success', 'Bid awarded and Purchase Order generated.');
    }

    public function generateEtimsInvoice(PurchaseOrder $purchaseOrder, EtimsInvoiceService $etimsService)
    {
        $etimsService->generateAndTransmit($purchaseOrder);

        return back()->with('success', 'eTIMS tax invoice record processed.');
    }

    public function showInvoice(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load([
            'rfq.items',
            'buyer',
            'supplier',
            'payments' => fn ($query) => $query->latest(),
        ]);
        $purchaseOrder->setAttribute('latest_payment', $purchaseOrder->payments->first());

        return Inertia::render('PurchaseOrders/Invoice', [
            'order' => $purchaseOrder,
        ]);
    }

    // Upload visual proof of delivery (PoD) for a Purchase Order
    public function uploadProof(
        Request $request,
        PurchaseOrder $purchaseOrder,
        CloudinaryUploadService $cloudinary
    ) {
        $validated = $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'notes' => 'nullable|string|max:500',
        ]);

        $imagePath = $cloudinary->upload($validated['image']);

        DeliveryProof::create([
            'purchase_order_id' => $purchaseOrder->id,
            'user_id' => $request->user()->id,
            'image_path' => $imagePath,
            'uploaded_by_role' => $request->user()->role,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Delivery proof uploaded successfully.');
    }
}
