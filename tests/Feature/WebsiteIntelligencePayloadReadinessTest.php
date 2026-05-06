<?php

namespace Tests\Feature;

use App\Services\WebsiteIntelligence\WebsiteIntelligenceIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteIntelligencePayloadReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_show_includes_readiness_gates_and_overall_score(): void
    {
        Http::fake([
            'https://example.com' => Http::response(
                '<html><head><title>Example Co</title><meta name="description" content="Trusted studio"></head><body>'
                . '<h1>Grow with confidence</h1>'
                . '<a href="/services">Services</a>'
                . '<form><input type="text" /></form>'
                . '<a href="/privacy-policy">Privacy Policy</a>'
                . '</body></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
            'https://example.com/services' => Http::response(
                '<html><body><h2>Starter Package</h2><p>From $990</p></body></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
            '*' => Http::response('', 404),
        ]);

        $service = app(WebsiteIntelligenceIngestionService::class);
        $result = $service->ingest('https://example.com');
        $this->assertIsArray($result);

        $profileId = (string) ($result['profile']->profile_id ?? '');
        $response = $this->getJson('/api/website-intelligence-profiles/' . $profileId . '?payload_profile=full');

        $response->assertOk();
        $response->assertJsonStructure([
            'readiness' => [
                'overall_score',
                'ready_for_rebuild',
                'gates' => [
                    'brand_context',
                    'seo_completeness',
                    'conversion_completeness',
                    'provenance_confidence',
                ],
                'section_coverage',
            ],
        ]);
        $response->assertJsonPath('readiness.overall_score', fn (int $score) => $score >= 0 && $score <= 100);
    }
}
