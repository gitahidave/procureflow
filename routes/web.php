<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use App\Http\Controllers\RfqController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\DashboardController;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

Route::get('/dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/rfqs', [RfqController::class, 'index'])->name('rfqs.index');

    // Buyer routes
    Route::middleware(['role:buyer'])->group(function () {
        Route::post('/rfqs', [RfqController::class, 'store'])->name('rfqs.store');
    });

    // Supplier routes
    Route::middleware(['role:supplier'])->group(function () {
        Route::post('/rfqs/{rfq}/bids', [BidController::class, 'store'])->name('bids.store');
    });

    // Buyer awards bid -> generates PO
    Route::middleware(['role:buyer'])->group(function () {
        Route::post('/bids/{bid}/award', [PurchaseOrderController::class, 'store'])->name('bids.award');
    });

    // Finance Admin triggers M-Pesa payment
    Route::middleware(['role:finance_admin'])->group(function () {
        Route::post('/purchase-orders/{purchaseOrder}/pay', [PaymentController::class, 'initiate'])->name('payments.initiate');
    });

    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

});

require __DIR__.'/auth.php';
