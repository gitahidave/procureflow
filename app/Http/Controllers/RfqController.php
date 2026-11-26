<?php

namespace App\Http\Controllers;

use App\Models\Rfq;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class RfqController extends Controller
{
    // Display list of RFQs with search and filter support
    public function index(Request $request)
    {
        $filters = $request->only(['search', 'category', 'status']);

        $rfqs = Rfq::with(['buyer', 'items', 'bids'])
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%")
                        ->orWhereHas('buyer', function ($buyerQuery) use ($search) {
                            $buyerQuery->where('company_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        })
                        ->orWhereHas('items', function ($itemQuery) use ($search) {
                            $itemQuery->where('item_name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['category'] ?? null, function ($query, $category) {
                $query->where('category', $category);
            })
            ->when($filters['status'] ?? null, function ($query, $status) {
                $query->where('status', $status);
            })
            ->latest()
            ->get();

        $categories = Rfq::query()
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return Inertia::render('Rfqs/Index', [
            'rfqs' => $rfqs,
            'categories' => $categories,
            'filters' => [
                'search' => $filters['search'] ?? '',
                'category' => $filters['category'] ?? '',
                'status' => $filters['status'] ?? '',
            ],
        ]);
    }

    // Store a new RFQ with items (Buyer only)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'budget' => 'required|numeric|min:0',
            'deadline' => 'required|date|after_or_equal:today',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($request, $validated) {
            $rfq = Rfq::create([
                'user_id' => $request->user()->id,
                'title' => $validated['title'],
                'category' => $validated['category'],
                'budget' => $validated['budget'],
                'deadline' => $validated['deadline'],
                'status' => 'open',
            ]);

            foreach ($validated['items'] as $item) {
                $rfq->items()->create($item);
            }
        });

        return redirect()->route('rfqs.index')->with('success', 'RFQ published successfully.');
    }

    // Update an existing open RFQ without bids (Owning Buyer only)
    public function update(Request $request, Rfq $rfq)
    {
        abort_unless((int) $request->user()->id === (int) $rfq->user_id, 403, 'You are not authorized to update this RFQ.');

        if ($rfq->status !== 'open' || $rfq->bids()->exists()) {
            return back()->with('error', 'Only open RFQs without submitted bids can be updated.');
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'budget' => 'required|numeric|min:0',
            'deadline' => 'required|date|after_or_equal:today',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($rfq, $validated) {
            $rfq->update([
                'title' => $validated['title'],
                'category' => $validated['category'],
                'budget' => $validated['budget'],
                'deadline' => $validated['deadline'],
            ]);

            $rfq->items()->delete();

            foreach ($validated['items'] as $item) {
                $rfq->items()->create($item);
            }
        });

        return redirect()->route('rfqs.index')->with('success', 'RFQ updated successfully.');
    }

    // Delete an open RFQ without bids (Owning Buyer only)
    public function destroy(Request $request, Rfq $rfq)
    {
        abort_unless((int) $request->user()->id === (int) $rfq->user_id, 403, 'You are not authorized to delete this RFQ.');

        if ($rfq->status !== 'open' || $rfq->bids()->exists()) {
            return back()->with('error', 'Only open RFQs without submitted bids can be deleted.');
        }

        DB::transaction(function () use ($rfq) {
            $rfq->items()->delete();
            $rfq->delete();
        });

        return redirect()->route('rfqs.index')->with('success', 'RFQ deleted successfully.');
    }
}
