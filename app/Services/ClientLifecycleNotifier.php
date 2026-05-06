<?php

namespace App\Services;

use App\Mail\ClientLifecycleNotification;
use App\Models\BillingCustomer;
use App\Models\ClientNotificationPreference;
use Illuminate\Support\Facades\Mail;

class ClientLifecycleNotifier
{
    public function sendOnboarding(BillingCustomer $customer): void
    {
        if (! $this->canSend($customer, 'onboarding_enabled')) {
            return;
        }

        Mail::to($customer->email)->send(new ClientLifecycleNotification(
            'Welcome to Fluxora',
            'Your unified monthly plan is now active.',
            'We have onboarded your account. Your delivery lead will share current month priorities and timeline checkpoints.'
        ));
    }

    public function sendMonthlyKickoff(BillingCustomer $customer, int $month): void
    {
        if (! $this->canSend($customer, 'monthly_kickoff_enabled')) {
            return;
        }

        Mail::to($customer->email)->send(new ClientLifecycleNotification(
            'New month kickoff',
            "Month {$month} has started.",
            'Your next monthly stage has started. Please review workflow checkpoints and upcoming due dates in your client portal.'
        ));
    }

    public function sendMilestoneCompleted(BillingCustomer $customer, string $milestoneTitle): void
    {
        if (! $this->canSend($customer, 'milestone_enabled')) {
            return;
        }

        Mail::to($customer->email)->send(new ClientLifecycleNotification(
            'Milestone completed',
            'A delivery milestone has been marked complete.',
            "Completed milestone: {$milestoneTitle}. Review updated progress in your portal."
        ));
    }

    public function sendPaymentRisk(BillingCustomer $customer): void
    {
        if (! $this->canSend($customer, 'payment_risk_enabled')) {
            return;
        }

        Mail::to($customer->email)->send(new ClientLifecycleNotification(
            'Payment action required',
            'Your account has entered payment-risk status.',
            'Please update payment details to avoid interruption. Your portal now shows the latest billing timeline and account impact.'
        ));
    }

    public function sendClosure(BillingCustomer $customer): void
    {
        if (! $this->canSend($customer, 'closure_enabled')) {
            return;
        }

        Mail::to($customer->email)->send(new ClientLifecycleNotification(
            'Account closure confirmation',
            'Your Fluxora delivery lifecycle is now complete.',
            'Thank you for partnering with Fluxora. Your completed delivery history remains available in your client portal.'
        ));
    }

    public function ensurePreference(BillingCustomer $customer): ClientNotificationPreference
    {
        return ClientNotificationPreference::query()->firstOrCreate(
            ['billing_customer_id' => $customer->id],
            [
                'email_enabled' => true,
                'onboarding_enabled' => true,
                'monthly_kickoff_enabled' => true,
                'milestone_enabled' => true,
                'payment_risk_enabled' => true,
                'closure_enabled' => true,
                'preferred_channel' => 'email',
            ]
        );
    }

    private function canSend(BillingCustomer $customer, string $eventFlag): bool
    {
        $preference = $this->ensurePreference($customer);
        if (! $preference->email_enabled) {
            return false;
        }

        return (bool) $preference->getAttribute($eventFlag);
    }
}
