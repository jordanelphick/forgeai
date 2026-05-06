<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Services\AdminAuditLogger;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class AdminPaymentOverrideApprovalController extends Controller
{
    public function __invoke(BillingCustomer $billingCustomer, AdminAuditLogger $auditLogger, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        $actor = Auth::user();
        $actorRole = (string) ($actor?->role ?? '');
        if ($actorRole !== 'admin') {
            abort(403, 'Only admin users can approve payment overrides.');
        }

        if ((string) $billingCustomer->payment_override_status !== 'pending_approval') {
            return redirect()->route('admin.clients.index')->withErrors([
                'payment_override' => 'This override request is not pending approval.',
            ]);
        }

        if ((int) ($billingCustomer->payment_override_requested_by_user_id ?? 0) === (int) ($actor?->id ?? 0)) {
            return redirect()->route('admin.clients.index')->withErrors([
                'payment_override' => 'A different admin must approve this override request.',
            ]);
        }

        $beforeState = [
            'payment_override_enabled' => (bool) $billingCustomer->payment_override_enabled,
            'payment_override_status' => $billingCustomer->payment_override_status,
            'payment_override_approved_by_user_id' => $billingCustomer->payment_override_approved_by_user_id,
            'payment_override_approved_at' => $billingCustomer->payment_override_approved_at,
            'account_status' => $billingCustomer->account_status,
        ];

        $billingCustomer->update([
            'payment_override_enabled' => true,
            'payment_override_status' => 'approved',
            'payment_override_approved_by_user_id' => $actor?->id,
            'payment_override_approved_at' => now(),
            'account_status' => 'active',
        ]);

        $auditLogger->log(
            'admin.client.payment_override.approved',
            $billingCustomer,
            $beforeState,
            [
                'payment_override_enabled' => (bool) $billingCustomer->payment_override_enabled,
                'payment_override_status' => $billingCustomer->payment_override_status,
                'payment_override_approved_by_user_id' => $billingCustomer->payment_override_approved_by_user_id,
                'payment_override_approved_at' => $billingCustomer->payment_override_approved_at,
                'account_status' => $billingCustomer->account_status,
            ]
        );

        $notifier->sendOnboarding($billingCustomer);

        return redirect()->route('admin.clients.index')->with('status', 'Payment override approved and client account activated.');
    }
}
