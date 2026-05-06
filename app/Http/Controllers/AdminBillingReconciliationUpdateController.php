<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Services\AdminAuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminBillingReconciliationUpdateController extends Controller
{
    private const ALLOWED_RECONCILIATION_STATES = [
        'clear',
        'investigating',
        'needs_action',
        'resolved',
    ];

    public function __invoke(Request $request, BillingCustomer $billingCustomer, AdminAuditLogger $auditLogger): RedirectResponse
    {
        $payload = $request->validate([
            'dunning_status' => ['required', Rule::in(['clear', 'at_risk', 'paused'])],
            'reconciliation_status' => ['required', Rule::in(self::ALLOWED_RECONCILIATION_STATES)],
            'reconciliation_notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $beforeState = [
            'dunning_status' => $billingCustomer->dunning_status,
            'account_status' => $billingCustomer->account_status,
            'reconciliation_notes' => $billingCustomer->reconciliation_notes,
        ];

        $billingCustomer->update([
            'dunning_status' => $payload['dunning_status'],
            'account_status' => $payload['dunning_status'] === 'paused' ? 'paused' : $billingCustomer->account_status,
            'reconciliation_notes' => $this->normalizeNullableString($payload['reconciliation_notes'] ?? null),
        ]);

        $latestInvoice = $billingCustomer->invoices()->latest()->first();
        if ($latestInvoice) {
            $invoiceBeforeState = [
                'reconciliation_status' => $latestInvoice->reconciliation_status,
                'reconciliation_notes' => $latestInvoice->reconciliation_notes,
                'reconciled_at' => $latestInvoice->reconciled_at,
            ];

            $latestInvoice->update([
                'reconciliation_status' => $payload['reconciliation_status'],
                'reconciliation_notes' => $this->normalizeNullableString($payload['reconciliation_notes'] ?? null),
                'reconciled_at' => $payload['reconciliation_status'] === 'resolved' ? now() : null,
            ]);

            $auditLogger->log(
                'admin.client.billing_reconciliation.updated',
                $billingCustomer,
                $beforeState,
                [
                    'dunning_status' => $billingCustomer->dunning_status,
                    'account_status' => $billingCustomer->account_status,
                    'reconciliation_notes' => $billingCustomer->reconciliation_notes,
                    'latest_invoice' => [
                        'before' => $invoiceBeforeState,
                        'after' => [
                            'reconciliation_status' => $latestInvoice->reconciliation_status,
                            'reconciliation_notes' => $latestInvoice->reconciliation_notes,
                            'reconciled_at' => $latestInvoice->reconciled_at,
                        ],
                    ],
                ]
            );
        } else {
            $auditLogger->log(
                'admin.client.billing_reconciliation.updated',
                $billingCustomer,
                $beforeState,
                [
                    'dunning_status' => $billingCustomer->dunning_status,
                    'account_status' => $billingCustomer->account_status,
                    'reconciliation_notes' => $billingCustomer->reconciliation_notes,
                ],
                ['invoice_present' => false]
            );
        }

        return redirect()->route('admin.clients.index')->with('status', 'Billing reconciliation status updated.');
    }

    private function normalizeNullableString(?string $value): ?string
    {
        $normalized = trim((string) $value);
        return $normalized === '' ? null : $normalized;
    }
}
