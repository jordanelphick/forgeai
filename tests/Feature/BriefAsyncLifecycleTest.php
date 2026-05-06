<?php

namespace Tests\Feature;

use App\Agents\BriefAgent;
use App\Models\BriefSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BriefAsyncLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_brief_status_endpoint_includes_eta_and_confidence_fields(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Acme Dental Website',
                'business_overview' => 'Acme Dental modernizes digital lead acquisition.',
                'primary_goals' => ['Increase bookings'],
                'target_audience' => 'Local residents seeking premium dental care.',
                'key_pages' => ['Home', 'Services'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'branding_notes' => 'Trustworthy, modern, and approachable.',
                'existing_website_audit' => 'Current site has weak visual hierarchy.',
                'technical_requirements' => ['Responsive design'],
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead scoring form'],
            ],
        ]);

        $webhookResponse = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'website_url' => 'https://acmedental.com',
            'industry' => 'Dental Clinic',
            'goals' => 'Increase booking conversions while improving local search visibility and trust signals.',
        ]);

        $webhookResponse->assertOk();
        $submissionId = (string) $webhookResponse->json('submission_id');

        $statusResponse = $this->getJson("/api/brief-status/{$submissionId}");

        $statusResponse->assertOk();
        $statusResponse->assertJsonPath('submission_id', $submissionId);
        $statusResponse->assertJsonPath('is_terminal', true);
        $statusResponse->assertJsonPath('status', 'completed');
        $statusResponse->assertJsonPath('eta_seconds_remaining', 0);
        $statusResponse->assertJsonPath('eta_confidence', 'high');
    }

    public function test_brief_webhook_persists_initial_eta_fields_before_terminal_completion(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Summit Legal Website',
                'business_overview' => 'Summit Legal improves online conversion performance.',
                'primary_goals' => ['Increase consultations'],
                'target_audience' => 'Families and professionals.',
                'key_pages' => ['Home', 'Services', 'Contact'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'branding_notes' => 'Clear and professional.',
                'existing_website_audit' => 'Current site has weak trust signals.',
                'technical_requirements' => ['Responsive design'],
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead capture form'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Summit Legal',
            'client_email' => 'owner@summitlegal.com',
            'website_url' => 'https://summitlegal.com',
            'goals' => 'Increase consultation request quality and reduce drop-off on high intent pages.',
            'transcript' => str_repeat('Detailed transcript context. ', 60),
        ]);

        $response->assertOk();

        $submission = BriefSubmission::query()
            ->where('submission_id', (string) $response->json('submission_id'))
            ->first();

        $this->assertNotNull($submission);
        $this->assertNotNull($submission->brief_eta_confidence);
        $this->assertSame('high', $submission->brief_eta_confidence);
        $this->assertSame(0, (int) $submission->brief_eta_seconds_remaining);
    }

    public function test_brief_status_endpoint_returns_cooldown_until_field(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JCOOLDOWN000000000000000',
            'brief_job_id' => '01JJOBCOOLDOWN000000000000',
            'business_name' => 'Cooldown Co',
            'client_email' => 'owner@cooldownco.example',
            'intake_payload' => ['business_name' => 'Cooldown Co'],
            'brief_payload' => [],
            'brief_status' => 'cooldown',
            'brief_status_detail' => 'cooldown',
            'brief_progress_percent' => 55,
            'brief_eta_seconds_remaining' => 480,
            'brief_eta_confidence' => 'medium',
        ]);

        \App\Models\BriefJob::query()->create([
            'job_id' => '01JJOBCOOLDOWN000000000000',
            'submission_id' => $submission->submission_id,
            'status' => 'cooldown',
            'status_detail' => 'cooldown',
            'progress_percent' => 55,
            'eta_seconds_remaining' => 480,
            'eta_confidence' => 'medium',
            'cooldown_until' => now()->addMinutes(8),
        ]);

        $response = $this->getJson("/api/brief-status/{$submission->submission_id}");

        $response->assertOk();
        $response->assertJsonPath('status', 'cooldown');
        $response->assertJsonPath('eta_confidence', 'medium');
        $response->assertJsonStructure([
            'cooldown_until',
        ]);
    }
}
