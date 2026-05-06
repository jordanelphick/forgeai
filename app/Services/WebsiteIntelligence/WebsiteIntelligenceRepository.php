<?php

namespace App\Services\WebsiteIntelligence;

use App\Models\WebsiteIntelligenceAsset;
use App\Models\WebsiteIntelligenceChangeLog;
use App\Models\WebsiteIntelligenceComplianceSignal;
use App\Models\WebsiteIntelligenceContact;
use App\Models\WebsiteIntelligenceConversionSignal;
use App\Models\WebsiteIntelligenceNavigationMap;
use App\Models\WebsiteIntelligencePackage;
use App\Models\WebsiteIntelligencePage;
use App\Models\WebsiteIntelligenceProfile;
use App\Models\WebsiteIntelligenceSeoSignal;
use App\Models\WebsiteIntelligenceService;
use App\Models\WebsiteIntelligenceTechnicalSignal;
use App\Models\WebsiteIntelligenceTeamMember;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class WebsiteIntelligenceRepository
{
    public function createProfile(array $attributes): WebsiteIntelligenceProfile
    {
        return WebsiteIntelligenceProfile::query()->create([
            'profile_id' => (string) Str::ulid(),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'source_domain' => (string) Arr::get($attributes, 'source_domain'),
            'project_name' => Arr::get($attributes, 'project_name'),
            'crawl_status' => Arr::get($attributes, 'crawl_status', 'pending'),
            'max_crawl_depth' => (int) Arr::get($attributes, 'max_crawl_depth', 3),
            'pages_crawled' => (int) Arr::get($attributes, 'pages_crawled', 0),
            'assets_discovered' => (int) Arr::get($attributes, 'assets_discovered', 0),
            'coverage_summary' => Arr::get($attributes, 'coverage_summary'),
            'brand_voice_traits' => Arr::get($attributes, 'brand_voice_traits'),
            'messaging_pillars' => Arr::get($attributes, 'messaging_pillars'),
            'taglines' => Arr::get($attributes, 'taglines'),
            'value_props' => Arr::get($attributes, 'value_props'),
            'usp_statements' => Arr::get($attributes, 'usp_statements'),
            'design_system_profile' => Arr::get($attributes, 'design_system_profile'),
            'content_architecture_profile' => Arr::get($attributes, 'content_architecture_profile'),
            'change_tracking_summary' => Arr::get($attributes, 'change_tracking_summary'),
            'profile_contract_version' => (string) Arr::get($attributes, 'profile_contract_version', 'v1'),
            'crawled_at' => Arr::get($attributes, 'crawled_at'),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);
    }

    public function updateProfileStatus(WebsiteIntelligenceProfile $profile, string $crawlStatus, ?Carbon $crawledAt = null, ?Carbon $extractedAt = null): void
    {
        $profile->forceFill([
            'crawl_status' => $crawlStatus,
            'crawled_at' => $crawledAt,
            'extracted_at' => $extractedAt,
        ])->save();
    }

    public function upsertPage(int $profileInternalId, array $attributes): WebsiteIntelligencePage
    {
        /** @var WebsiteIntelligencePage $page */
        $page = WebsiteIntelligencePage::query()->updateOrCreate(
            [
                'website_intelligence_profile_id' => $profileInternalId,
                'page_url' => (string) Arr::get($attributes, 'page_url'),
            ],
            [
                'url_path' => Arr::get($attributes, 'url_path'),
                'page_title' => Arr::get($attributes, 'page_title'),
                'meta_description' => Arr::get($attributes, 'meta_description'),
                'h1_heading' => Arr::get($attributes, 'h1_heading'),
                'page_type' => Arr::get($attributes, 'page_type'),
                'crawl_depth' => (int) Arr::get($attributes, 'crawl_depth', 0),
                'is_primary_navigation' => (bool) Arr::get($attributes, 'is_primary_navigation', false),
                'design_tokens' => Arr::get($attributes, 'design_tokens'),
                'content_snapshot' => Arr::get($attributes, 'content_snapshot'),
                'source_url' => (string) Arr::get($attributes, 'source_url', Arr::get($attributes, 'page_url')),
                'selector_path' => Arr::get($attributes, 'selector_path'),
                'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
                'extracted_at' => Arr::get($attributes, 'extracted_at'),
            ]
        );

        return $page;
    }

    public function upsertAsset(int $profileInternalId, array $attributes): WebsiteIntelligenceAsset
    {
        /** @var WebsiteIntelligenceAsset $asset */
        $asset = WebsiteIntelligenceAsset::query()->updateOrCreate(
            [
                'website_intelligence_profile_id' => $profileInternalId,
                'asset_url' => (string) Arr::get($attributes, 'asset_url'),
            ],
            [
                'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
                'asset_type' => (string) Arr::get($attributes, 'asset_type'),
                'mime_type' => Arr::get($attributes, 'mime_type'),
                'size_bytes' => Arr::get($attributes, 'size_bytes'),
                'width_px' => Arr::get($attributes, 'width_px'),
                'height_px' => Arr::get($attributes, 'height_px'),
                'is_logo' => (bool) Arr::get($attributes, 'is_logo', false),
                'usage_context' => Arr::get($attributes, 'usage_context'),
                'asset_purpose' => Arr::get($attributes, 'asset_purpose'),
                'source_url' => (string) Arr::get($attributes, 'source_url'),
                'selector_path' => Arr::get($attributes, 'selector_path'),
                'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
                'extracted_at' => Arr::get($attributes, 'extracted_at'),
            ]
        );

        return $asset;
    }

    public function storeContact(int $profileInternalId, array $attributes): WebsiteIntelligenceContact
    {
        /** @var WebsiteIntelligenceContact $contact */
        $contact = WebsiteIntelligenceContact::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'contact_type' => (string) Arr::get($attributes, 'contact_type'),
            'contact_label' => Arr::get($attributes, 'contact_label'),
            'contact_value' => (string) Arr::get($attributes, 'contact_value'),
            'normalized_value' => Arr::get($attributes, 'normalized_value'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $contact;
    }

    public function storeTeamMember(int $profileInternalId, array $attributes): WebsiteIntelligenceTeamMember
    {
        /** @var WebsiteIntelligenceTeamMember $teamMember */
        $teamMember = WebsiteIntelligenceTeamMember::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'full_name' => (string) Arr::get($attributes, 'full_name'),
            'role_title' => Arr::get($attributes, 'role_title'),
            'bio' => Arr::get($attributes, 'bio'),
            'profile_image_url' => Arr::get($attributes, 'profile_image_url'),
            'email' => Arr::get($attributes, 'email'),
            'phone' => Arr::get($attributes, 'phone'),
            'linkedin_url' => Arr::get($attributes, 'linkedin_url'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $teamMember;
    }

    public function storeService(int $profileInternalId, array $attributes): WebsiteIntelligenceService
    {
        /** @var WebsiteIntelligenceService $service */
        $service = WebsiteIntelligenceService::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'service_name' => (string) Arr::get($attributes, 'service_name'),
            'service_slug' => Arr::get($attributes, 'service_slug'),
            'service_description' => Arr::get($attributes, 'service_description'),
            'feature_bullets' => Arr::get($attributes, 'feature_bullets'),
            'display_order' => (int) Arr::get($attributes, 'display_order', 0),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $service;
    }

    public function storePackage(int $profileInternalId, array $attributes): WebsiteIntelligencePackage
    {
        /** @var WebsiteIntelligencePackage $package */
        $package = WebsiteIntelligencePackage::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'package_name' => (string) Arr::get($attributes, 'package_name'),
            'package_slug' => Arr::get($attributes, 'package_slug'),
            'price_label' => Arr::get($attributes, 'price_label'),
            'billing_period' => Arr::get($attributes, 'billing_period'),
            'currency_code' => Arr::get($attributes, 'currency_code'),
            'package_description' => Arr::get($attributes, 'package_description'),
            'inclusions' => Arr::get($attributes, 'inclusions'),
            'cta_label' => Arr::get($attributes, 'cta_label'),
            'cta_url' => Arr::get($attributes, 'cta_url'),
            'is_featured' => (bool) Arr::get($attributes, 'is_featured', false),
            'display_order' => (int) Arr::get($attributes, 'display_order', 0),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $package;
    }

    public function storeNavigationMap(int $profileInternalId, array $attributes): WebsiteIntelligenceNavigationMap
    {
        /** @var WebsiteIntelligenceNavigationMap $navigationMap */
        $navigationMap = WebsiteIntelligenceNavigationMap::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'section_type' => (string) Arr::get($attributes, 'section_type'),
            'label' => Arr::get($attributes, 'label'),
            'from_url' => Arr::get($attributes, 'from_url'),
            'to_url' => Arr::get($attributes, 'to_url'),
            'click_depth' => (int) Arr::get($attributes, 'click_depth', 0),
            'is_orphan_page' => (bool) Arr::get($attributes, 'is_orphan_page', false),
            'is_external' => (bool) Arr::get($attributes, 'is_external', false),
            'navigation_metadata' => Arr::get($attributes, 'navigation_metadata'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $navigationMap;
    }

    public function storeSeoSignal(int $profileInternalId, array $attributes): WebsiteIntelligenceSeoSignal
    {
        /** @var WebsiteIntelligenceSeoSignal $seoSignal */
        $seoSignal = WebsiteIntelligenceSeoSignal::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
            'signal_type' => (string) Arr::get($attributes, 'signal_type'),
            'signal_key' => Arr::get($attributes, 'signal_key'),
            'signal_value' => Arr::get($attributes, 'signal_value'),
            'signal_payload' => Arr::get($attributes, 'signal_payload'),
            'is_issue' => (bool) Arr::get($attributes, 'is_issue', false),
            'issue_severity' => Arr::get($attributes, 'issue_severity'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $seoSignal;
    }

    public function storeConversionSignal(int $profileInternalId, array $attributes): WebsiteIntelligenceConversionSignal
    {
        /** @var WebsiteIntelligenceConversionSignal $conversionSignal */
        $conversionSignal = WebsiteIntelligenceConversionSignal::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
            'signal_type' => (string) Arr::get($attributes, 'signal_type'),
            'signal_label' => Arr::get($attributes, 'signal_label'),
            'signal_value' => Arr::get($attributes, 'signal_value'),
            'signal_payload' => Arr::get($attributes, 'signal_payload'),
            'is_primary' => (bool) Arr::get($attributes, 'is_primary', false),
            'funnel_stage' => Arr::get($attributes, 'funnel_stage'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $conversionSignal;
    }

    public function storeTechnicalSignal(int $profileInternalId, array $attributes): WebsiteIntelligenceTechnicalSignal
    {
        /** @var WebsiteIntelligenceTechnicalSignal $technicalSignal */
        $technicalSignal = WebsiteIntelligenceTechnicalSignal::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
            'signal_type' => (string) Arr::get($attributes, 'signal_type'),
            'signal_key' => Arr::get($attributes, 'signal_key'),
            'signal_value' => Arr::get($attributes, 'signal_value'),
            'signal_payload' => Arr::get($attributes, 'signal_payload'),
            'is_issue' => (bool) Arr::get($attributes, 'is_issue', false),
            'issue_severity' => Arr::get($attributes, 'issue_severity'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $technicalSignal;
    }

    public function storeComplianceSignal(int $profileInternalId, array $attributes): WebsiteIntelligenceComplianceSignal
    {
        /** @var WebsiteIntelligenceComplianceSignal $complianceSignal */
        $complianceSignal = WebsiteIntelligenceComplianceSignal::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
            'signal_type' => (string) Arr::get($attributes, 'signal_type'),
            'signal_key' => Arr::get($attributes, 'signal_key'),
            'signal_value' => Arr::get($attributes, 'signal_value'),
            'signal_payload' => Arr::get($attributes, 'signal_payload'),
            'is_present' => (bool) Arr::get($attributes, 'is_present', false),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'selector_path' => Arr::get($attributes, 'selector_path'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $complianceSignal;
    }

    public function storeChangeLog(int $profileInternalId, array $attributes): WebsiteIntelligenceChangeLog
    {
        /** @var WebsiteIntelligenceChangeLog $changeLog */
        $changeLog = WebsiteIntelligenceChangeLog::query()->create([
            'website_intelligence_profile_id' => $profileInternalId,
            'website_intelligence_page_id' => Arr::get($attributes, 'website_intelligence_page_id'),
            'change_type' => (string) Arr::get($attributes, 'change_type'),
            'change_severity' => Arr::get($attributes, 'change_severity'),
            'content_hash' => Arr::get($attributes, 'content_hash'),
            'change_payload' => Arr::get($attributes, 'change_payload'),
            'snapshot_version' => (int) Arr::get($attributes, 'snapshot_version', 1),
            'first_seen_at' => Arr::get($attributes, 'first_seen_at'),
            'last_seen_at' => Arr::get($attributes, 'last_seen_at'),
            'source_url' => (string) Arr::get($attributes, 'source_url'),
            'extraction_confidence' => (int) Arr::get($attributes, 'extraction_confidence', 0),
            'extracted_at' => Arr::get($attributes, 'extracted_at'),
        ]);

        return $changeLog;
    }
}
