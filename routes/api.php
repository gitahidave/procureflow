<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('mpesa')->name('mpesa.')->group(function () {
    Route::post('/callback', [PaymentController::class, 'callback'])->name('callback');
    Route::post('/b2c/result', [PaymentController::class, 'b2cResult'])->name('b2c.result');
    Route::post('/b2c/timeout', [PaymentController::class, 'b2cTimeout'])->name('b2c.timeout');
});
