<?php

namespace App\Http\Controllers;

use App\Jobs\SendPurchaseOrderNotification;
use App\Models\Bid;
use App\Models\PurchaseOrder;
use App\Models\DeliveryProof;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PurchaseOrderController extends Controller
{
    public function index()
    {
        $orders = PurchaseOrder::with(['rfq', 'buyer', 'supplier', 'payments', 'deliveryProofs'])
            ->latest()
            ->get();

        return \Inertia\Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders' => $orders,
        ]);
    }


    // Award a bid and generate a Purchase Order (Buyer only)
    public function store(Request $request, Bid $bid)
    {
        $rfq = $bid->rfq;

        if ($rfq->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized action.');
        }

        if ($rfq->status !== 'open') {
            return back()->withErrors(['error' => 'This RFQ has already been awarded or closed.']);
        }

        $purchaseOrder = DB::transaction(function () use ($rfq, $bid) {
            // 1. Mark winning bid as accepted, reject all others
            $bid->update(['status' => 'accepted']);
            $rfq->bids()->where('id', '!=', $bid->id)->update(['status' => 'rejected']);

            // 2. Update RFQ status
            $rfq->update(['status' => 'awarded']);

            // 3. Generate Purchase Order
            return PurchaseOrder::create([
                'rfq_id' => $rfq->id,
                'bid_id' => $bid->id,
                'buyer_id' => $rfq->user_id,
                'supplier_id' => $bid->supplier_id,
                'total_amount' => $bid->bid_amount,
                'status' => 'issued',
            ]);
        });

        // Dispatch queued email notification to the winning supplier
        SendPurchaseOrderNotification::dispatch($purchaseOrder);

        return back()->with('success', 'Bid awarded and Purchase Order issued.');
    }

    public function uploadProof(Request $request, PurchaseOrder $purchaseOrder)
    {
        $validated = $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120', // Max 5MB
            'notes' => 'nullable|string|max:500',
        ]);

        // Store image in storage/app/public/delivery-proofs
        $path = $request->file('image')->store('delivery-proofs', 'public');

        $purchaseOrder->deliveryProofs()->create([
            'user_id' => $request->user()->id,
            'image_path' => $path,
            'uploaded_by_role' => $request->user()->role,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Delivery proof uploaded and verified successfully.');
    }
}
