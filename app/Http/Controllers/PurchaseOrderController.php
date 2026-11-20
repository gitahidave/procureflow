<?php

namespace App\Http\Controllers;

use App\Models\DeliveryProof;
use App\Models\PurchaseOrder;
use App\Services\EtimsInvoiceService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PurchaseOrderController extends Controller
{
    // Display list of Purchase Orders with search and status filtering
    public function index(Request $request)
    {
        $filters =$request->only(['search', 'status']);

        $orders = PurchaseOrder::with(['rfq', 'buyer', 'supplier', 'payments', 'deliveryProofs.user'])
            ->when($filters['search'] ?? null, function ($query,$search) {
                $cleanId = preg_replace('/^PO-/i', '', trim($search));

                $query->where(function ($q) use ($search,$cleanId) {
                    if ($cleanId !== '' && is_numeric($cleanId)) {
                        $q->where('id', (int)$cleanId);
                    }

                    $q->orWhereHas('rfq', function ($rfqQuery) use ($search) {
                        $rfqQuery->where('title', 'like', "\%{$search}%");
                    })->orWhereHas('buyer', function ($buyerQuery) use ($search) {
                        $buyerQuery->where('company_name', 'like', "\%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    })->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('company_name', 'like', "\%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhere('phone_number', 'like', "%{$search}%");
                    });
                });
            })
            ->when($filters['status'] ?? null, function ($query,$status) {
                $query->where('status',$status);
            })
            ->latest()
            ->get();

        return Inertia::render('PurchaseOrders/Index', [
            'purchaseOrders' => $orders,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    public function generateEtimsInvoice(PurchaseOrder $purchaseOrder, EtimsInvoiceService $etimsService)
    {
        $etimsService->generateAndTransmit($purchaseOrder);

        return back()->with('success', 'eTIMS tax invoice record processed.');
    }

    public function showInvoice(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['rfq.items', 'buyer', 'supplier', 'payments']);

        return Inertia::render('PurchaseOrders/Invoice', [
            'order' => $purchaseOrder,
        ]);
    }

    // Upload visual proof of delivery (PoD) for a Purchase Order
    public function uploadProof(Request $request, PurchaseOrder$purchaseOrder)
    {
        $validated =$request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:5120',
            'notes' => 'nullable|string|max:500',
        ]);

        $path =$request->file('image')->store('delivery-proofs', 'public');

        DeliveryProof::create([
            'purchase_order_id' => $purchaseOrder->id,
            'user_id' => $request->user()->id,
            'image_path' => $path,
            'uploaded_by_role' => $request->user()->role,
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Delivery proof uploaded successfully.');
    }
}
