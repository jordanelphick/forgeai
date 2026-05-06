<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\BillingSubscription;
use App\Models\BriefSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminClientDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_client_dashboard_lists_managed_and_historical_clients(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $managedCustomer = BillingCustomer::query()->create([
            'email' => 'managed@example.com',
            'name' => 'Managed Client',
            'stripe_customer_id' => 'cus_managed_1',
            'account_status' => 'active',
            'current_stage_month' => 3,
            'service_stage_label' => 'Growth',
            'account_notes' => 'Priority account',
        ]);

        BillingSubscription::query()->create([
            'billing_customer_id' => $managedCustomer->id,
            'stripe_subscription_id' => 'sub_1',
            'stripe_price_id' => 'price_launch',
            'status' => 'active',
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01CLIENTMANAGED000000000000',
            'business_name' => 'Managed Dental',
            'client_email' => 'managed@example.com',
            'industry' => 'Dental',
            'website_url' => 'https://managed.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01CLIENTHISTORIC00000000000',
            'business_name' => 'Historic Studio',
            'client_email' => 'historic@example.com',
            'industry' => 'Creative',
            'website_url' => 'https://historic.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $response = $this->actingAs($admin)->get('/admin/clients');

        $response->assertOk();
        $response->assertSee('Admin Client Accounts');
        $response->assertSee('Managed Client');
        $response->assertSee('Historic Studio');
        $response->assertSee('Month 3');
        $response->assertSee('Save account');
    }

    public function test_admin_can_update_client_account_controls(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'update@example.com',
            'name' => 'Update Client',
            'stripe_customer_id' => 'cus_update_1',
            'account_status' => 'active',
        ]);

        $response = $this->actingAs($admin)->post("/admin/clients/{$customer->id}", [
            'account_status' => 'paused',
            'current_stage_month' => 6,
            'service_stage_label' => 'Scale',
            'account_notes' => 'Client requested temporary pause.',
        ]);

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('billing_customers', [
            'id' => $customer->id,
            'account_status' => 'paused',
            'current_stage_month' => 6,
            'service_stage_label' => 'Scale',
            'account_notes' => 'Client requested temporary pause.',
        ]);
    }

    public function test_admin_can_promote_submission_to_managed_client_with_payment_override(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01OVERRIDECLIENT00000000000',
            'business_name' => 'Override Co',
            'client_email' => 'override@example.com',
            'industry' => 'Consulting',
            'website_url' => 'https://override.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $response = $this->actingAs($admin)->post("/admin/submissions/{$submission->submission_id}/override-client", [
            'payment_override_reason' => 'Approved by ops for migration from legacy contract.',
            'override_acknowledged' => '1',
        ]);

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('billing_customers', [
            'email' => 'override@example.com',
            'payment_override_enabled' => true,
            'payment_override_reason' => 'Approved by ops for migration from legacy contract.',
            'account_status' => 'active',
            'service_stage_label' => 'Launch',
            'current_stage_month' => 1,
        ]);
    }
}
