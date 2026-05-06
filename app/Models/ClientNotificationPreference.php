<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientNotificationPreference extends Model
{
    protected $fillable = [
        'billing_customer_id',
        'email_enabled',
        'onboarding_enabled',
        'monthly_kickoff_enabled',
        'milestone_enabled',
        'payment_risk_enabled',
        'closure_enabled',
        'preferred_channel',
    ];

    protected function casts(): array
    {
        return [
            'email_enabled' => 'boolean',
            'onboarding_enabled' => 'boolean',
            'monthly_kickoff_enabled' => 'boolean',
            'milestone_enabled' => 'boolean',
            'payment_risk_enabled' => 'boolean',
            'closure_enabled' => 'boolean',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(BillingCustomer::class, 'billing_customer_id');
    }
}
