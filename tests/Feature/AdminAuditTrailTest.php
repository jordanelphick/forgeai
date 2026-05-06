<?php

namespace Tests\Feature;

use App\Models\BillingCustomer;
use App\Models\BriefSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuditTrailTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_account_update_writes_audit_log(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'audit-account@example.com',
            'name' => 'Audit Account',
            'stripe_customer_id' => 'cus_audit_account_1',
            'account_status' => 'active',
        ]);

        $this->actingAs($admin)->post("/admin/clients/{$customer->id}", [
            'account_status' => 'paused',
            'current_stage_month' => 2,
            'service_stage_label' => 'Launch',
            'account_notes' => 'Audit mutation test',
        ])->assertRedirect('/admin/clients');

        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'admin.client.account.updated',
            'actor_email' => $admin->email,
            'target_type' => 'App\\Models\\BillingCustomer',
            'target_id' => (string) $customer->id,
        ]);
    }

    public function test_ops_cannot_apply_payment_override(): void
    {
        $ops = User::factory()->create([
            'role' => 'ops',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01AUDITOVERRIDEOPS000000000',
            'business_name' => 'Ops Block Co',
            'client_email' => 'ops-block@example.com',
            'industry' => 'Services',
            'website_url' => 'https://ops-block.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $this->actingAs($ops)->post("/admin/submissions/{$submission->submission_id}/override-client", [
            'payment_override_reason' => 'Attempted override from ops role should be blocked.',
            'override_acknowledged' => '1',
        ])->assertStatus(403);
    }

    public function test_payment_override_requires_explicit_acknowledgement(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01AUDITACKREQ0000000000000',
            'business_name' => 'Ack Required Co',
            'client_email' => 'ack-required@example.com',
            'industry' => 'Services',
            'website_url' => 'https://ack-required.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $this->actingAs($admin)->post("/admin/submissions/{$submission->submission_id}/override-client", [
            'payment_override_reason' => 'This override lacks acknowledgement and must fail validation.',
        ])->assertSessionHasErrors('override_acknowledged');
    }

    public function test_two_step_payment_override_requires_second_admin_approval_when_enabled(): void
    {
        config()->set('admin.payment_override_requires_second_approval', true);

        $adminRequester = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $adminApprover = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01AUDIT2STEP00000000000000',
            'business_name' => 'Two Step Co',
            'client_email' => 'two-step@example.com',
            'industry' => 'Services',
            'website_url' => 'https://two-step.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $this->actingAs($adminRequester)->post("/admin/submissions/{$submission->submission_id}/override-client", [
            'payment_override_reason' => 'Two-step approval requested for controlled override process.',
            'override_acknowledged' => '1',
        ])->assertRedirect('/admin/clients');

        $this->assertDatabaseHas('billing_customers', [
            'email' => 'two-step@example.com',
            'payment_override_status' => 'pending_approval',
            'payment_override_enabled' => false,
        ]);

        $customer = BillingCustomer::query()->where('email', 'two-step@example.com')->firstOrFail();

        $this->actingAs($adminApprover)->post("/admin/clients/{$customer->id}/approve-payment-override")
            ->assertRedirect('/admin/clients');

        $this->assertDatabaseHas('billing_customers', [
            'id' => $customer->id,
            'payment_override_status' => 'approved',
            'payment_override_enabled' => true,
            'payment_override_approved_by_user_id' => $adminApprover->id,
        ]);

        $this->assertDatabaseHas('admin_audit_logs', [
            'action' => 'admin.client.payment_override.approved',
            'actor_email' => $adminApprover->email,
            'target_type' => 'App\\Models\\BillingCustomer',
            'target_id' => (string) $customer->id,
        ]);
    }
}
