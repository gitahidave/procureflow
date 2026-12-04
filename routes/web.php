<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\Auth\CompanyLookupController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\ReportExportController;
use App\Http\Controllers\RfqController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Public Landing Page
Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin'       => Route::has('login'),
        'canRegister'    => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion'     => PHP_VERSION,
    ]);
});

// Public Guest Route for KRA PIN Tenant Lookup & Auto-Fill
Route::post('/register/check-pin', [CompanyLookupController::class, 'checkPin'])
    ->middleware('guest')
    ->name('register.check-pin');

// Public Safaricom M-Pesa Callbacks
Route::prefix('mpesa')->name('mpesa.')->group(function () {
    Route::post('/callback', [PaymentController::class, 'callback'])->name('callback');
    Route::post('/b2c/result', [PaymentController::class, 'b2cResult'])->name('b2c.result');
    Route::post('/b2c/timeout', [PaymentController::class, 'b2cTimeout'])->name('b2c.timeout');
});

// Profile Management (Authenticated Users)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Core Procurement Platform (Authenticated & Verified Users)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/rfqs', [RfqController::class, 'index'])->name('rfqs.index');
    Route::get('/purchase-orders', [PurchaseOrderController::class, 'index'])->name('purchase-orders.index');

    // eTIMS Tax Invoice View & Fiscal Sync
    Route::get('/purchase-orders/{purchaseOrder}/invoice', [PurchaseOrderController::class, 'showInvoice'])
        ->name('purchase-orders.invoice');
    Route::post('/purchase-orders/{purchaseOrder}/etims-invoice', [PurchaseOrderController::class, 'generateEtimsInvoice'])
        ->name('purchase-orders.etims-invoice');

    // Help & Guide
    Route::get('/help', function () {
        return Inertia::render('Help');
    })->name('help');

    // CSV Report Exports
    Route::get('/exports/rfqs', [ReportExportController::class, 'exportRfqs'])
        ->name('exports.rfqs');
    Route::get('/exports/purchase-orders', [ReportExportController::class, 'exportPurchaseOrders'])
        ->name('exports.purchase-orders');
    Route::get('/exports/payments', [ReportExportController::class, 'exportPayments'])
        ->middleware('role:admin,finance_admin')
        ->name('exports.payments');

    // Buyer (Procurement Officer) Routes
    Route::middleware('role:buyer')->group(function () {
        Route::post('/rfqs', [RfqController::class, 'store'])->name('rfqs.store');
        Route::put('/rfqs/{rfq}', [RfqController::class, 'update'])->name('rfqs.update');
        Route::delete('/rfqs/{rfq}', [RfqController::class, 'destroy'])->name('rfqs.destroy');
        Route::post('/bids/{bid}/award', [PurchaseOrderController::class, 'store'])->name('bids.award');
    });

    // Supplier (Vendor) Routes
    Route::middleware('role:supplier')->group(function () {
        Route::post('/rfqs/{rfq}/bids', [BidController::class, 'store'])->name('bids.store');
    });

    // Finance Admin Routes
    Route::middleware('role:finance_admin')->group(function () {
        Route::post('/purchase-orders/{purchaseOrder}/pay', [PaymentController::class, 'initiate'])->name('payments.initiate');
    });

    // IT / System Admin Routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::post('/users', [AdminController::class, 'storeUser'])->name('users.store');
        Route::patch('/users/{user}/role', [AdminController::class, 'updateUserRole'])->name('users.role');
        Route::patch('/users/{user}/password', [AdminController::class, 'resetUserPassword'])->name('users.password');
        Route::delete('/users/{user}', [AdminController::class, 'destroyUser'])->name('users.destroy');
        Route::patch('/rfqs/{rfq}/close', [AdminController::class, 'closeRfq'])->name('rfqs.close');
    });

    // Delivery Proof
    Route::post('/purchase-orders/{purchaseOrder}/proofs', [PurchaseOrderController::class, 'uploadProof'])->name('purchase-orders.proofs');
});

require __DIR__.'/auth.php';
