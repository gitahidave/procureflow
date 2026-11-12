<?php

namespace App\Jobs;

use App\Mail\PurchaseOrderIssuedMail;
use App\Models\PurchaseOrder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class SendPurchaseOrderNotification implements ShouldQueue
{
    use Queueable;

    public function __construct(public PurchaseOrder $purchaseOrder) {}

    public function handle(): void
    {
        Mail::to($this->purchaseOrder->supplier->email)
            ->send(new PurchaseOrderIssuedMail($this->purchaseOrder));
    }
}
