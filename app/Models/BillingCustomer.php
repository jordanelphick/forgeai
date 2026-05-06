<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BillingCustomer extends Model
{
    protected $fillable = [
        'user_id',
        'email',
        'name',
        'stripe_customer_id',
        'account_status',
        'current_stage_month',
        'service_stage_label',
        'account_notes',
        'payment_override_enabled',
        'payment_override_reason',
        'dunning_status',
        'dunning_attempt_count',
        'payment_failed_at',
        'last_payment_at',
        'grace_period_ends_at',
        'reconciliation_notes',
        'payment_override_status',
        'payment_override_requested_by_user_id',
        'payment_override_requested_at',
        'payment_override_approved_by_user_id',
        'payment_override_approved_at',
    ];

    protected function casts(): array
    {
        return [
            'current_stage_month' => 'integer',
            'payment_override_enabled' => 'boolean',
            'dunning_attempt_count' => 'integer',
            'payment_failed_at' => 'datetime',
            'last_payment_at' => 'datetime',
            'grace_period_ends_at' => 'datetime',
            'payment_override_requested_at' => 'datetime',
            'payment_override_approved_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BillingSubscription::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(BillingInvoice::class);
    }

    public function workflowItems(): HasMany
    {
        return $this->hasMany(ClientWorkflowItem::class);
    }

    public function notificationPreference(): HasOne
    {
        return $this->hasOne(ClientNotificationPreference::class);
    }
}
