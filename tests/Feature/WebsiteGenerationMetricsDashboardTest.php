<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebsiteGenerationRun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteGenerationMetricsDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_website_generation_metrics_dashboard(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        WebsiteGenerationRun::query()->create([
            'run_id' => '01JMETRICSRUN00000000000000',
            'submission_id' => '01JMETRICSSUB0000000000000',
            'version' => 1,
            'status' => 'completed',
            'build_spec_payload' => ['spec_version' => 'v1'],
            'artifact_manifest' => [
                'verification' => [
                    'status' => 'passed',
                ],
            ],
            'started_at' => now()->subSeconds(30),
            'finished_at' => now()->subSeconds(5),
            'updated_at' => now()->subSeconds(5),
        ]);

        WebsiteGenerationRun::query()->create([
            'run_id' => '01JMETRICSRUN00000000000001',
            'submission_id' => '01JMETRICSSUB0000000000001',
            'version' => 1,
            'status' => 'failed',
            'build_spec_payload' => ['spec_version' => 'v1'],
            'artifact_manifest' => [
                'verification' => [
                    'status' => 'failed',
                ],
            ],
            'started_at' => now()->subSeconds(60),
            'finished_at' => now()->subSeconds(20),
            'updated_at' => now()->subSeconds(20),
        ]);

        $response = $this->actingAs($admin)->get('/admin/website-generation-metrics?window=30d');

        $response->assertOk();
        $response->assertSee('Website Generation Metrics');
        $response->assertSee('Total Runs');
        $response->assertSee('Proposal Ready');
        $response->assertSee('Failed Runs');
        $response->assertSee('Failure Rate');
        $response->assertSee('Guardrail Utilization');
        $response->assertSee('Dispatch Availability');
    }
}
