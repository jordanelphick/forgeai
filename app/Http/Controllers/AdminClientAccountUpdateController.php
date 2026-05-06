<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Services\AdminAuditLogger;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminClientAccountUpdateController extends Controller
{
    private const ALLOWED_STATUSES = [
        'active',
        'paused',
        'at_risk',
        'cancelled',
        'completed',
    ];

    public function __invoke(Request $request, BillingCustomer $billingCustomer, AdminAuditLogger $auditLogger, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        $payload = $request->validate([
            'account_status' => ['required', Rule::in(self::ALLOWED_STATUSES)],
            'current_stage_month' => ['nullable', 'integer', 'min:1', 'max:120'],
            'service_stage_label' => ['nullable', 'string', 'max:120'],
            'account_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $beforeState = [
            'account_status' => $billingCustomer->account_status,
            'current_stage_month' => $billingCustomer->current_stage_month,
            'service_stage_label' => $billingCustomer->service_stage_label,
            'account_notes' => $billingCustomer->account_notes,
        ];

        $nextStatus = $payload['account_status'];

        $billingCustomer->update([
            'account_status' => $nextStatus,
            'current_stage_month' => $payload['current_stage_month'] ?? null,
            'service_stage_label' => $this->normalizeNullableString($payload['service_stage_label'] ?? null),
            'account_notes' => $this->normalizeNullableString($payload['account_notes'] ?? null),
        ]);

        if ($beforeState['account_status'] !== 'completed' && $nextStatus === 'completed') {
            $notifier->sendClosure($billingCustomer);
        }

        $auditLogger->log(
            'admin.client.account.updated',
            $billingCustomer,
            $beforeState,
            [
                'account_status' => $billingCustomer->account_status,
                'current_stage_month' => $billingCustomer->current_stage_month,
                'service_stage_label' => $billingCustomer->service_stage_label,
                'account_notes' => $billingCustomer->account_notes,
            ]
        );

        return redirect()
            ->route('admin.clients.index')
            ->with('status', 'Client account updated successfully.');
    }

    private function normalizeNullableString(?string $value): ?string
    {
        $normalized = trim((string) $value);
        return $normalized === '' ? null : $normalized;
    }
}
