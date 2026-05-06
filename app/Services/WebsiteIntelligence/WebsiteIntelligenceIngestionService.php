<?php

namespace App\Services\WebsiteIntelligence;

use App\Models\WebsiteIntelligenceProfile;

class WebsiteIntelligenceIngestionService
{
    public function __construct(
        private readonly WebsiteCrawlerService $crawlerService,
        private readonly WebsiteContentExtractionService $contentExtractionService,
        private readonly WebsiteDesignExtractionService $designExtractionService,
        private readonly WebsiteAssetCatalogService $assetCatalogService,
        private readonly WebsiteIntelligenceRepository $repository
    ) {
    }

    public function ingest(string $url, array $options = []): ?array
    {
        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $sourceDomain = (string) parse_url($url, PHP_URL_HOST);
        if ($sourceDomain === '') {
            return null;
        }

        $profile = $this->repository->createProfile([
            'source_url' => $url,
            'source_domain' => $sourceDomain,
            'crawl_status' => 'crawling',
            'max_crawl_depth' => 2,
        ]);

        $crawlResult = $this->crawlerService->crawl($url, [
            'max_depth' => 2,
            'max_pages' => 8,
            'timeout_seconds' => 10,
            'on_progress' => $options['on_progress'] ?? null,
        ]);

        $pages = is_array($crawlResult['pages'] ?? null) ? $crawlResult['pages'] : [];
        $crawlErrors = is_array($crawlResult['errors'] ?? null) ? $crawlResult['errors'] : [];
        $crawlTelemetry = is_array($crawlResult['telemetry'] ?? null) ? $crawlResult['telemetry'] : [];

        $content = $this->contentExtractionService->extract($pages);
        $design = $this->designExtractionService->extract($pages);
        $assets = $this->assetCatalogService->extract($pages);
        $seoSignals = $this->extractSeoSignals($pages);
        $technicalSignals = $this->extractTechnicalSignals($pages, $assets);
        $complianceSignals = $this->extractComplianceSignals($pages);
        $changeLog = $this->buildChangeLogEntries($pages);

        $this->persistEntities($profile, $pages, $content, $design, $assets, $seoSignals, $technicalSignals, $complianceSignals, $changeLog);
        $sectionCoverage = $this->buildSectionCoverage($content, $design, $assets, $seoSignals, $technicalSignals, $complianceSignals, $changeLog);

        $this->repository->updateProfileStatus(
            $profile,
            $pages === [] ? 'partial' : 'completed',
            now(),
            now()
        );

        $profile->forceFill([
            'pages_crawled' => count($pages),
            'assets_discovered' => count($assets['assets'] ?? []),
            'coverage_summary' => [
                'pages_indexed' => count($pages),
                'contacts_found' => count($content['contacts'] ?? []),
                'team_members_found' => count($content['team_members'] ?? []),
                'services_found' => count($content['services'] ?? []),
                'packages_found' => count($content['packages'] ?? []),
                'colors_found' => count($design['colors'] ?? []),
                'ui_components_found' => count($design['ui_components'] ?? []),
                'seo_signals_found' => count($seoSignals),
                'technical_signals_found' => count($technicalSignals),
                'compliance_signals_found' => count($complianceSignals),
                'change_log_entries' => count($changeLog),
                'section_coverage' => $sectionCoverage,
                'crawl_errors' => $crawlErrors,
                'crawl_telemetry' => $crawlTelemetry,
            ],
            'brand_voice_traits' => $this->buildBrandVoiceTraits((string) (($content['company_profile']['summary'] ?? '') ?: '')),
            'messaging_pillars' => $content['brand_profile']['messaging_pillars'] ?? [],
            'taglines' => $content['brand_profile']['taglines'] ?? [],
            'value_props' => $content['brand_profile']['value_props'] ?? [],
            'usp_statements' => $content['brand_profile']['usp_statements'] ?? [],
            'design_system_profile' => $design['design_system_profile'] ?? null,
            'content_architecture_profile' => [
                'service_count' => count($content['services'] ?? []),
                'package_count' => count($content['packages'] ?? []),
                'cta_count' => count($content['conversion_signals'] ?? []),
            ],
            'change_tracking_summary' => [
                'latest_snapshot_version' => 1,
                'entries' => count($changeLog),
            ],
            'profile_contract_version' => 'v2',
        ])->save();

        $profile->refresh();
        $storageSummary = [
            'profile_id' => $profile->profile_id,
            'stored_in_database' => true,
            'database_record_counts' => [
                'profiles' => 1,
                'pages' => $profile->pages()->count(),
                'assets' => $profile->assets()->count(),
                'contacts' => $profile->contacts()->count(),
                'team_members' => $profile->teamMembers()->count(),
                'services' => $profile->services()->count(),
                'packages' => $profile->packages()->count(),
                'navigation_maps' => $profile->navigationMaps()->count(),
                'seo_signals' => $profile->seoSignals()->count(),
                'conversion_signals' => $profile->conversionSignals()->count(),
                'technical_signals' => $profile->technicalSignals()->count(),
                'compliance_signals' => $profile->complianceSignals()->count(),
                'change_logs' => $profile->changeLogs()->count(),
            ],
        ];

        return [
            'profile' => $profile,
            'pages' => $pages,
            'content' => $content,
            'design' => $design,
            'assets' => $assets,
            'seo_signals' => $seoSignals,
            'technical_signals' => $technicalSignals,
            'compliance_signals' => $complianceSignals,
            'change_log' => $changeLog,
            'section_coverage' => $sectionCoverage,
            'crawl_errors' => $crawlErrors,
            'crawl_telemetry' => $crawlTelemetry,
            'storage_summary' => $storageSummary,
        ];
    }

