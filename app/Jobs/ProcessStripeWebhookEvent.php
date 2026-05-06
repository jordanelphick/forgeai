<?php

namespace App\Jobs;

use App\Mail\BillingStatusNotification;
use App\Models\BillingCustomer;
use App\Models\BillingInvoice;
use App\Models\BillingSubscription;
use App\Models\BillingWebhookEvent;
use App\Services\ClientLifecycleNotifier;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class ProcessStripeWebhookEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    private const DUNNING_GRACE_DAYS = 7;

    public function __construct(public int $webhookEventId)
    {
    }

    public function handle(): void
    {
        $notifier = app(ClientLifecycleNotifier::class);
        $webhookEvent = BillingWebhookEvent::query()->findOrFail($this->webhookEventId);
        $event = (array) $webhookEvent->payload;

        $webhookEvent->attempt_count = $webhookEvent->attempt_count + 1;
        $webhookEvent->save();

        $type = (string) ($event['type'] ?? '');
        $object = $event['data']['object'] ?? [];

        if (! is_array($object)) {
            $webhookEvent->processed_at = now();
            $webhookEvent->save();
            return;
        }

        if ($type === 'customer.subscription.created' || $type === 'customer.subscription.updated') {
            $customerId = (string) ($object['customer'] ?? '');
            $subscriptionId = (string) ($object['id'] ?? '');
            $status = (string) ($object['status'] ?? 'unknown');
            $priceId = (string) data_get($object, 'items.data.0.price.id', '');
            $periodEnd = isset($object['current_period_end']) ? Carbon::createFromTimestampUTC((int) $object['current_period_end']) : null;

            $customer = BillingCustomer::query()->firstOrCreate(
                ['stripe_customer_id' => $customerId],
                ['email' => (string) ($object['customer_email'] ?? 'unknown@stripe.local')]
            );

            BillingSubscription::query()->updateOrCreate(
                ['stripe_subscription_id' => $subscriptionId],
                [
                    'billing_customer_id' => $customer->id,
                    'stripe_price_id' => $priceId,
                    'status' => $status,
                    'current_period_end' => $periodEnd,
                ]
            );
        }

        if ($type === 'invoice.paid' || $type === 'invoice.payment_failed') {
            $customerId = (string) ($object['customer'] ?? '');
            $invoiceId = (string) ($object['id'] ?? '');

            $customer = BillingCustomer::query()->firstOrCreate(
                ['stripe_customer_id' => $customerId],
                ['email' => (string) ($object['customer_email'] ?? 'unknown@stripe.local')]
            );

            $invoice = BillingInvoice::query()->updateOrCreate(
                ['stripe_invoice_id' => $invoiceId],
                [
                    'billing_customer_id' => $customer->id,
                    'status' => (string) ($object['status'] ?? 'unknown'),
                    'amount_due' => isset($object['amount_due']) ? (int) $object['amount_due'] : null,
                    'amount_paid' => isset($object['amount_paid']) ? (int) $object['amount_paid'] : null,
                    'currency' => isset($object['currency']) ? strtoupper((string) $object['currency']) : null,
                    'paid_at' => isset($object['status_transitions']['paid_at']) && is_numeric($object['status_transitions']['paid_at'])
                        ? Carbon::createFromTimestampUTC((int) $object['status_transitions']['paid_at'])
                        : null,
                    'reconciliation_status' => $type === 'invoice.paid' ? 'resolved' : 'open',
                    'reconciled_at' => $type === 'invoice.paid' ? now() : null,
                ]
            );

            if ($type === 'invoice.payment_failed') {
                $attemptCount = $customer->dunning_attempt_count + 1;
                $nextStatus = $attemptCount >= 3 ? 'paused' : 'at_risk';
                $customer->update([
                    'account_status' => $nextStatus,
                    'dunning_status' => $nextStatus,
                    'dunning_attempt_count' => $attemptCount,
                    'payment_failed_at' => now(),
                    'grace_period_ends_at' => now()->addDays(self::DUNNING_GRACE_DAYS),
                ]);

                $notifier->sendPaymentRisk($customer);
            }

            if ($type === 'invoice.paid') {
                $customer->update([
                    'account_status' => 'active',
                    'dunning_status' => 'clear',
                    'dunning_attempt_count' => 0,
                    'payment_failed_at' => null,
                    'grace_period_ends_at' => null,
                    'last_payment_at' => $invoice->paid_at ?? now(),
                ]);
            }

            if ($customer->email !== '') {
                $isPaid = $type === 'invoice.paid';
                Mail::to($customer->email)->send(new BillingStatusNotification(
                    $isPaid ? 'Payment received' : 'Payment action required',
                    $isPaid ? 'Your Fluxora payment was successful.' : 'We could not process your latest Fluxora payment.',
                    $isPaid
                        ? 'Your subscription remains active. Thank you for partnering with Fluxora.'
                        : 'Please update your payment method to avoid service interruption.'
                ));
            }
        }

        $webhookEvent->processed_at = now();
        $webhookEvent->failed_at = null;
        $webhookEvent->error_message = null;
        $webhookEvent->save();
    }

    public function failed(\Throwable $exception): void
    {
        $webhookEvent = BillingWebhookEvent::query()->find($this->webhookEventId);
        if (! $webhookEvent) {
            return;
        }

        $webhookEvent->failed_at = now();
        $webhookEvent->error_message = mb_substr($exception->getMessage(), 0, 2000);
        $webhookEvent->save();
    }
}
