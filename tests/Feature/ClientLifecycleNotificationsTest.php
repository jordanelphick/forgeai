<?php

namespace Tests\Feature;

use App\Mail\ClientLifecycleNotification;
use App\Models\BillingCustomer;
use App\Models\BriefSubmission;
use App\Models\ClientWorkflowItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ClientLifecycleNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_onboarding_notification_sent_when_override_client_created(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01SPR28ONBOARD000000000000',
            'business_name' => 'Onboarding Co',
            'client_email' => 'onboarding@example.com',
            'industry' => 'Services',
            'website_url' => 'https://onboarding.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $this->actingAs($admin)->post("/admin/submissions/{$submission->submission_id}/override-client", [
            'payment_override_reason' => 'Manual onboarding for lifecycle communication coverage.',
            'override_acknowledged' => '1',
        ])->assertRedirect('/admin/clients');

        Mail::assertSent(ClientLifecycleNotification::class, function (ClientLifecycleNotification $mail): bool {
            return $mail->subjectLine === 'Welcome to Fluxora';
        });
    }

    public function test_monthly_kickoff_and_milestone_notifications_are_sent(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'lifecycle-flow@example.com',
            'name' => 'Lifecycle Flow',
            'stripe_customer_id' => 'cus_spr28_flow',
            'account_status' => 'active',
            'current_stage_month' => 1,
            'service_stage_label' => 'Launch',
        ]);

        $item = ClientWorkflowItem::query()->create([
            'billing_customer_id' => $customer->id,
            'title' => 'Milestone Gate',
            'owner_name' => 'Ops',
            'stage_month' => 1,
            'status' => 'pending',
            'sla_status' => 'on_track',
            'is_milestone' => true,
        ]);

        $this->actingAs($admin)->post("/admin/clients/{$customer->id}/workflow-items/{$item->id}", [
            'owner_name' => 'Ops',
            'status' => 'completed',
            'sla_status' => 'on_track',
            'due_date' => null,
            'notes' => 'Completed milestone',
        ])->assertRedirect('/admin/clients');

        $this->actingAs($admin)->post("/admin/clients/{$customer->id}/advance-stage")
            ->assertRedirect('/admin/clients');

        Mail::assertSent(ClientLifecycleNotification::class, function (ClientLifecycleNotification $mail): bool {
            return $mail->subjectLine === 'Milestone completed';
        });

        Mail::assertSent(ClientLifecycleNotification::class, function (ClientLifecycleNotification $mail): bool {
            return $mail->subjectLine === 'New month kickoff';
        });
    }

    public function test_closure_notification_sent_when_account_marked_completed(): void
    {
        Mail::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'email' => 'closure@example.com',
            'name' => 'Closure Client',
            'stripe_customer_id' => 'cus_spr28_closure',
            'account_status' => 'active',
            'current_stage_month' => 6,
            'service_stage_label' => 'Scale',
        ]);

        $this->actingAs($admin)->post("/admin/clients/{$customer->id}", [
            'account_status' => 'completed',
            'current_stage_month' => 6,
            'service_stage_label' => 'Legacy',
            'account_notes' => 'Lifecycle completed',
        ])->assertRedirect('/admin/clients');

        Mail::assertSent(ClientLifecycleNotification::class, function (ClientLifecycleNotification $mail): bool {
            return $mail->subjectLine === 'Account closure confirmation';
        });
    }

    public function test_client_can_update_notification_preferences(): void
    {
        $client = User::factory()->create([
            'email' => 'prefs@example.com',
            'email_verified_at' => now(),
        ]);

        $customer = BillingCustomer::query()->create([
            'user_id' => $client->id,
            'email' => 'prefs@example.com',
            'name' => 'Preference Client',
            'stripe_customer_id' => 'cus_spr28_prefs',
            'account_status' => 'active',
        ]);

        $this->actingAs($client)->post('/client/portal/notifications', [
            'preferred_channel' => 'email',
            'email_enabled' => '1',
            'onboarding_enabled' => '1',
            'monthly_kickoff_enabled' => '0',
            'milestone_enabled' => '1',
            'payment_risk_enabled' => '0',
            'closure_enabled' => '1',
        ])->assertRedirect('/client/portal');

        $this->assertDatabaseHas('client_notification_preferences', [
            'billing_customer_id' => $customer->id,
            'email_enabled' => true,
            'onboarding_enabled' => true,
            'monthly_kickoff_enabled' => false,
            'milestone_enabled' => true,
            'payment_risk_enabled' => false,
            'closure_enabled' => true,
            'preferred_channel' => 'email',
        ]);
    }
}