    private function persistEntities(
        WebsiteIntelligenceProfile $profile,
        array $pages,
        array $content,
        array $design,
        array $assets,
        array $seoSignals,
        array $technicalSignals,
        array $complianceSignals,
        array $changeLog
    ): void
    {
        $pageIdByUrl = [];

        foreach ($pages as $page) {
            $pageModel = $this->repository->upsertPage($profile->id, [
                'page_url' => (string) ($page['url'] ?? ''),
                'url_path' => (string) (parse_url((string) ($page['url'] ?? ''), PHP_URL_PATH) ?: '/'),
                'page_title' => $page['title'] ?? null,
                'meta_description' => $page['meta_description'] ?? null,
                'h1_heading' => ($page['h1_headings'][0] ?? null),
                'page_type' => null,
                'crawl_depth' => (int) ($page['depth'] ?? 0),
                'is_primary_navigation' => ((int) ($page['depth'] ?? 0) <= 1),
                'design_tokens' => [
                    'colors' => $design['colors'] ?? [],
                    'font_families' => $design['font_families'] ?? [],
                ],
                'content_snapshot' => mb_substr(trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($page['html'] ?? '')))), 0, 4000),
                'source_url' => (string) ($page['url'] ?? ''),
                'selector_path' => null,
                'extraction_confidence' => 85,
                'extracted_at' => now(),
            ]);

            $pageIdByUrl[(string) ($page['url'] ?? '')] = $pageModel->id;
        }

        foreach (($assets['assets'] ?? []) as $asset) {
            $sourceUrl = (string) ($asset['source_url'] ?? '');
            $this->repository->upsertAsset($profile->id, array_merge($asset, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }

        foreach (($assets['navigation_map'] ?? []) as $navigationEntry) {
            $this->repository->storeNavigationMap($profile->id, array_merge($navigationEntry, [
                'extracted_at' => now(),
            ]));
        }

        foreach (($content['contacts'] ?? []) as $contact) {
            $this->repository->storeContact($profile->id, array_merge($contact, [
                'extracted_at' => now(),
            ]));
        }

        foreach (($content['team_members'] ?? []) as $teamMember) {
            $this->repository->storeTeamMember($profile->id, array_merge($teamMember, [
                'extracted_at' => now(),
            ]));
        }

        foreach (($content['services'] ?? []) as $service) {
            $this->repository->storeService($profile->id, array_merge($service, [
                'extracted_at' => now(),
            ]));
        }

        foreach (($content['packages'] ?? []) as $package) {
            $this->repository->storePackage($profile->id, array_merge($package, [
                'extracted_at' => now(),
            ]));
        }

        foreach (($content['conversion_signals'] ?? []) as $conversionSignal) {
            $sourceUrl = (string) ($conversionSignal['source_url'] ?? '');
            $this->repository->storeConversionSignal($profile->id, array_merge($conversionSignal, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }

        foreach ($seoSignals as $seoSignal) {
            $sourceUrl = (string) ($seoSignal['source_url'] ?? '');
            $this->repository->storeSeoSignal($profile->id, array_merge($seoSignal, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }

        foreach ($technicalSignals as $technicalSignal) {
            $sourceUrl = (string) ($technicalSignal['source_url'] ?? '');
            $this->repository->storeTechnicalSignal($profile->id, array_merge($technicalSignal, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }

        foreach ($complianceSignals as $complianceSignal) {
            $sourceUrl = (string) ($complianceSignal['source_url'] ?? '');
            $this->repository->storeComplianceSignal($profile->id, array_merge($complianceSignal, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }

        foreach ($changeLog as $changeEntry) {
            $sourceUrl = (string) ($changeEntry['source_url'] ?? '');
            $this->repository->storeChangeLog($profile->id, array_merge($changeEntry, [
                'website_intelligence_page_id' => $pageIdByUrl[$sourceUrl] ?? null,
                'extracted_at' => now(),
            ]));
        }
    }

    private function extractSeoSignals(array $pages): array
    {
        $signals = [];

        foreach ($pages as $page) {
            $url = (string) ($page['url'] ?? '');
            $html = (string) ($page['html'] ?? '');
            $title = (string) ($page['title'] ?? '');
            $metaDescription = (string) ($page['meta_description'] ?? '');
            $canonical = (string) ($page['canonical'] ?? '');
            $robots = (string) ($page['robots'] ?? '');

            if ($title !== '') {
                $signals[] = $this->buildSignal('title_tag', 'title', $title, $url, false, null, 85);
            }

            if ($metaDescription !== '') {
                $signals[] = $this->buildSignal('meta_description', 'description', $metaDescription, $url, false, null, 85);
            }

            if ($canonical !== '') {
                $signals[] = $this->buildSignal('canonical', 'canonical', $canonical, $url, false, null, 85);
            }

            if ($robots !== '') {
                $signals[] = $this->buildSignal('robots', 'robots', $robots, $url, false, null, 75);
            }

            if (preg_match('/<script[^>]+application\/ld\+json/i', $html) === 1) {
                $signals[] = $this->buildSignal('schema_org', 'json_ld', 'schema detected', $url, false, null, 70);
            }
        }

        return $signals;
    }

    private function extractTechnicalSignals(array $pages, array $assets): array
    {
        $signals = [];

        foreach ($pages as $page) {
            $url = (string) ($page['url'] ?? '');
            $html = (string) ($page['html'] ?? '');

            if (preg_match('/wp-content|wordpress/i', $html) === 1) {
                $signals[] = $this->buildSignal('tech_stack', 'cms', 'wordpress', $url, false, null, 70);
            }

            if (preg_match('/<img(?![^>]*alt=)/i', $html) === 1) {
                $signals[] = $this->buildSignal('accessibility', 'missing_alt', 'image missing alt text', $url, true, 'medium', 60);
            }

            if (preg_match('/<form\b/i', $html) === 1 && preg_match('/<label\b/i', $html) !== 1) {
                $signals[] = $this->buildSignal('accessibility', 'missing_form_labels', 'form labels may be missing', $url, true, 'medium', 40);
            }
        }

        foreach (($assets['assets'] ?? []) as $asset) {
            $assetUrl = (string) ($asset['asset_url'] ?? '');
            if (preg_match('/\.(bmp|tiff)$/i', $assetUrl) === 1) {
                $signals[] = $this->buildSignal('performance', 'legacy_image_format', $assetUrl, (string) ($asset['source_url'] ?? ''), true, 'low', 50);
            }
        }

        return $signals;
    }

    private function extractComplianceSignals(array $pages): array
    {
        $signals = [];
        $combinedHtml = '';

        foreach ($pages as $page) {
            $url = (string) ($page['url'] ?? '');
            $html = strtolower((string) ($page['html'] ?? ''));
            $combinedHtml .= ' ' . $html;

            if (str_contains($html, 'privacy policy')) {
                $signals[] = $this->buildComplianceSignal('privacy_policy', 'privacy_policy', 'present', $url, true, 85);
            }

            if (str_contains($html, 'terms and conditions') || str_contains($html, 'terms of service')) {
                $signals[] = $this->buildComplianceSignal('terms', 'terms_of_service', 'present', $url, true, 85);
            }

            if (str_contains($html, 'cookie')) {
                $signals[] = $this->buildComplianceSignal('cookie_policy', 'cookie', 'present', $url, true, 70);
            }
        }

        if (! str_contains($combinedHtml, 'privacy policy')) {
            $signals[] = $this->buildComplianceSignal('privacy_policy', 'privacy_policy', 'missing', (string) ($pages[0]['url'] ?? ''), false, 50);
        }

        return $signals;
    }

    private function buildChangeLogEntries(array $pages): array
    {
        $entries = [];
        foreach ($pages as $page) {
            $url = (string) ($page['url'] ?? '');
            $snapshot = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($page['html'] ?? ''))));
            if ($snapshot === '') {
                continue;
            }

            $entries[] = [
                'change_type' => 'snapshot_captured',
                'change_severity' => 'low',
                'content_hash' => hash('sha256', $snapshot),
                'change_payload' => ['snapshot_length' => mb_strlen($snapshot)],
                'snapshot_version' => 1,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
                'source_url' => $url,
                'extraction_confidence' => 85,
            ];
        }

        return $entries;
    }

    private function buildSectionCoverage(array $content, array $design, array $assets, array $seoSignals, array $technicalSignals, array $complianceSignals, array $changeLog): array
    {
        return [
            'brand' => $this->coverageStatus(count($content['brand_profile']['taglines'] ?? []) + count($content['brand_profile']['value_props'] ?? [])),
            'design' => $this->coverageStatus(count($design['colors'] ?? []) + count($design['ui_components'] ?? [])),
            'assets' => $this->coverageStatus(count($assets['assets'] ?? [])),
            'navigation' => $this->coverageStatus(count($assets['navigation_map'] ?? [])),
            'seo' => $this->coverageStatus(count($seoSignals)),
            'conversion' => $this->coverageStatus(count($content['conversion_signals'] ?? [])),
            'technical' => $this->coverageStatus(count($technicalSignals)),
            'compliance' => $this->coverageStatus(count($complianceSignals)),
            'change_tracking' => $this->coverageStatus(count($changeLog)),
        ];
    }

    private function coverageStatus(int $count): string
    {
        if ($count >= 3) {
            return 'complete';
        }

        if ($count >= 1) {
            return 'partial';
        }

        return 'missing';
    }

    private function buildBrandVoiceTraits(string $companySummary): array
    {
        $traits = [];
        $map = [
            'trustworthy' => ['trust', 'reliable', 'credible'],
            'professional' => ['professional', 'expert', 'specialist'],
            'friendly' => ['friendly', 'helpful', 'approachable'],
            'premium' => ['premium', 'luxury', 'high-end'],
            'results-driven' => ['results', 'growth', 'performance'],
        ];

        foreach ($map as $trait => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains(strtolower($companySummary), $keyword)) {
                    $traits[] = $trait;
                    break;
                }
            }
        }

        return $traits;
    }

    private function buildSignal(string $type, string $key, string $value, string $sourceUrl, bool $isIssue, ?string $severity, int $confidence): array
    {
        return [
            'signal_type' => $type,
            'signal_key' => $key,
            'signal_value' => $value,
            'signal_payload' => [],
            'is_issue' => $isIssue,
            'issue_severity' => $severity,
            'source_url' => $sourceUrl,
            'selector_path' => null,
            'extraction_confidence' => $confidence,
        ];
    }

    private function buildComplianceSignal(string $type, string $key, string $value, string $sourceUrl, bool $isPresent, int $confidence): array
    {
        return [
            'signal_type' => $type,
            'signal_key' => $key,
            'signal_value' => $value,
            'signal_payload' => [],
            'is_present' => $isPresent,
            'source_url' => $sourceUrl,
            'selector_path' => null,
            'extraction_confidence' => $confidence,
        ];
    }
}
