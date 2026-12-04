<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    protected $fillable = [
        'purchase_order_id',
        'transaction_reference',
        'amount',
        'phone_number',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
        ];
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isDisbursing(): bool
    {
        return $this->status === 'disbursing';
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function hasFailed(): bool
    {
        return in_array($this->status, ['failed', 'disbursement_failed'], true);
    }
}
