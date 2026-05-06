<?php

namespace Tests\Feature;

use App\Agents\BriefAgent;
use App\Jobs\ProcessBriefSubmission;
use App\Mail\BriefCompletionNotification;
use App\Models\BriefSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class BriefCompletionEmailTest extends TestCase
{
    use RefreshDatabase;

    public function test_brief_completion_email_is_sent_with_published_link(): void
    {
        Mail::fake();

        BriefAgent::fake([
            [
                'project_name' => 'Acme Dental Website',
                'business_overview' => 'Acme Dental modernizes digital lead acquisition.',
                'primary_goals' => ['Increase bookings', 'Improve local SEO'],
                'target_audience' => 'Local residents seeking premium dental care.',
                'key_pages' => ['Home', 'Services', 'Book Appointment'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'branding_notes' => 'Trustworthy, modern, and approachable.',
                'existing_website_audit' => 'Current site has weak visual hierarchy.',
                'technical_requirements' => ['Responsive design', 'Lead tracking'],
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead scoring form', 'Automated follow-up'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'website_url' => 'https://acmedental.com',
            'industry' => 'Dental Clinic',
            'goals' => 'Increase booking conversions while improving local search visibility and trust signals.',
        ]);

        $response->assertOk();
        $submissionId = (string) $response->json('submission_id');
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->first();

        $this->assertNotNull($submission);

        $publishedUrl = route('briefs.published', [
            'submissionId' => $submissionId,
            't' => $submission->published_token,
        ]);

        Mail::assertSent(BriefCompletionNotification::class, function (BriefCompletionNotification $mail) use ($publishedUrl): bool {
            return $mail->publishedUrl === $publishedUrl
                && str_contains($mail->subjectLine, 'brief is ready');
        });

        $this->assertNotNull($submission->completion_email_sent_at);
    }

    public function test_brief_completion_email_is_idempotent_on_repeat_processing(): void
    {
        Mail::fake();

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
        ]);

        $response->assertOk();
        $submissionId = (string) $response->json('submission_id');
        $jobId = (string) $response->json('job_id');

        ProcessBriefSubmission::dispatchSync($submissionId, $jobId);

        Mail::assertSent(BriefCompletionNotification::class, 1);
    }
}
