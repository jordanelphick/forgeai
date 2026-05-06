<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientWorkflowItem extends Model
{
    protected $fillable = [
        'billing_customer_id',
        'title',
        'owner_name',
        'stage_month',
        'status',
        'sla_status',
        'due_date',
        'is_milestone',
        'completed_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'stage_month' => 'integer',
            'due_date' => 'date',
            'is_milestone' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(BillingCustomer::class, 'billing_customer_id');
    }
}
