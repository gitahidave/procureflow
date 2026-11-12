<?php

namespace App\Http\Controllers;

use App\Models\Bid;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\Rfq;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index()
    {
        // Key KPI Metrics
        $stats = [
            'open_rfqs' => Rfq::where('status', 'open')->count(),
            'active_bids' => Bid::where('status', 'pending')->count(),
            'issued_pos' => PurchaseOrder::where('status', 'issued')->count(),
            'fulfilled_pos' => PurchaseOrder::where('status', 'fulfilled')->count(),
            'total_spend' => Payment::where('status', 'completed')->sum('amount'),
        ];

        // Monthly Expenditure Breakdown (Last 6 Months)
        $monthlySpend = Payment::where('status', 'completed')
            ->select(
                DB::raw("DATE_FORMAT(created_at, '%Y-%m') as month"),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('month')
            ->orderBy('month', 'asc')
            ->limit(6)
            ->get();

        // Top Vendors by Fulfilled Purchase Orders
        $topVendors = PurchaseOrder::where('status', 'fulfilled')
            ->with('supplier:id,company_name')
            ->select('supplier_id', DB::raw('COUNT(*) as completed_orders'), DB::raw('SUM(total_amount) as total_paid'))
            ->groupBy('supplier_id')
            ->orderByDesc('total_paid')
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'stats' => $stats,
            'monthlySpend' => $monthlySpend,
            'topVendors' => $topVendors,
        ]);
    }
}
