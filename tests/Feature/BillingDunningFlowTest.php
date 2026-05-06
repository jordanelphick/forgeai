<?php

namespace Tests\Feature;

use App\Jobs\ProcessStripeWebhookEvent;
use App\Models\BillingCustomer;
use App\Models\BillingInvoice;
use App\Models\BillingWebhookEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingDunningFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_payment_failed_moves_client_to_at_risk_and_tracks_dunning(): void
    {
        $event = BillingWebhookEvent::query()->create([
            'provider' => 'stripe',
            'event_id' => 'evt_dunning_fail_1',
            'event_type' => 'invoice.payment_failed',
            'payload' => [
                'id' => 'evt_dunning_fail_1',
                'type' => 'invoice.payment_failed',
                'data' => [
                    'object' => [
                        'id' => 'in_dunning_1',
                        'customer' => 'cus_dunning_1',
                        'customer_email' => 'dunning@example.com',
                        'status' => 'open',
                        'amount_due' => 20000,
                        'amount_paid' => 0,
                        'currency' => 'aud',
                    ],
                ],
            ],
        ]);

        (new ProcessStripeWebhookEvent($event->id))->handle();

        $this->assertDatabaseHas('billing_customers', [
            'stripe_customer_id' => 'cus_dunning_1',
            'account_status' => 'at_risk',
            'dunning_status' => 'at_risk',
            'dunning_attempt_count' => 1,
        ]);

        $this->assertDatabaseHas('billing_invoices', [
            'stripe_invoice_id' => 'in_dunning_1',
            'reconciliation_status' => 'open',
        ]);
    }

    public function test_invoice_paid_recovers_client_from_dunning(): void
    {
        $customer = BillingCustomer::query()->create([
            'email' => 'recover@example.com',
            'name' => 'Recover Client',
            'stripe_customer_id' => 'cus_recover_1',
            'account_status' => 'at_risk',
            'dunning_status' => 'at_risk',
            'dunning_attempt_count' => 2,
            'payment_failed_at' => now()->subDay(),
            'grace_period_ends_at' => now()->addDays(6),
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $customer->id,
            'stripe_invoice_id' => 'in_recover_0',
            'status' => 'open',
            'amount_due' => 20000,
            'amount_paid' => 0,
            'currency' => 'AUD',
        ]);

        $event = BillingWebhookEvent::query()->create([
            'provider' => 'stripe',
            'event_id' => 'evt_dunning_paid_1',
            'event_type' => 'invoice.paid',
            'payload' => [
                'id' => 'evt_dunning_paid_1',
                'type' => 'invoice.paid',
                'data' => [
                    'object' => [
                        'id' => 'in_recover_1',
                        'customer' => 'cus_recover_1',
                        'customer_email' => 'recover@example.com',
                        'status' => 'paid',
                        'amount_due' => 20000,
                        'amount_paid' => 20000,
                        'currency' => 'aud',
                    ],
                ],
            ],
        ]);

        (new ProcessStripeWebhookEvent($event->id))->handle();

        $this->assertDatabaseHas('billing_customers', [
            'stripe_customer_id' => 'cus_recover_1',
            'account_status' => 'active',
            'dunning_status' => 'clear',
            'dunning_attempt_count' => 0,
        ]);

        $this->assertDatabaseHas('billing_invoices', [
            'stripe_invoice_id' => 'in_recover_1',
            'reconciliation_status' => 'resolved',
        ]);
    }

    public function test_admin_can_update_billing_reconciliation_controls(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'ops-billing@example.com',
            'name' => 'Ops Billing',
            'stripe_customer_id' => 'cus_ops_1',
            'account_status' => 'active',
            'dunning_status' => 'clear',
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $customer->id,
            'stripe_invoice_id' => 'in_ops_1',
            'status' => 'open',
            'amount_due' => 15000,
            'amount_paid' => 0,
            'currency' => 'AUD',
            'reconciliation_status' => 'open',
        ]);

        $response = $this->actingAs($admin)->post("/admin/clients/{$customer->id}/billing-reconciliation", [
            'dunning_status' => 'at_risk',
            'reconciliation_status' => 'investigating',
            'reconciliation_notes' => 'Bank settlement mismatch; awaiting gateway sync.',
        ]);

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('billing_customers', [
            'id' => $customer->id,
            'dunning_status' => 'at_risk',
            'reconciliation_notes' => 'Bank settlement mismatch; awaiting gateway sync.',
        ]);

        $this->assertDatabaseHas('billing_invoices', [
            'stripe_invoice_id' => 'in_ops_1',
            'reconciliation_status' => 'investigating',
            'reconciliation_notes' => 'Bank settlement mismatch; awaiting gateway sync.',
        ]);
    }
}
