<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\BillingInvoice;
use App\Models\BriefSubmission;
use App\Models\ContactSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ClientPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_client_can_view_portal_with_only_own_records(): void
    {
        $client = User::factory()->create([
            'name' => 'Client One',
            'email' => 'client1@example.com',
            'email_verified_at' => now(),
        ]);

        User::factory()->create([
            'name' => 'Client Two',
            'email' => 'client2@example.com',
            'email_verified_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'client1@example.com',
            'name' => 'Client One',
            'stripe_customer_id' => 'cus_client_1',
            'account_status' => 'active',
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01CLIENT1SUBMISSION000000000',
            'business_name' => 'Client One Co',
            'client_email' => 'client1@example.com',
            'industry' => 'Services',
            'website_url' => 'https://client1.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01CLIENT2SUBMISSION000000000',
            'business_name' => 'Client Two Co',
            'client_email' => 'client2@example.com',
            'industry' => 'Services',
            'website_url' => 'https://client2.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        ContactSubmission::query()->create([
            'name' => 'Client One',
            'email' => 'client1@example.com',
            'company' => 'Client One Co',
            'subject' => 'Need update',
            'message' => 'Please update content.',
            'status' => 'open',
        ]);

        ContactSubmission::query()->create([
            'name' => 'Client Two',
            'email' => 'client2@example.com',
            'company' => 'Client Two Co',
            'subject' => 'Another request',
            'message' => 'Ignore for client one view.',
            'status' => 'open',
        ]);

        $response = $this->actingAs($client)->get('/client/portal');

        $response->assertOk();
        $response->assertSee('Client Portal');
        $response->assertSee('Client One Co');
        $response->assertSee('Need update');
        $response->assertDontSee('Client Two Co');
        $response->assertDontSee('Another request');
    }

    public function test_client_can_update_profile_name_from_portal(): void
    {
        $client = User::factory()->create([
            'name' => 'Before Name',
            'email' => 'profile@example.com',
            'email_verified_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'profile@example.com',
            'name' => 'Before Name',
            'stripe_customer_id' => 'cus_profile_1',
            'account_status' => 'active',
        ]);

        $response = $this->actingAs($client)->post('/client/portal/profile', [
            'name' => 'After Name',
        ]);

        $response->assertRedirect('/client/portal');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $client->id,
            'name' => 'After Name',
        ]);

        $this->assertDatabaseHas('billing_customers', [
            'email' => 'profile@example.com',
            'name' => 'After Name',
            'user_id' => $client->id,
        ]);
    }

    public function test_client_portal_shows_billing_timeline_with_account_impact_messages(): void
    {
        $client = User::factory()->create([
            'email' => 'timeline@example.com',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'timeline@example.com',
            'name' => 'Timeline Client',
            'stripe_customer_id' => 'cus_timeline_1',
            'account_status' => 'at_risk',
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $customer->id,
            'stripe_invoice_id' => 'in_timeline_paid',
            'status' => 'paid',
            'amount_due' => 20000,
            'amount_paid' => 20000,
            'currency' => 'AUD',
            'reconciliation_status' => 'resolved',
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $customer->id,
            'stripe_invoice_id' => 'in_timeline_failed',
            'status' => 'open',
            'amount_due' => 20000,
            'amount_paid' => 0,
            'currency' => 'AUD',
            'reconciliation_status' => 'needs_action',
        ]);

        $response = $this->actingAs($client)->get('/client/portal');

        $response->assertOk();
        $response->assertSee('Billing Timeline');
        $response->assertSee('in_timeline_paid');
        $response->assertSee('in_timeline_failed');
        $response->assertSee('Payment confirmed. Account remains active.');
        $response->assertSee('Payment action required. Account may move to at-risk or paused status if unresolved.');
    }

    public function test_client_billing_portal_can_resolve_customer_by_email_when_user_link_missing(): void
    {
        $client = User::factory()->create([
            'email' => 'billing-link@example.com',
            'email_verified_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'user_id' => null,
            'email' => 'billing-link@example.com',
            'name' => 'Billing Link',
            'stripe_customer_id' => 'cus_email_match_1',
            'account_status' => 'active',
        ]);

        config()->set('services.stripe.secret', 'sk_test_123');

        Http::fake([
            'https://api.stripe.com/v1/billing_portal/sessions' => Http::response([
                'url' => 'https://billing.stripe.com/p/session_email_match',
            ], 200),
        ]);

        $response = $this->actingAs($client)->postJson('/billing/portal-session', [
            'return_url' => 'https://fluxora.test/client/portal',
        ]);

        $response->assertOk()->assertJson([
            'portal_url' => 'https://billing.stripe.com/p/session_email_match',
        ]);

        $this->assertDatabaseHas('billing_customers', [
            'email' => 'billing-link@example.com',
            'user_id' => $client->id,
        ]);
    }

    public function test_client_billing_portal_returns_test_safe_url_when_override_is_enabled(): void
    {
        $client = User::factory()->create([
            'email' => 'override-portal@example.com',
            'email_verified_at' => now(),
        ]);

        BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'override-portal@example.com',
            'name' => 'Override Portal Client',
            'stripe_customer_id' => 'manual_override_for_testing',
            'account_status' => 'active',
            'payment_override_enabled' => true,
            'payment_override_status' => 'approved',
        ]);

        $response = $this->actingAs($client)->postJson('/billing/portal-session', [
            'return_url' => 'https://fluxora.test/client/portal',
        ]);

        $response->assertOk()
            ->assertJson([
                'mode' => 'override',
            ]);

        $this->assertStringContainsString('/client/portal', (string) $response->json('portal_url'));
    }
}
