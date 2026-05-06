<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\ClientWorkflowItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClientWorkflowLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_client_workflow_item(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'workflow-admin@example.com',
            'name' => 'Workflow Admin Client',
            'stripe_customer_id' => 'cus_workflow_admin_1',
            'account_status' => 'active',
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
        ]);

        $item = ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Initial milestone',
            'stage_month' => 2,
            'status' => 'pending',
            'sla_status' => 'on_track',
        ]);

        $response = $this->actingAs($admin)->post("/admin/clients/{$customer->id}/workflow-items/{$item->id}", [
            'owner_name' => 'Ops Lead',
            'status' => 'in_progress',
            'sla_status' => 'at_risk',
            'due_date' => now()->addDays(5)->toDateString(),
            'notes' => 'Waiting on client assets.',
        ]);

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('client_workflow_items', [
            'id' => $item->id,
            'owner_name' => 'Ops Lead',
            'status' => 'in_progress',
            'sla_status' => 'at_risk',
            'notes' => 'Waiting on client assets.',
        ]);
    }

    public function test_client_portal_shows_only_owned_workflow_items(): void
    {
        $client = User::factory()->create([
            'email' => 'workflow-client@example.com',
            'email_verified_at' => now(),
        ]);

        $otherUser = User::factory()->create([
            'email' => 'workflow-other@example.com',
            'email_verified_at' => now(),
        ]);

        $clientCustomer = BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'workflow-client@example.com',
            'name' => 'Workflow Client',
            'stripe_customer_id' => 'cus_workflow_client_1',
            'account_status' => 'active',
        ]);

        $otherCustomer = BillingCustomer::query()->create([
            'user_id' => $otherUser->id,
            'email' => 'workflow-other@example.com',
            'name' => 'Other Workflow Client',
            'stripe_customer_id' => 'cus_workflow_other_1',
            'account_status' => 'active',
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $clientCustomer->id,
            'title' => 'Client owned item',
            'stage_month' => 1,
            'status' => 'in_progress',
            'sla_status' => 'on_track',
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $otherCustomer->id,
            'title' => 'Other client item',
            'stage_month' => 1,
            'status' => 'pending',
            'sla_status' => 'on_track',
        ]);

        $response = $this->actingAs($client)->get('/client/portal');

        $response->assertOk();
        $response->assertSee('Current Workflow Checklist');
        $response->assertSee('Client owned item');
        $response->assertDontSee('Other client item');
    }

    public function test_admin_can_advance_stage_when_milestones_are_complete_and_no_overdue_items(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'advance-ok@example.com',
            'name' => 'Advance OK Client',
            'stripe_customer_id' => 'cus_advance_ok_1',
            'account_status' => 'active',
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Milestone one',
            'stage_month' => 2,
            'status' => 'completed',
            'sla_status' => 'on_track',
            'is_milestone' => true,
            'due_date' => now()->addDay()->toDateString(),
            'completed_at' => now(),
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Milestone two',
            'stage_month' => 2,
            'status' => 'completed',
            'sla_status' => 'on_track',
            'is_milestone' => true,
            'due_date' => now()->addDays(2)->toDateString(),
            'completed_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/clients/{$customer->id}/advance-stage");

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('billing_customers', [
            'id' => $customer->id,
            'current_stage_month' => 3,
            'service_stage_label' => 'Growth',
        ]);
    }

    public function test_admin_cannot_advance_stage_when_overdue_or_incomplete_milestones_exist(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'advance-block@example.com',
            'name' => 'Advance Block Client',
            'stripe_customer_id' => 'cus_advance_block_1',
            'account_status' => 'active',
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Incomplete milestone',
            'stage_month' => 2,
            'status' => 'in_progress',
            'sla_status' => 'on_track',
            'is_milestone' => true,
            'due_date' => now()->addDay()->toDateString(),
        ]);

        ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Overdue task',
            'stage_month' => 2,
            'status' => 'in_progress',
            'sla_status' => 'overdue',
            'is_milestone' => false,
            'due_date' => now()->subDay()->toDateString(),
        ]);

        $response = $this->actingAs($admin)->post("/admin/clients/{$customer->id}/advance-stage");

        $response->assertRedirect('/admin/clients');
        $response->assertSessionHasErrors('stage_advance');

        $this->assertDatabaseHas('billing_customers', [
            'id' => $customer->id,
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
        ]);
    }

    public function test_overdue_workflow_items_are_auto_flagged_in_client_portal(): void
    {
        $client = User::factory()->create([
            'email' => 'workflow-overdue@example.com',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'workflow-overdue@example.com',
            'name' => 'Workflow Overdue Client',
            'stripe_customer_id' => 'cus_workflow_overdue_1',
            'account_status' => 'active',
        ]);

        $item = ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Past due asset delivery',
            'stage_month' => 1,
            'status' => 'in_progress',
            'sla_status' => 'on_track',
            'due_date' => now()->subDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($client)->get('/client/portal');

        $response->assertOk();
        $response->assertSee('Overdue: 1');

        $this->assertDatabaseHas('client_workflow_items', [
            'id' => $item->id,
            'sla_status' => 'overdue',
        ]);
    }
}
