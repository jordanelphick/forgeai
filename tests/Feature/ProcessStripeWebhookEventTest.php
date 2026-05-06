<?php

namespace Tests\Feature;

use App\Jobs\ProcessStripeWebhookEvent;
use App\Models\BillingWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProcessStripeWebhookEventTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_processes_invoice_paid_event_and_persists_billing_records(): void
    {
        Mail::fake();

        $event = BillingWebhookEvent::query()->create([
            'provider' => 'stripe',
            'event_id' => 'evt_job_1',
            'event_type' => 'invoice.paid',
            'payload' => [
                'id' => 'evt_job_1',
                'type' => 'invoice.paid',
                'data' => [
                    'object' => [
                        'id' => 'in_job_1',
                        'customer' => 'cus_job_1',
                        'customer_email' => 'billing@example.com',
                        'status' => 'paid',
                        'amount_due' => 12000,
                        'amount_paid' => 12000,
                        'currency' => 'aud',
                    ],
                ],
            ],
        ]);

        (new ProcessStripeWebhookEvent($event->id))->handle();

        $this->assertDatabaseHas('billing_customers', [
            'stripe_customer_id' => 'cus_job_1',
            'email' => 'billing@example.com',
        ]);

        $this->assertDatabaseHas('billing_invoices', [
            'stripe_invoice_id' => 'in_job_1',
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('billing_webhook_events', [
            'event_id' => 'evt_job_1',
            'attempt_count' => 1,
        ]);
    }
}
