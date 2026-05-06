<?php

return [
    'dashboard_key' => env('ADMIN_DASHBOARD_KEY', ''),
    'payment_override_requires_second_approval' => (bool) env('ADMIN_PAYMENT_OVERRIDE_REQUIRES_SECOND_APPROVAL', false),
];
