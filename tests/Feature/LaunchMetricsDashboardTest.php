<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\BillingInvoice;
use App\Models\ClientWorkflowItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaunchMetricsDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_launch_metrics_dashboard_with_kpis(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $activeCustomer = BillingCustomer::query()->create([
            'email' => 'active@example.com',
            'name' => 'Active Client',
            'stripe_customer_id' => 'cus_launch_active',
            'account_status' => 'active',
            'current_stage_month' => 2,
            'payment_override_requested_at' => now()->subDays(2),
        ]);

        BillingCustomer::query()->create([
            'email' => 'risk@example.com',
            'name' => 'Risk Client',
            'stripe_customer_id' => 'cus_launch_risk',
            'account_status' => 'at_risk',
            'current_stage_month' => 6,
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $activeCustomer->id,
            'stripe_invoice_id' => 'in_launch_paid',
            'status' => 'paid',
            'amount_due' => 20000,
            'amount_paid' => 20000,
            'currency' => 'AUD',
            'updated_at' => now()->subDays(1),
        ]);

        BillingInvoice::query()->create([
            'billing_customer_id' => $activeCustomer->id,
            'stripe_invoice_id' => 'in_launch_failed',
            'status' => 'past_due',
            'amount_due' => 20000,
            'amount_paid' => 0,
            'currency' => 'AUD',
            'updated_at' => now()->subDays(1),
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $activeCustomer->id,
            'title' => 'On track item',
            'stage_month' => 2,
            'status' => 'in_progress',
            'sla_status' => 'on_track',
            'is_milestone' => false,
            'updated_at' => now()->subDays(1),
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $activeCustomer->id,
            'title' => 'Overdue item',
            'stage_month' => 2,
            'status' => 'pending',
            'sla_status' => 'overdue',
            'is_milestone' => true,
            'updated_at' => now()->subDays(1),
        ]);

        $response = $this->actingAs($admin)->get('/admin/launch-metrics?window=30d');

        $response->assertOk();
        $response->assertSee('Launch Command Center');
        $response->assertSee('Active Clients');
        $response->assertSee('MRR Proxy (AUD)');
        $response->assertSee('200');
        $response->assertSee('Failed Payment Rate');
        $response->assertSee('50.00%');
        $response->assertSee('SLA Compliance');
        $response->assertSee('50.00%');
        $response->assertSee('Override Volume');
    }

    public function test_ops_can_access_launch_metrics_dashboard(): void
    {
        $ops = User::factory()->create([
            'role' => 'ops',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($ops)->get('/admin/launch-metrics')->assertOk();
    }

    public function test_client_role_cannot_access_launch_metrics_dashboard(): void
    {
        $client = User::factory()->create([
            'role' => 'client',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($client)->get('/admin/launch-metrics')->assertForbidden();
    }
}
