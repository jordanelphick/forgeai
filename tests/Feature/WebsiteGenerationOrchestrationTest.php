<?php

namespace Tests\Feature;

use App\Models\BriefSubmission;
use App\Models\OperationalAlert;
use App\Models\WebsiteGenerationRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteGenerationOrchestrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_website_generate_endpoint_runs_generation_and_persists_phase_refs(): void
    {
        config()->set('queue.default', 'sync');

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J12345678901234567890123',
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'website_url' => 'https://acmedental.com',
            'intake_payload' => [
                'business_name' => 'Acme Dental',
            ],
            'brief_payload' => [
                'project_name' => 'Acme Dental Website',
                'business_name' => 'Acme Dental',
                'target_audience' => 'Local families',
                'primary_goals' => ['Increase bookings'],
                'technical_requirements' => ['Responsive design'],
                'key_pages' => ['Home', 'Services', 'Contact'],
            ],
            'preview_payload' => [
                'navigation' => ['items' => ['Home', 'Services', 'Contact']],
                'hero' => [
                    'headline' => 'Book your next dental visit with confidence',
                    'subheadline' => 'Modern dental care for local families.',
                    'primary_cta' => 'Book Appointment',
                ],
                'theme_tokens' => [
                    'colors' => ['primary' => '#0EA5E9'],
                ],
            ],
        ]);

        $response = $this->postJson('/api/website-generate', [
            'submission_id' => $submission->submission_id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('website_generation_status', 'running');

        $fresh = $submission->fresh();
        $this->assertSame('proposal_ready', $fresh->website_generation_status);
        $this->assertSame(1, (int) $fresh->website_generation_version);
        $this->assertNotNull($fresh->website_build_spec);
        $this->assertNotNull($fresh->website_artifact_manifest);
        $this->assertStringContainsString('/briefs/' . $submission->submission_id . '/generated-website/1', (string) $fresh->website_preview_url);

        $run = WebsiteGenerationRun::query()
            ->where('submission_id', $submission->submission_id)
            ->first();

        $this->assertNotNull($run);
        $this->assertSame(WebsiteGenerationRun::STATUS_COMPLETED, $run->status);
        $this->assertIsArray($run->agent_run_refs);
        $this->assertArrayHasKey('scaffold', $run->agent_run_refs);
        $this->assertSame('completed', data_get($run->agent_run_refs, 'scaffold.status'));
        $this->assertSame('laravel', data_get($fresh->website_build_spec, 'stack.backend_framework'));
        $this->assertSame('tailwindcss', data_get($fresh->website_build_spec, 'stack.frontend_css_framework'));
        $this->assertStringContainsString('Laravel', (string) data_get($run->agent_topology, '0.prompt'));
        $this->assertStringContainsString('Tailwind', (string) data_get($run->agent_topology, '0.prompt'));
    }

    public function test_website_generate_endpoint_validates_submission_id(): void
    {
        $response = $this->postJson('/api/website-generate', [
            'submission_id' => 'short',
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'The given data was invalid.');
    }

    public function test_website_generate_endpoint_blocks_when_concurrency_limit_reached(): void
    {
        config()->set('website_generation.max_concurrent_runs', 1);
        config()->set('website_generation.daily_run_budget', 50);

        WebsiteGenerationRun::query()->create([
            'run_id' => '01JRUNNINGCAPACITY00000000',
            'submission_id' => '01JSUBMISSIONCAPACITY00000',
            'version' => 1,
            'status' => WebsiteGenerationRun::STATUS_RUNNING,
            'build_spec_payload' => ['spec_version' => 'v1'],
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JCONCURRENCYBLOCK0000000',
            'business_name' => 'Capacity Co',
            'client_email' => 'owner@capacityco.com',
            'intake_payload' => ['business_name' => 'Capacity Co'],
            'brief_payload' => ['project_name' => 'Capacity Co Website'],
            'preview_payload' => [],
        ]);

        $response = $this->postJson('/api/website-generate', [
            'submission_id' => $submission->submission_id,
        ]);

        $response->assertStatus(429);
        $response->assertJsonPath('reason', 'concurrency_limit_reached');

        $alert = OperationalAlert::query()
            ->where('alert_type', 'website_generation_capacity')
            ->first();

        $this->assertNotNull($alert);
    }
}
