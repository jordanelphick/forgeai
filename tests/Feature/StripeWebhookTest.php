<?php

namespace Tests\Feature;

use App\Jobs\ProcessStripeWebhookEvent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class StripeWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_stripe_webhook_rejects_invalid_signature(): void
    {
        config()->set('services.stripe.webhook_secret', 'whsec_test');

        $response = $this->postJson('/api/billing/stripe/webhook', [
            'id' => 'evt_invalid',
            'type' => 'invoice.paid',
            'data' => ['object' => []],
        ], [
            'Stripe-Signature' => 't=1,v1=bad-signature',
        ]);

        $response->assertStatus(401);
    }

    public function test_stripe_webhook_accepts_valid_signature_and_queues_processing(): void
    {
        Queue::fake();

        $secret = 'whsec_test';
        config()->set('services.stripe.webhook_secret', $secret);

        $payload = json_encode([
            'id' => 'evt_invoice_paid_1',
            'type' => 'invoice.paid',
            'data' => [
                'object' => [
                    'id' => 'in_123',
                    'customer' => 'cus_123',
                    'customer_email' => 'client@example.com',
                    'status' => 'paid',
                    'amount_due' => 20000,
                    'amount_paid' => 20000,
                    'currency' => 'aud',
                    'status_transitions' => [
                        'paid_at' => now()->timestamp,
                    ],
                ],
            ],
        ], JSON_THROW_ON_ERROR);

        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        $response = $this->call('POST', '/api/billing/stripe/webhook', [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            'CONTENT_TYPE' => 'application/json',
        ], $payload);

        $response->assertStatus(202);

        $this->assertDatabaseHas('billing_webhook_events', [
            'event_id' => 'evt_invoice_paid_1',
            'event_type' => 'invoice.paid',
        ]);

        Queue::assertPushed(ProcessStripeWebhookEvent::class);
    }
}
