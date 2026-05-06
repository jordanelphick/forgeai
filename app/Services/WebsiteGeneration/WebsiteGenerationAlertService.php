<?php

namespace App\Services\WebsiteGeneration;

use App\Models\OperationalAlert;

class WebsiteGenerationAlertService
{
    public function raiseCapacityAlert(string $reason, array $context = []): void
    {
        $title = $reason === 'daily_budget_reached'
            ? 'Website generation daily budget reached'
            : 'Website generation concurrency limit reached';
        $message = $reason === 'daily_budget_reached'
            ? 'Daily website generation budget was reached. New runs are temporarily blocked.'
            : 'Maximum concurrent website generation runs are active. New runs are temporarily blocked.';
        $fingerprint = 'website_generation:' . $reason . ':' . now()->toDateString();

        OperationalAlert::query()->updateOrCreate(
            ['fingerprint' => $fingerprint],
            [
                'alert_type' => 'website_generation_capacity',
                'severity' => 'warning',
                'title' => $title,
                'message' => $message,
                'context' => $context,
                'triggered_at' => now(),
                'resolved_at' => null,
            ]
        );
    }
}
