<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BillingInvoice extends Model
{
    protected $fillable = [
        'billing_customer_id',
        'stripe_invoice_id',
        'status',
        'amount_due',
        'amount_paid',
        'currency',
        'paid_at',
        'reconciliation_status',
        'reconciliation_notes',
        'reconciled_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'reconciled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(BillingCustomer::class, 'billing_customer_id');
    }
}
