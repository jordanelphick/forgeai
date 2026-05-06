<?php

namespace Tests\Feature;

use App\Models\BriefJob;
use App\Models\BriefSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AdminSubmissionDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_admin_credentials_form(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Admin Login');
        $response->assertSee('Email');
        $response->assertSee('Password');
        $response->assertSee('Sign In');
    }

    public function test_admin_submission_dashboard_requires_authentication(): void
    {
        $response = $this->get('/admin/submissions');

        $response->assertRedirect('/login');
    }

    public function test_admin_submission_dashboard_shows_intake_and_brief_information(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01HZZZZZZZZZZZZZZZZZZZZZZZ',
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'industry' => 'Dental Clinic',
            'website_url' => 'https://acmedental.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [
                'selected_plan' => 'Unified Smooth Decreasing Plan',
                'goals' => 'Increase qualified leads and improve booking conversion.',
                'transcript' => 'Client wants clearer service packaging and stronger social proof.',
            ],
            'brief_payload' => [
                'project_name' => 'Acme Dental Conversion Plan',
                'target_audience' => 'Families and working professionals in Sydney.',
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
            ],
        ]);

        $response = $this->actingAs($admin)->get('/admin/submissions');

        $response->assertOk();
        $response->assertSee('Admin Intake Submissions');
        $response->assertSee('Acme Dental');
        $response->assertSee('owner@acmedental.com');
        $response->assertSee('Increase qualified leads and improve booking conversion.');
        $response->assertSee('Acme Dental Conversion Plan');
        $response->assertSee('Families and working professionals in Sydney.');
        $response->assertSee('Open details');
        $response->assertSee('Website Generation Metrics (Last 30 days)');
        $response->assertSee('Total Runs');
        $response->assertSee('Proposal Ready');
        $response->assertSee('Manual Pipeline Controls');
        $response->assertSee('Promote to Launch Ready');
    }

    public function test_admin_submission_detail_page_renders_full_payload_data(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01HYYYYYYYYYYYYYYYYYYYYYYY',
            'business_name' => 'North Star Studio',
            'client_email' => 'hello@northstarstudio.com',
            'industry' => 'Creative Agency',
            'website_url' => 'https://northstarstudio.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [
                'selected_plan' => 'Unified Smooth Decreasing Plan',
                'goals' => 'Improve lead quality and proposal conversion rate.',
                'transcript' => 'Need stronger differentiation and clearer service flows.',
            ],
            'brief_payload' => [
                'project_name' => 'North Star Conversion Refresh',
                'target_audience' => 'Founders and marketing leads in growth-stage companies.',
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '14-21 days',
            ],
            'preview_payload' => [
                'hero' => [
                    'headline' => 'Creative websites engineered for conversion',
                ],
            ],
            'iteration_payload' => [
                'iteration_name' => 'Iteration 1',
            ],
            'brief_status' => 'completed',
            'published_token' => 'admin-preview-token',
            'website_generation_status' => 'completed',
            'website_generation_version' => 1,
            'website_preview_url' => 'https://example.com/generated',
        ]);

        $response = $this->actingAs($admin)->get("/admin/submissions/{$submission->submission_id}");

        $response->assertOk();
        $response->assertSee('Submission Detail');
        $response->assertSee('North Star Studio');
        $response->assertSee('"project_name": "North Star Conversion Refresh"');
        $response->assertSee('"headline": "Creative websites engineered for conversion"');
        $response->assertSee('Pipeline Status');
        $response->assertSee('Submission Received');
        $response->assertSee('Launch Ready');
        $response->assertSee('Generate Website Code');
        $response->assertSee('Delete Generated Website Code');
        $response->assertSee('Open Generated Website (Admin)');
        $response->assertSee('Open Generated Website (Client View)');
        $response->assertSee('Website Generation Status');
        $response->assertSee('Generation Guardrail Utilization');
        $response->assertSee('Generation Preflight');
        $response->assertSee('Testing Environment');
        $response->assertSee('Dispatch Availability');
        $response->assertSee('Submission Received');
        $response->assertSee('Crawl and Brief');
        $response->assertSee('Homepage Preview');
        $response->assertSee('Iteration 1');
        $response->assertSee('Launch Artifact Summary');
        $response->assertSee('Cursor Agent Prompts (Website Code Generation)');
        $response->assertSee('Create project scaffold for');
    }

    public function test_admin_can_generate_and_view_generated_website(): void
    {
        config()->set('queue.default', 'sync');

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JGENWEBSITEADMIN00000000',
            'business_name' => 'Launch Studio',
            'client_email' => 'hello@launchstudio.com',
            'website_url' => 'https://launchstudio.com',
            'published_token' => 'launch-token',
            'intake_payload' => ['business_name' => 'Launch Studio'],
            'brief_payload' => [
                'project_name' => 'Launch Studio Website',
                'business_name' => 'Launch Studio',
                'target_audience' => 'Founders',
                'key_pages' => ['Home', 'Services', 'Contact'],
                'primary_goals' => ['Increase enquiries'],
                'technical_requirements' => ['Responsive'],
            ],
            'preview_payload' => [
                'navigation' => ['items' => ['Home', 'Services', 'Contact']],
                'hero' => [
                    'headline' => 'Launch faster with confidence',
                    'subheadline' => 'Strategic design and conversion architecture.',
                    'primary_cta' => 'Book a call',
                    'secondary_cta' => 'See services',
                ],
            ],
        ]);

        $generateResponse = $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/website-generate");

        $generateResponse->assertRedirect("/admin/submissions/{$submission->submission_id}");

        $submission->refresh();
        $this->assertSame('proposal_ready', $submission->website_generation_status);
        $this->assertSame(1, (int) $submission->website_generation_version);

        $adminViewResponse = $this->actingAs($admin)
            ->get("/admin/submissions/{$submission->submission_id}/generated-website/1");

        $adminViewResponse->assertOk();
        $adminViewResponse->assertSee('Launch Studio');

        $clientViewResponse = $this->get("/briefs/{$submission->submission_id}/generated-website/1?t=launch-token");
        $clientViewResponse->assertOk();
        $clientViewResponse->assertSee('Launch Studio');
    }

    public function test_admin_can_delete_generated_website_code(): void
    {
        config()->set('queue.default', 'sync');

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JDELETEWEBSITECODE000000',
            'business_name' => 'Delete Studio',
            'client_email' => 'hello@deletestudio.com',
            'website_url' => 'https://deletestudio.com',
            'published_token' => 'delete-token',
            'intake_payload' => ['business_name' => 'Delete Studio'],
            'brief_payload' => [
                'project_name' => 'Delete Studio Website',
                'business_name' => 'Delete Studio',
                'target_audience' => 'Founders',
                'key_pages' => ['Home', 'Services', 'Contact'],
                'primary_goals' => ['Increase enquiries'],
                'technical_requirements' => ['Responsive'],
            ],
            'preview_payload' => [
                'navigation' => ['items' => ['Home', 'Services', 'Contact']],
                'hero' => [
                    'headline' => 'Delete Studio helps teams launch',
                    'subheadline' => 'Built for conversion.',
                    'primary_cta' => 'Book a call',
                    'secondary_cta' => 'See services',
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/website-generate")
            ->assertRedirect("/admin/submissions/{$submission->submission_id}");

        $submission->refresh();
        $this->assertNotNull($submission->website_artifact_path);

        $deleteResponse = $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/website-delete");

        $deleteResponse->assertRedirect("/admin/submissions/{$submission->submission_id}");
        $deleteResponse->assertSessionHas('status');

        $submission->refresh();
        $this->assertNull($submission->website_build_spec);
        $this->assertNull($submission->website_generation_status);
        $this->assertSame(0, (int) $submission->website_generation_version);
        $this->assertNull($submission->website_artifact_path);
        $this->assertNull($submission->website_artifact_manifest);
        $this->assertNull($submission->website_preview_url);
    }

    public function test_admin_submission_detail_page_requires_authentication(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01HXXXXXXXXXXXXYYYYYYYYYYY',
            'business_name' => 'Blocked Access Co',
            'client_email' => 'blocked@example.com',
            'industry' => 'Services',
            'website_url' => 'https://blocked.test',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        $response = $this->get("/admin/submissions/{$submission->submission_id}");

        $response->assertRedirect('/login');
    }

    public function test_admin_brief_jobs_page_shows_queued_and_completed_jobs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01JBRIEFJOBSUBMISSION0000000',
            'business_name' => 'Queue Co',
            'client_email' => 'owner@queueco.example',
            'website_url' => 'https://queueco.example',
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        BriefSubmission::query()->create([
            'submission_id' => '01JBRIEFJOBSUBMISSION0000001',
            'business_name' => 'Done Co',
            'client_email' => 'owner@doneco.example',
            'website_url' => 'https://doneco.example',
            'intake_payload' => [],
            'brief_payload' => [],
        ]);

        BriefJob::query()->create([
            'job_id' => '01JBRIEFJOB0000000000000000',
            'submission_id' => '01JBRIEFJOBSUBMISSION0000000',
            'status' => 'queued',
            'status_detail' => 'queued',
            'progress_percent' => 0,
            'eta_seconds_remaining' => 420,
            'eta_confidence' => 'low',
            'pages_discovered_count' => 6,
            'pages_fetched_count' => 2,
        ]);

        BriefJob::query()->create([
            'job_id' => '01JBRIEFJOB0000000000000001',
            'submission_id' => '01JBRIEFJOBSUBMISSION0000001',
            'status' => 'completed',
            'status_detail' => 'completed',
            'progress_percent' => 100,
            'eta_seconds_remaining' => 0,
            'eta_confidence' => 'high',
            'finished_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get('/admin/brief-jobs');

        $response->assertOk();
        $response->assertSee('Brief Crawl Queue & History', false);
        $response->assertSee('Queued / In Progress');
        $response->assertSee('Completed / Terminal');
        $response->assertSee('Queue Co');
        $response->assertSee('Done Co');
        $response->assertSee('QUEUED');
        $response->assertSee('COMPLETED');
        $response->assertSee('Found Pages:');
        $response->assertSee('Crawled Pages:');
    }

    public function test_admin_can_force_recrawl_from_brief_jobs_page(): void
    {
        Queue::fake();

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JRECRAWLSUBMISSION0000000',
            'brief_job_id' => '01JRECRAWLJOB00000000000000',
            'business_name' => 'Recrawl Co',
            'client_email' => 'owner@recrawlco.example',
            'website_url' => 'https://recrawlco.example',
            'intake_payload' => [],
            'brief_payload' => [],
            'brief_status' => 'completed',
            'brief_progress_percent' => 100,
            'brief_eta_seconds_remaining' => 0,
            'brief_eta_confidence' => 'high',
        ]);

        BriefJob::query()->create([
            'job_id' => '01JRECRAWLJOB00000000000000',
            'submission_id' => $submission->submission_id,
            'target_url' => 'https://recrawlco.example',
            'status' => 'completed',
            'status_detail' => 'completed',
            'progress_percent' => 100,
            'eta_seconds_remaining' => 0,
            'eta_confidence' => 'high',
            'finished_at' => now(),
        ]);

        $response = $this->actingAs($admin)->post('/admin/brief-jobs/01JRECRAWLJOB00000000000000/recrawl');

        $response->assertRedirect('/admin/brief-jobs');
        $response->assertSessionHas('status');

        $submission->refresh();
        $this->assertNotSame('01JRECRAWLJOB00000000000000', $submission->brief_job_id);
        $this->assertSame('queued', $submission->brief_status);
        $this->assertSame(0, (int) $submission->brief_progress_percent);

        $this->assertDatabaseHas('brief_jobs', [
            'submission_id' => $submission->submission_id,
            'job_id' => $submission->brief_job_id,
            'status' => 'queued',
            'progress_percent' => 0,
        ]);
    }

    public function test_admin_can_manually_progress_and_rollback_submission_pipeline(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JMANUALPROGRESS000000000',
            'business_name' => 'Manual Co',
            'client_email' => 'owner@manualco.example',
            'website_url' => 'https://manualco.example',
            'published_token' => 'manual-token',
            'intake_payload' => ['business_name' => 'Manual Co'],
            'brief_payload' => [],
            'preview_payload' => [],
        ]);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/progress-control", ['action' => 'promote_to_brief'])
            ->assertRedirect('/admin/submissions');
        $submission->refresh();
        $this->assertSame('completed', $submission->brief_status);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/progress-control", ['action' => 'promote_to_preview'])
            ->assertRedirect('/admin/submissions');
        $submission->refresh();
        $this->assertNotEmpty($submission->preview_payload);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/progress-control", ['action' => 'promote_to_iteration'])
            ->assertRedirect('/admin/submissions');
        $submission->refresh();
        $this->assertNotEmpty($submission->iteration_payload);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/progress-control", ['action' => 'promote_to_launch_ready'])
            ->assertRedirect('/admin/submissions');
        $submission->refresh();
        $this->assertSame('proposal_ready', $submission->website_generation_status);

        $this->actingAs($admin)
            ->post("/admin/submissions/{$submission->submission_id}/progress-control", ['action' => 'rollback_to_brief'])
            ->assertRedirect('/admin/submissions');
        $submission->refresh();
        $this->assertEmpty($submission->preview_payload);
        $this->assertEmpty($submission->iteration_payload);
        $this->assertNull($submission->website_generation_status);
    }
}
