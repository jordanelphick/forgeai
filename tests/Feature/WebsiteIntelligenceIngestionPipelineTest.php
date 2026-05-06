<?php

namespace Tests\Feature;

use App\Services\WebsiteIntelligence\WebsiteIntelligenceIngestionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebsiteIntelligenceIngestionPipelineTest extends TestCase
{
    use RefreshDatabase;

    public function test_ingestion_pipeline_persists_profile_with_partial_data_gracefully(): void
    {
        Http::fake([
            'https://example.com' => Http::response(
                '<html><head><title>Example Co</title><meta name="description" content="High performance studio."></head>'
                . '<body><header><img src="/assets/logo.svg" alt="logo"></header>'
                . '<h1>Grow with confidence</h1>'
                . '<h2>Starter Package</h2><p>From $990</p>'
                . '<h2>Services</h2><p>Email us at hello@example.com</p>'
                . '<form><input type="email" name="email"></form>'
                . '<a href="/privacy-policy">Privacy Policy</a>'
                . '<a href="/contact">Contact</a>'
                . '</body></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
            'https://example.com/contact' => Http::response(
                '<html><body><h1>Contact</h1><p>Call +61 412 555 123</p></body></html>',
                200,
                ['Content-Type' => 'text/html']
            ),
            '*' => Http::response('', 404),
        ]);

        $service = app(WebsiteIntelligenceIngestionService::class);
        $result = $service->ingest('https://example.com');

        $this->assertIsArray($result);
        $this->assertSame('partial', $result['section_coverage']['brand']);
        $this->assertContains($result['section_coverage']['seo'], ['partial', 'complete']);
        $this->assertDatabaseHas('website_intelligence_profiles', [
            'source_url' => 'https://example.com',
            'source_domain' => 'example.com',
            'crawl_status' => 'completed',
            'profile_contract_version' => 'v2',
        ]);
        $this->assertDatabaseCount('website_intelligence_pages', 2);
        $this->assertDatabaseHas('website_intelligence_assets', [
            'asset_url' => 'https://example.com/assets/logo.svg',
            'is_logo' => 1,
        ]);
        $this->assertDatabaseHas('website_intelligence_contacts', [
            'contact_type' => 'email',
            'normalized_value' => 'hello@example.com',
        ]);
        $this->assertDatabaseHas('website_intelligence_navigation_maps', [
            'section_type' => 'header',
        ]);
        $this->assertDatabaseHas('website_intelligence_seo_signals', [
            'signal_type' => 'meta_description',
        ]);
        $this->assertDatabaseHas('website_intelligence_conversion_signals', [
            'signal_type' => 'form',
        ]);
        $this->assertDatabaseHas('website_intelligence_compliance_signals', [
            'signal_type' => 'privacy_policy',
            'is_present' => 1,
        ]);
        $this->assertDatabaseHas('website_intelligence_change_log', [
            'change_type' => 'snapshot_captured',
            'snapshot_version' => 1,
        ]);
    }
}
