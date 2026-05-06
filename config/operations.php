<?php

return [
    'alerts' => [
        'queue_lag_minutes' => env('OPS_ALERT_QUEUE_LAG_MINUTES', 15),
        'billing_at_risk_threshold' => env('OPS_ALERT_BILLING_AT_RISK_THRESHOLD', 3),
    ],
    'backup' => [
        'tables' => [
            'billing_customers',
            'billing_subscriptions',
            'billing_invoices',
            'billing_webhook_events',
            'client_workflow_items',
            'contact_submissions',
            'admin_audit_logs',
            'operational_alerts',
        ],
    ],
];
