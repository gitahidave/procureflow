<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Rfq;
use Illuminate\Http\Request;

class BidController extends Controller
{
    // Store supplier bid for an RFQ
    public function store(Request $request, Rfq $rfq)
    {
        $validated = $request->validate([
            'bid_amount' => 'required|numeric|min:0',
            'delivery_days' => 'required|integer|min:1',
            'proposal_notes' => 'nullable|string',
        ]);

        $rfq->bids()->create([
            'supplier_id' => $request->user()->id,
            'bid_amount' => $validated['bid_amount'],
            'delivery_days' => $validated['delivery_days'],
            'proposal_notes' => $validated['proposal_notes'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Bid submitted successfully.');
    }
}
