<?php

namespace App\Http\Controllers;

use App\Models\Rfq;
use Illuminate\Http\Request;
use Inertia\Inertia;

class RfqController extends Controller
{
    // Display list of open RFQs
    public function index()
    {
        $rfqs = Rfq::with(['buyer', 'items', 'bids'])->latest()->get();
        return Inertia::render('Rfqs/Index', ['rfqs' => $rfqs]);
    }

    // Store a new RFQ with items (Buyer only)
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'required|string|max:255',
            'budget' => 'required|numeric|min:0',
            'deadline' => 'required|date|after:today',
            'items' => 'required|array|min:1',
            'items.*.item_name' => 'required|string|max:255',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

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

        return redirect()->route('rfqs.index')->with('success', 'RFQ published successfully.');
    }
}
