<?php

namespace App\Http\Controllers\Api;

use App\Models\WebsiteIntelligenceProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class WebsiteIntelligenceController extends Controller
{
    private const DEFAULT_SECTIONS = [
        'company', 'brand', 'design', 'assets', 'contacts', 'team', 'services', 'packages',
        'pages', 'links', 'navigation', 'seo', 'conversion', 'technical', 'compliance', 'change_tracking',
    ];

    private const PROFILE_SECTIONS = [
        'full' => self::DEFAULT_SECTIONS,
        'design_rebuild' => ['company', 'brand', 'design', 'assets', 'pages', 'navigation', 'links'],
        'seo_rebuild' => ['company', 'pages', 'seo', 'navigation', 'technical', 'links'],
        'conversion_rebuild' => ['company', 'brand', 'conversion', 'services', 'packages', 'contacts', 'pages'],
        'technical_remediation' => ['technical', 'compliance', 'pages', 'assets', 'seo'],
    ];

    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'source_domain' => ['nullable', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $limit = (int) ($validated['limit'] ?? 20);
        $sourceDomain = isset($validated['source_domain']) ? trim((string) $validated['source_domain']) : null;

        $query = WebsiteIntelligenceProfile::query()->latest();
        if (is_string($sourceDomain) && $sourceDomain !== '') {
            $query->where('source_domain', $sourceDomain);
        }

        $profiles = $query
            ->limit($limit)
            ->get([
                'profile_id',
                'source_url',
                'source_domain',
                'project_name',
                'crawl_status',
                'pages_crawled',
                'assets_discovered',
                'coverage_summary',
                'crawled_at',
                'extracted_at',
                'created_at',
            ]);

        return response()->json([
            'count' => $profiles->count(),
            'profiles' => $profiles,
        ]);
    }

    public function show(string $profileId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'sections' => ['nullable', 'array'],
            'sections.*' => ['string', 'in:company,brand,design,assets,contacts,team,services,packages,pages,links,navigation,seo,conversion,technical,compliance,change_tracking'],
            'payload_profile' => ['nullable', 'string', 'in:full,design_rebuild,seo_rebuild,conversion_rebuild,technical_remediation'],
            'include_readiness' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $profile = WebsiteIntelligenceProfile::query()
            ->where('profile_id', $profileId)
            ->with(['pages', 'assets', 'contacts', 'teamMembers', 'services', 'packages', 'navigationMaps', 'seoSignals', 'conversionSignals', 'technicalSignals', 'complianceSignals', 'changeLogs'])
            ->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Website intelligence profile not found.',
            ], 404);
        }

        $validated = $validator->validated();
        $payloadProfile = (string) ($validated['payload_profile'] ?? 'full');
        $profileSections = self::PROFILE_SECTIONS[$payloadProfile] ?? self::PROFILE_SECTIONS['full'];
        $sections = $validated['sections'] ?? null;
        $resolvedSections = is_array($sections) && $sections !== [] ? $sections : $profileSections;
        $responsePayload = $this->buildNormalizedPayload($profile->toArray(), $resolvedSections);
        $includeReadiness = filter_var($validated['include_readiness'] ?? true, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($includeReadiness === null) {
            $includeReadiness = true;
        }

        $response = [
            'profile_id' => $profile->profile_id,
            'source_url' => $profile->source_url,
            'source_domain' => $profile->source_domain,
            'crawl_status' => $profile->crawl_status,
            'profile_contract_version' => $profile->profile_contract_version,
            'payload_profile' => $payloadProfile,
            'normalized_payload' => $responsePayload,
        ];

        if ($includeReadiness) {
            $response['readiness'] = $this->buildReadinessReport($profile->toArray(), $resolvedSections);
        }

        return response()->json($response);
    }

    public function delta(string $profileId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'from_snapshot' => ['nullable', 'integer', 'min:1'],
            'to_snapshot' => ['nullable', 'integer', 'min:1'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $profile = WebsiteIntelligenceProfile::query()
            ->where('profile_id', $profileId)
            ->with(['changeLogs'])
            ->first();

        if (! $profile) {
            return response()->json([
                'message' => 'Website intelligence profile not found.',
            ], 404);
        }

        $validated = $validator->validated();
        $changeLogs = collect($profile->changeLogs);
        $maxSnapshot = (int) ($changeLogs->max('snapshot_version') ?? 1);
        $fromSnapshot = (int) ($validated['from_snapshot'] ?? max(1, $maxSnapshot - 1));
        $toSnapshot = (int) ($validated['to_snapshot'] ?? $maxSnapshot);
        $limit = (int) ($validated['limit'] ?? 200);

        if ($fromSnapshot > $toSnapshot) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => [
                    'from_snapshot' => ['from_snapshot must be less than or equal to to_snapshot.'],
                ],
            ], 422);
        }

        $entries = $changeLogs
            ->filter(fn ($entry): bool => (int) $entry->snapshot_version >= $fromSnapshot && (int) $entry->snapshot_version <= $toSnapshot)
            ->sortByDesc('snapshot_version')
            ->take($limit)
            ->values()
            ->map(fn ($entry): array => [
                'change_type' => $entry->change_type,
                'change_severity' => $entry->change_severity,
                'snapshot_version' => $entry->snapshot_version,
                'content_hash' => $entry->content_hash,
                'source_url' => $entry->source_url,
                'first_seen_at' => $entry->first_seen_at,
                'last_seen_at' => $entry->last_seen_at,
                'change_payload' => $entry->change_payload,
                'extraction_confidence' => $entry->extraction_confidence,
            ]);

        return response()->json([
            'profile_id' => $profile->profile_id,
            'from_snapshot' => $fromSnapshot,
            'to_snapshot' => $toSnapshot,
            'count' => $entries->count(),
            'changes' => $entries,
        ]);
    }

    private function buildNormalizedPayload(array $profile, ?array $sections): array
    {
        $requestedSections = is_array($sections) && $sections !== [] ? $sections : self::DEFAULT_SECTIONS;
        $requested = array_fill_keys($requestedSections, true);

        $pages = is_array($profile['pages'] ?? null) ? $profile['pages'] : [];
        $assets = is_array($profile['assets'] ?? null) ? $profile['assets'] : [];
        $contacts = is_array($profile['contacts'] ?? null) ? $profile['contacts'] : [];
        $team = is_array($profile['team_members'] ?? null) ? $profile['team_members'] : [];
        $services = is_array($profile['services'] ?? null) ? $profile['services'] : [];
        $packages = is_array($profile['packages'] ?? null) ? $profile['packages'] : [];
        $navigationMaps = is_array($profile['navigation_maps'] ?? null) ? $profile['navigation_maps'] : [];
        $seoSignals = is_array($profile['seo_signals'] ?? null) ? $profile['seo_signals'] : [];
        $conversionSignals = is_array($profile['conversion_signals'] ?? null) ? $profile['conversion_signals'] : [];
        $technicalSignals = is_array($profile['technical_signals'] ?? null) ? $profile['technical_signals'] : [];
        $complianceSignals = is_array($profile['compliance_signals'] ?? null) ? $profile['compliance_signals'] : [];
        $changeLogs = is_array($profile['change_logs'] ?? null) ? $profile['change_logs'] : [];
        $coverageSummary = is_array($profile['coverage_summary'] ?? null) ? $profile['coverage_summary'] : [];

        $payload = [];

        if (isset($requested['company'])) {
            $payload['company'] = [
                'project_name' => $profile['project_name'] ?? null,
                'source_domain' => $profile['source_domain'] ?? null,
                'coverage_summary' => $coverageSummary,
                'profile_contract_version' => $profile['profile_contract_version'] ?? 'v1',
            ];
        }

        if (isset($requested['brand'])) {
            $payload['brand'] = [
                'brand_voice_traits' => $profile['brand_voice_traits'] ?? [],
                'messaging_pillars' => $profile['messaging_pillars'] ?? [],
                'taglines' => $profile['taglines'] ?? [],
                'value_props' => $profile['value_props'] ?? [],
                'usp_statements' => $profile['usp_statements'] ?? [],
            ];
        }

        if (isset($requested['design'])) {
            $payload['design'] = [
                'colors' => $this->extractColorsFromPages($pages),
                'typography' => [
                    'font_families' => [],
                ],
                'ui_components' => $this->inferUiComponentsFromPages($pages),
                'design_system_profile' => $profile['design_system_profile'] ?? [],
            ];
        }

        if (isset($requested['assets'])) {
            $payload['assets'] = array_map(fn (array $asset): array => [
                'asset_url' => $asset['asset_url'] ?? null,
                'asset_type' => $asset['asset_type'] ?? null,
                'is_logo' => (bool) ($asset['is_logo'] ?? false),
                'usage_context' => $asset['usage_context'] ?? null,
                'source_url' => $asset['source_url'] ?? null,
                'selector_path' => $asset['selector_path'] ?? null,
                'extraction_confidence' => $asset['extraction_confidence'] ?? null,
                'extracted_at' => $asset['extracted_at'] ?? null,
            ], $assets);
        }

        if (isset($requested['contacts'])) {
            $payload['contacts'] = array_map(fn (array $contact): array => [
                'contact_type' => $contact['contact_type'] ?? null,
                'contact_label' => $contact['contact_label'] ?? null,
                'contact_value' => $contact['contact_value'] ?? null,
                'normalized_value' => $contact['normalized_value'] ?? null,
                'source_url' => $contact['source_url'] ?? null,
                'selector_path' => $contact['selector_path'] ?? null,
                'extraction_confidence' => $contact['extraction_confidence'] ?? null,
                'extracted_at' => $contact['extracted_at'] ?? null,
            ], $contacts);
        }

        if (isset($requested['team'])) {
            $payload['team'] = $team;
        }

        if (isset($requested['services'])) {
            $payload['services'] = $services;
        }

        if (isset($requested['packages'])) {
            $payload['packages'] = $packages;
        }

        if (isset($requested['pages'])) {
            $payload['pages'] = array_map(fn (array $page): array => [
                'page_url' => $page['page_url'] ?? null,
                'page_title' => $page['page_title'] ?? null,
                'meta_description' => $page['meta_description'] ?? null,
                'h1_heading' => $page['h1_heading'] ?? null,
                'crawl_depth' => $page['crawl_depth'] ?? null,
                'source_url' => $page['source_url'] ?? null,
                'extraction_confidence' => $page['extraction_confidence'] ?? null,
                'extracted_at' => $page['extracted_at'] ?? null,
            ], $pages);
        }

        if (isset($requested['links'])) {
            $payload['links'] = [
                'internal_external_map' => $coverageSummary['link_map'] ?? [],
            ];
        }

        if (isset($requested['navigation'])) {
            $payload['navigation'] = $navigationMaps;
        }

        if (isset($requested['seo'])) {
            $payload['seo'] = $seoSignals;
        }

        if (isset($requested['conversion'])) {
            $payload['conversion'] = $conversionSignals;
        }

        if (isset($requested['technical'])) {
            $payload['technical'] = $technicalSignals;
        }

        if (isset($requested['compliance'])) {
            $payload['compliance'] = $complianceSignals;
        }

        if (isset($requested['change_tracking'])) {
            $payload['change_tracking'] = [
                'summary' => $profile['change_tracking_summary'] ?? [],
                'latest_changes' => array_slice($changeLogs, 0, 50),
            ];
        }

        return $payload;
    }

    private function buildReadinessReport(array $profile, array $resolvedSections): array
    {
        $coverage = is_array($profile['coverage_summary']['section_coverage'] ?? null)
            ? $profile['coverage_summary']['section_coverage']
            : [];

        $statusToScore = [
            'complete' => 100,
            'partial' => 60,
            'missing' => 0,
        ];

        $criticalGates = [
            'brand_context' => ['brand', 'company'],
            'seo_completeness' => ['seo', 'pages'],
            'conversion_completeness' => ['conversion', 'services', 'packages'],
            'provenance_confidence' => ['technical', 'compliance', 'navigation'],
        ];

        $gates = [];
        foreach ($criticalGates as $gate => $sections) {
            $scores = [];
            foreach ($sections as $section) {
                if (! in_array($section, $resolvedSections, true)) {
                    continue;
                }
                $sectionStatus = (string) ($coverage[$section] ?? 'missing');
                $scores[] = $statusToScore[$sectionStatus] ?? 0;
            }

            $avg = $scores === [] ? 0 : (int) round(array_sum($scores) / count($scores));
            $gates[$gate] = [
                'score' => $avg,
                'passed' => $avg >= 60,
            ];
        }

        $overallScore = $gates === [] ? 0 : (int) round(array_sum(array_column($gates, 'score')) / count($gates));

        return [
            'overall_score' => $overallScore,
            'ready_for_rebuild' => $overallScore >= 65 && collect($gates)->every(fn (array $gate): bool => $gate['passed']),
            'gates' => $gates,
            'section_coverage' => $coverage,
        ];
    }

    private function extractColorsFromPages(array $pages): array
    {
        $colors = [];

        foreach ($pages as $page) {
            $snapshot = (string) ($page['content_snapshot'] ?? '');
            preg_match_all('/#(?:[A-Fa-f0-9]{3}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})\b/', $snapshot, $matches);
            foreach ($matches[0] ?? [] as $color) {
                $colors[] = strtoupper($color);
            }
        }

        return array_values(array_unique($colors));
    }

    private function inferUiComponentsFromPages(array $pages): array
    {
        $components = [];
        foreach ($pages as $page) {
            $snapshot = strtolower((string) ($page['content_snapshot'] ?? ''));
            foreach (['hero', 'testimonial', 'pricing', 'form', 'footer', 'navigation'] as $component) {
                if (str_contains($snapshot, $component)) {
                    $components[] = $component;
                }
            }
        }

        return array_values(array_unique($components));
    }
}
