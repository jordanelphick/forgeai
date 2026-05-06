<?php

namespace Tests\Feature;

use App\Jobs\GenerateClientWebsiteCode;
use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteGenerationPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_generation_pipeline_marks_submission_proposal_ready_after_verification(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JPIPELINE123456789012345',
            'business_name' => 'Pipeline Studio',
            'client_email' => 'hello@pipelinestudio.com',
            'website_url' => 'https://pipelinestudio.com',
            'published_token' => 'pipeline-token',
            'intake_payload' => ['business_name' => 'Pipeline Studio'],
            'brief_payload' => [
                'project_name' => 'Pipeline Studio Website',
                'business_name' => 'Pipeline Studio',
                'target_audience' => 'SMBs',
                'primary_goals' => ['Increase leads'],
                'technical_requirements' => ['Responsive'],
                'key_pages' => ['Home', 'Services', 'Contact'],
            ],
            'preview_payload' => [
                'navigation' => ['items' => ['Home', 'Services', 'Contact']],
                'hero' => [
                    'headline' => 'Pipeline Studio builds growth websites',
                    'subheadline' => 'Designed for conversion and speed.',
                    'primary_cta' => 'Book Strategy Call',
                    'secondary_cta' => 'View Services',
                ],
            ],
        ]);

        app()->call([new GenerateClientWebsiteCode($submission->submission_id), 'handle']);

        $fresh = $submission->fresh();
        $this->assertSame('proposal_ready', $fresh->website_generation_status);
        $this->assertSame(1, (int) $fresh->website_generation_version);
        $this->assertNotNull($fresh->website_artifact_manifest);

        $run = WebsiteGenerationRun::query()->where('submission_id', $submission->submission_id)->first();
        $this->assertNotNull($run);
        $this->assertSame(WebsiteGenerationRun::STATUS_COMPLETED, $run->status);
        $this->assertSame('passed', (string) data_get($run->artifact_manifest, 'verification.status'));
    }
}
