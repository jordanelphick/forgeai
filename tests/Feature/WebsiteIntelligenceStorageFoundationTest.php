<?php

namespace Tests\Feature;

use App\Services\WebsiteIntelligence\WebsiteIntelligenceRepository;
use App\Support\WebsiteIntelligence\ExtractionMetadata;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebsiteIntelligenceStorageFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_repository_persists_foundational_website_intelligence_entities(): void
    {
        $repository = app(WebsiteIntelligenceRepository::class);

        $profile = $repository->createProfile([
            'source_url' => 'https://example.com',
            'source_domain' => 'example.com',
            'project_name' => 'Example Co',
            'crawl_status' => 'completed',
            'max_crawl_depth' => 4,
            'coverage_summary' => [
                'sections_found' => ['home', 'services', 'pricing', 'contact'],
            ],
            'brand_voice_traits' => ['trustworthy', 'professional'],
            'messaging_pillars' => ['results', 'clarity'],
            'taglines' => ['Grow with confidence'],
            'value_props' => ['Faster launches'],
            'usp_statements' => ['Hands-on senior team'],
            'profile_contract_version' => 'v2',
        ]);

        $page = $repository->upsertPage($profile->id, [
            'page_url' => 'https://example.com/services',
            'url_path' => '/services',
            'page_title' => 'Services',
            'page_type' => 'services',
            'crawl_depth' => 1,
            'is_primary_navigation' => true,
            'design_tokens' => ['colors' => ['#101828', '#4f46e5']],
            'content_snapshot' => 'Service overview and detail blocks',
            'source_url' => 'https://example.com/services',
            'selector_path' => 'main section.services',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->upsertAsset($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'asset_url' => 'https://example.com/assets/logo.svg',
            'asset_type' => 'image',
            'mime_type' => 'image/svg+xml',
            'is_logo' => true,
            'usage_context' => 'header_branding',
            'asset_purpose' => 'primary_logo',
            'source_url' => 'https://example.com',
            'selector_path' => 'header .brand-logo',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_VERIFIED,
        ]);

        $repository->storeContact($profile->id, [
            'contact_type' => 'email',
            'contact_label' => 'General Enquiries',
            'contact_value' => 'hello@example.com',
            'normalized_value' => 'hello@example.com',
            'source_url' => 'https://example.com/contact',
            'selector_path' => 'footer .contact-email',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeTeamMember($profile->id, [
            'full_name' => 'Jordan Example',
            'role_title' => 'Founder',
            'bio' => 'Leads strategy and client delivery.',
            'profile_image_url' => 'https://example.com/assets/team/jordan.jpg',
            'email' => 'jordan@example.com',
            'source_url' => 'https://example.com/about',
            'selector_path' => 'section.team article:first-child',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_MEDIUM,
        ]);

        $repository->storeService($profile->id, [
            'service_name' => 'Brand Strategy',
            'service_slug' => 'brand-strategy',
            'service_description' => 'Positioning and messaging strategy.',
            'feature_bullets' => ['Market analysis', 'Messaging framework'],
            'display_order' => 1,
            'source_url' => 'https://example.com/services',
            'selector_path' => 'section.services article:nth-child(1)',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storePackage($profile->id, [
            'package_name' => 'Growth',
            'package_slug' => 'growth',
            'price_label' => '$2,500',
            'billing_period' => 'month',
            'currency_code' => 'USD',
            'package_description' => 'Core package for scaling campaigns.',
            'inclusions' => ['Strategy', 'Design', 'Optimization'],
            'cta_label' => 'Book a call',
            'cta_url' => 'https://example.com/contact',
            'is_featured' => true,
            'display_order' => 1,
            'source_url' => 'https://example.com/pricing',
            'selector_path' => 'section.pricing .card.featured',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeNavigationMap($profile->id, [
            'section_type' => 'header',
            'label' => 'Services',
            'from_url' => 'https://example.com',
            'to_url' => 'https://example.com/services',
            'click_depth' => 1,
            'is_orphan_page' => false,
            'is_external' => false,
            'navigation_metadata' => ['position' => 'primary'],
            'source_url' => 'https://example.com',
            'selector_path' => 'header nav a[href="/services"]',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeSeoSignal($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'signal_type' => 'meta_description',
            'signal_key' => 'description',
            'signal_value' => 'Top services for growing brands.',
            'signal_payload' => ['length' => 34],
            'is_issue' => false,
            'source_url' => 'https://example.com/services',
            'selector_path' => 'head meta[name="description"]',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeConversionSignal($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'signal_type' => 'cta',
            'signal_label' => 'Book a call',
            'signal_value' => '/contact',
            'signal_payload' => ['variant' => 'primary'],
            'is_primary' => true,
            'funnel_stage' => 'decision',
            'source_url' => 'https://example.com/services',
            'selector_path' => '.cta-primary',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeTechnicalSignal($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'signal_type' => 'accessibility',
            'signal_key' => 'missing_alt',
            'signal_value' => '1 image without alt text',
            'signal_payload' => ['count' => 1],
            'is_issue' => true,
            'issue_severity' => 'medium',
            'source_url' => 'https://example.com/services',
            'selector_path' => 'img:nth-of-type(2)',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_MEDIUM,
        ]);

        $repository->storeComplianceSignal($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'signal_type' => 'privacy_policy',
            'signal_key' => 'privacy_link_present',
            'signal_value' => '/privacy-policy',
            'signal_payload' => ['location' => 'footer'],
            'is_present' => true,
            'source_url' => 'https://example.com',
            'selector_path' => 'footer a[href="/privacy-policy"]',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $repository->storeChangeLog($profile->id, [
            'website_intelligence_page_id' => $page->id,
            'change_type' => 'content_updated',
            'change_severity' => 'low',
            'content_hash' => str_repeat('a', 64),
            'change_payload' => ['field' => 'hero_heading'],
            'snapshot_version' => 2,
            'first_seen_at' => now()->subDay(),
            'last_seen_at' => now(),
            'source_url' => 'https://example.com/services',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $this->assertDatabaseHas('website_intelligence_profiles', [
            'id' => $profile->id,
            'source_domain' => 'example.com',
            'crawl_status' => 'completed',
            'max_crawl_depth' => 4,
            'profile_contract_version' => 'v2',
        ]);

        $this->assertDatabaseHas('website_intelligence_pages', [
            'website_intelligence_profile_id' => $profile->id,
            'page_url' => 'https://example.com/services',
            'page_type' => 'services',
            'extraction_confidence' => ExtractionMetadata::CONFIDENCE_HIGH,
        ]);

        $this->assertDatabaseHas('website_intelligence_assets', [
            'website_intelligence_profile_id' => $profile->id,
            'asset_url' => 'https://example.com/assets/logo.svg',
            'is_logo' => 1,
        ]);

        $this->assertDatabaseHas('website_intelligence_contacts', [
            'website_intelligence_profile_id' => $profile->id,
            'contact_type' => 'email',
            'contact_value' => 'hello@example.com',
        ]);

        $this->assertDatabaseHas('website_intelligence_team_members', [
            'website_intelligence_profile_id' => $profile->id,
            'full_name' => 'Jordan Example',
            'role_title' => 'Founder',
        ]);

        $this->assertDatabaseHas('website_intelligence_services', [
            'website_intelligence_profile_id' => $profile->id,
            'service_name' => 'Brand Strategy',
            'service_slug' => 'brand-strategy',
        ]);

        $this->assertDatabaseHas('website_intelligence_packages', [
            'website_intelligence_profile_id' => $profile->id,
            'package_name' => 'Growth',
            'price_label' => '$2,500',
            'is_featured' => 1,
        ]);

        $this->assertDatabaseHas('website_intelligence_navigation_maps', [
            'website_intelligence_profile_id' => $profile->id,
            'section_type' => 'header',
            'to_url' => 'https://example.com/services',
        ]);

        $this->assertDatabaseHas('website_intelligence_seo_signals', [
            'website_intelligence_profile_id' => $profile->id,
            'signal_type' => 'meta_description',
            'signal_key' => 'description',
            'is_issue' => 0,
        ]);

        $this->assertDatabaseHas('website_intelligence_conversion_signals', [
            'website_intelligence_profile_id' => $profile->id,
            'signal_type' => 'cta',
            'signal_label' => 'Book a call',
            'is_primary' => 1,
        ]);

        $this->assertDatabaseHas('website_intelligence_technical_signals', [
            'website_intelligence_profile_id' => $profile->id,
            'signal_type' => 'accessibility',
            'signal_key' => 'missing_alt',
            'is_issue' => 1,
        ]);

        $this->assertDatabaseHas('website_intelligence_compliance_signals', [
            'website_intelligence_profile_id' => $profile->id,
            'signal_type' => 'privacy_policy',
            'is_present' => 1,
        ]);

        $this->assertDatabaseHas('website_intelligence_change_log', [
            'website_intelligence_profile_id' => $profile->id,
            'change_type' => 'content_updated',
            'snapshot_version' => 2,
        ]);
    }
}
