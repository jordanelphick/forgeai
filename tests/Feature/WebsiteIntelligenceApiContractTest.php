<?php

namespace Tests\Feature;

use App\Services\WebsiteIntelligence\WebsiteIntelligenceIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteIntelligenceApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_profiles_index_and_profile_show_return_normalized_contract(): void
    {
        Http::fake([
            'https://example.com' => Http::response(
                '<html><head><title>Example Co</title></head><body>'
                . '<h1>Welcome</h1>'
                . '<p>Contact hello@example.com</p>'
                . '<img src="/assets/logo.svg" alt="logo">'
                . '<a href="/services">Services</a>'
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

        $ingestionService = app(WebsiteIntelligenceIngestionService::class);
        $ingestionResult = $ingestionService->ingest('https://example.com');
        $this->assertIsArray($ingestionResult);

        $index = $this->getJson('/api/website-intelligence-profiles?limit=10');
        $index->assertOk();
        $index->assertJsonPath('count', 1);
        $index->assertJsonStructure([
            'count',
            'profiles' => [
                [
                    'profile_id',
                    'source_url',
                    'source_domain',
                    'crawl_status',
                    'pages_crawled',
                    'assets_discovered',
                    'coverage_summary',
                ],
            ],
        ]);

        $profileId = (string) $index->json('profiles.0.profile_id');
        $show = $this->getJson('/api/website-intelligence-profiles/' . $profileId);
        $show->assertOk();
        $show->assertJsonStructure([
            'profile_id',
            'source_url',
            'source_domain',
            'crawl_status',
            'profile_contract_version',
            'payload_profile',
            'readiness' => [
                'overall_score',
                'ready_for_rebuild',
                'gates',
                'section_coverage',
            ],
            'normalized_payload' => [
                'company',
                'brand',
                'design',
                'assets',
                'contacts',
                'team',
                'services',
                'packages',
                'pages',
                'links',
                'navigation',
                'seo',
                'conversion',
                'technical',
                'compliance',
                'change_tracking',
            ],
        ]);

        $filtered = $this->getJson('/api/website-intelligence-profiles/' . $profileId . '?sections[]=contacts&sections[]=assets');
        $filtered->assertOk();
        $filtered->assertJsonMissingPath('normalized_payload.company');
        $filtered->assertJsonMissingPath('normalized_payload.design');
        $filtered->assertJsonStructure([
            'normalized_payload' => [
                'contacts',
                'assets',
            ],
        ]);

        $designProfile = $this->getJson('/api/website-intelligence-profiles/' . $profileId . '?payload_profile=design_rebuild');
        $designProfile->assertOk();
        $designProfile->assertJsonPath('payload_profile', 'design_rebuild');
        $designProfile->assertJsonStructure([
            'normalized_payload' => [
                'company',
                'brand',
                'design',
                'assets',
                'pages',
                'navigation',
                'links',
            ],
        ]);
        $designProfile->assertJsonMissingPath('normalized_payload.seo');

        $delta = $this->getJson('/api/website-intelligence-profiles/' . $profileId . '/delta?from_snapshot=1&to_snapshot=1');
        $delta->assertOk();
        $delta->assertJsonStructure([
            'profile_id',
            'from_snapshot',
            'to_snapshot',
            'count',
            'changes',
        ]);
    }

    public function test_profile_show_returns_not_found_for_unknown_profile_id(): void
    {
        $response = $this->getJson('/api/website-intelligence-profiles/does-not-exist');

        $response->assertStatus(404);
        $response->assertJsonPath('message', 'Website intelligence profile not found.');
    }
}
