<?php

namespace Tests\Feature;

use App\Jobs\GenerateClientWebsiteCode;
use App\Models\BriefSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeneratedWebsitePublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_client_generated_website_requires_token_when_published_token_exists(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JPUBLISH1234567890123456',
            'business_name' => 'Publish Co',
            'client_email' => 'owner@publishco.com',
            'website_url' => 'https://publishco.com',
            'published_token' => 'publish-token',
            'intake_payload' => ['business_name' => 'Publish Co'],
            'brief_payload' => [
                'project_name' => 'Publish Co Website',
                'business_name' => 'Publish Co',
                'target_audience' => 'SMBs',
                'primary_goals' => ['Increase leads'],
                'technical_requirements' => ['Responsive'],
                'key_pages' => ['Home', 'Services', 'Contact'],
            ],
            'preview_payload' => [
                'navigation' => ['items' => ['Home', 'Services', 'Contact']],
                'hero' => [
                    'headline' => 'Publish Co drives growth',
                    'subheadline' => 'High-converting websites for service businesses.',
                    'primary_cta' => 'Book Strategy Call',
                    'secondary_cta' => 'See Services',
                ],
            ],
        ]);

        app()->call([new GenerateClientWebsiteCode($submission->submission_id), 'handle']);

        $this->get("/briefs/{$submission->submission_id}/generated-website/1")
            ->assertForbidden();

        $this->get("/briefs/{$submission->submission_id}/generated-website/1?t=wrong")
            ->assertForbidden();

        $this->get("/briefs/{$submission->submission_id}/generated-website/1?t=publish-token")
            ->assertOk()
            ->assertSee('Publish Co');
    }
}
