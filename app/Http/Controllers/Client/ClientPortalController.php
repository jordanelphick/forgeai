<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\BillingCustomer;
use App\Models\ClientWorkflowItem;
use App\Models\BriefSubmission;
use App\Models\ContactSubmission;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class ClientPortalController extends Controller
{
    public function __invoke(ClientLifecycleNotifier $notifier): View
    {
        $user = Auth::user();
        $clientEmail = mb_strtolower((string) $user?->email);

        $billingCustomer = BillingCustomer::query()
            ->where('user_id', $user?->id)
            ->orWhereRaw('LOWER(email) = ?', [$clientEmail])
            ->with(['subscriptions', 'invoices', 'workflowItems'])
            ->latest()
            ->first();

        if ($billingCustomer && $billingCustomer->user_id === null && $user) {
            $billingCustomer->update(['user_id' => $user->id]);
        }

        $notificationPreference = $billingCustomer ? $notifier->ensurePreference($billingCustomer) : null;

        $submissions = BriefSubmission::query()
            ->whereRaw('LOWER(client_email) = ?', [$clientEmail])
            ->latest()
            ->limit(12)
            ->get();

        $supportRequests = ContactSubmission::query()
            ->whereRaw('LOWER(email) = ?', [$clientEmail])
            ->latest()
            ->limit(12)
            ->get();

        $latestSubscription = $billingCustomer?->subscriptions->sortByDesc('updated_at')->first();
        $latestInvoice = $billingCustomer?->invoices->sortByDesc('updated_at')->first();
        $billingTimeline = $this->buildBillingTimeline($billingCustomer?->invoices ?? collect());
        $workflowItems = $this->autoFlagOverdueWorkflowItems($billingCustomer?->workflowItems ?? collect());
        $workflowItems = $workflowItems
            ->sortBy([
                ['due_date', 'asc'],
                ['created_at', 'asc'],
            ])
            ->take(12)
            ->values();

        return view('client.portal.index', [
            'user' => $user,
            'billingCustomer' => $billingCustomer,
            'latestSubscription' => $latestSubscription,
            'latestInvoice' => $latestInvoice,
            'billingTimeline' => $billingTimeline,
            'workflowItems' => $workflowItems,
            'workflowSlaSummary' => [
                'on_track' => $workflowItems->where('sla_status', 'on_track')->count(),
                'at_risk' => $workflowItems->where('sla_status', 'at_risk')->count(),
                'overdue' => $workflowItems->where('sla_status', 'overdue')->count(),
            ],
            'submissions' => $submissions,
            'supportRequests' => $supportRequests,
            'notificationPreference' => $notificationPreference,
        ]);
    }

    private function buildBillingTimeline(Collection $invoices): Collection
    {
        return $invoices
            ->sortByDesc('updated_at')
            ->take(12)
            ->map(function ($invoice): array {
                $invoiceStatus = (string) ($invoice->status ?? 'unknown');
                $reconciliationStatus = (string) ($invoice->reconciliation_status ?? 'open');

                return [
                    'invoice_id' => (string) $invoice->stripe_invoice_id,
                    'invoice_status' => $invoiceStatus,
                    'reconciliation_status' => $reconciliationStatus,
                    'amount_due' => $invoice->amount_due,
                    'amount_paid' => $invoice->amount_paid,
                    'currency' => (string) ($invoice->currency ?? 'AUD'),
                    'recorded_at' => $invoice->paid_at ?? $invoice->updated_at,
                    'account_impact' => $this->resolveAccountImpact($invoiceStatus, $reconciliationStatus),
                ];
            })
            ->values();
    }

    private function resolveAccountImpact(string $invoiceStatus, string $reconciliationStatus): string
    {
        if ($invoiceStatus === 'paid') {
            return 'Payment confirmed. Account remains active.';
        }

        if (in_array($invoiceStatus, ['open', 'uncollectible', 'past_due'], true)) {
            if ($reconciliationStatus === 'resolved') {
                return 'Billing issue resolved manually. Account continuity restored.';
            }

            return 'Payment action required. Account may move to at-risk or paused status if unresolved.';
        }

        return 'Billing event recorded. Review reconciliation status for next action.';
    }

    private function autoFlagOverdueWorkflowItems(Collection $workflowItems): Collection
    {
        $overdueIds = $workflowItems
            ->filter(function (ClientWorkflowItem $item): bool {
                if ($item->status === 'completed' || ! $item->due_date) {
                    return false;
                }

                return $item->due_date->isBefore(now()->startOfDay()) && $item->sla_status !== 'overdue';
            })
            ->pluck('id')
            ->values();

        if ($overdueIds->isNotEmpty()) {
            ClientWorkflowItem::query()->whereIn('id', $overdueIds->all())->update([
                'sla_status' => 'overdue',
            ]);

            return ClientWorkflowItem::query()
                ->whereIn('id', $workflowItems->pluck('id')->all())
                ->get();
        }

        return $workflowItems;
    }
}
