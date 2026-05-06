<?php

namespace App\Agents;

use App\Services\WebsiteIntelligence\WebsiteIntelligenceIngestionService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;
use Stringable;

class BriefAgent implements Agent, Conversational, HasStructuredOutput, HasTools
{
    use Promptable;

    /**
     * Use Anthropic provider for Stage 1 brief generation.
     */
    public function provider(): string
    {
        return 'anthropic';
    }

    /**
     * Get the instructions that the agent should follow.
     */
    public function instructions(): Stringable|string
    {
        return <<<'PROMPT'
You are ForgeAI's expert Discovery Agent.
Your task is to transform client intake data and optional transcript notes into a concise, production-ready project brief.

Rules:
- Return only structured data that fits the provided schema.
- Be specific and useful for downstream n8n/Notion automation.
- Never include markdown formatting, code blocks, or commentary.
- Keep all wording professional and concise.
- Infer sensible defaults when fields are missing, but do not invent niche business facts.
- Ensure the sitemap_mermaid is valid Mermaid flowchart syntax.
- suggested_package must be exactly one of (Fluxora unified pricing model labels, AUD ex GST monthly):
  - Unified Smooth Decreasing Plan
  - Custom
- When intake includes selected_plan "Unified Smooth Decreasing Plan" or the engagement is a new Fluxora client, suggested_package should be Unified Smooth Decreasing Plan unless transcript explicitly states a custom commercial arrangement.
- timeline_estimate must be a short range like "10-14 days".
- If website audit context is provided, include actionable findings in existing_website_audit.
- For existing_website_audit, include concrete sourced evidence from the reviewed website:
  - cite page title/meta/headings when available
  - quote short on-page text snippets that support each major finding
  - distinguish observed facts from recommendations
PROMPT;
    }

    /**
     * Run the brief generator against intake data.
     */
    public function run(array $intake, ?callable $progressCallback = null): array
    {
        $websiteAuditContext = $this->fetchWebsiteAuditContext($intake['website_url'] ?? null, $progressCallback);
        $promptPayload = [
            'intake' => $intake,
            'website_audit_context' => $websiteAuditContext,
        ];
        $prompt = "Generate a structured discovery brief from this payload:\n\n"
            . json_encode($promptPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $result = $this->prompt($prompt, provider: $this->provider())->toArray();
        $result['website_intelligence_feedback'] = $this->buildWebsiteIntelligenceFeedback($websiteAuditContext);

        return $result;
    }

    private function fetchWebsiteAuditContext(mixed $url, ?callable $progressCallback = null): ?array
    {
        if (! is_string($url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        try {
            $ingestionService = app(WebsiteIntelligenceIngestionService::class);
            $ingestionResult = $ingestionService->ingest($url, [
                'on_progress' => $progressCallback,
            ]);

            if (! is_array($ingestionResult)) {
                return [
                    'url' => $url,
                    'status' => null,
                    'content_excerpt' => null,
                    'note' => 'Website ingestion returned no data.',
                ];
            }

            $pages = is_array($ingestionResult['pages'] ?? null) ? $ingestionResult['pages'] : [];
            $firstPage = $pages[0] ?? [];
            $firstHtml = (string) ($firstPage['html'] ?? '');
            $normalizedText = trim((string) preg_replace('/\s+/', ' ', strip_tags($firstHtml)));
            $evidenceSnippets = $this->extractEvidenceSnippets($normalizedText, 5, 180);
            $content = is_array($ingestionResult['content'] ?? null) ? $ingestionResult['content'] : [];
            $design = is_array($ingestionResult['design'] ?? null) ? $ingestionResult['design'] : [];
            $assets = is_array($ingestionResult['assets'] ?? null) ? $ingestionResult['assets'] : [];
            $crawlErrors = is_array($ingestionResult['crawl_errors'] ?? null) ? $ingestionResult['crawl_errors'] : [];
            $storageSummary = is_array($ingestionResult['storage_summary'] ?? null) ? $ingestionResult['storage_summary'] : [];
            $sectionCoverage = is_array($ingestionResult['section_coverage'] ?? null) ? $ingestionResult['section_coverage'] : [];
            $crawlTelemetry = is_array($ingestionResult['crawl_telemetry'] ?? null) ? $ingestionResult['crawl_telemetry'] : [];

            return [
                'url' => $url,
                'status' => $pages === [] ? null : 200,
                'page_title' => $firstPage['title'] ?? null,
                'meta_description' => $firstPage['meta_description'] ?? null,
                'h1_headings' => $firstPage['h1_headings'] ?? [],
                'h2_headings' => $this->extractTagTextValues($firstHtml, 'h2', 6),
                'evidence_snippets' => $evidenceSnippets,
                'content_excerpt' => $normalizedText !== '' ? mb_substr($normalizedText, 0, 4000) : null,
                'design_summary' => [
                    'colors' => $design['colors'] ?? [],
                    'font_families' => $design['font_families'] ?? [],
                    'ui_components' => $design['ui_components'] ?? [],
                ],
                'business_summary' => [
                    'company_profile' => $content['company_profile'] ?? [],
                    'contacts_found' => count($content['contacts'] ?? []),
                    'team_members_found' => count($content['team_members'] ?? []),
                    'services_found' => count($content['services'] ?? []),
                    'packages_found' => count($content['packages'] ?? []),
                ],
                'asset_summary' => [
                    'assets_found' => count($assets['assets'] ?? []),
                    'link_map_entries' => count($assets['link_map'] ?? []),
                    'logo_candidates' => count(array_filter($assets['assets'] ?? [], fn (array $asset): bool => (bool) ($asset['is_logo'] ?? false))),
                ],
                'storage_summary' => $storageSummary,
                'section_coverage' => $sectionCoverage,
                'crawl_telemetry' => $crawlTelemetry,
                'crawl_errors' => $crawlErrors,
                'note' => $pages === []
                    ? 'Website ingestion completed with partial data only.'
                    : 'Website intelligence profile captured and persisted for audit context.',
            ];
        } catch (\Throwable $e) {
            return [
                'url' => $url,
                'status' => null,
                'content_excerpt' => null,
                'note' => 'Website fetch failed: ' . $e->getMessage(),
            ];
        }
    }

    private function buildWebsiteIntelligenceFeedback(?array $websiteAuditContext): array
    {
        if (! is_array($websiteAuditContext)) {
            return [
                'enabled' => false,
                'ingestion_attempted' => false,
                'stored_in_database' => false,
                'note' => 'No valid website URL supplied for ingestion.',
            ];
        }

        $businessSummary = is_array($websiteAuditContext['business_summary'] ?? null) ? $websiteAuditContext['business_summary'] : [];
        $assetSummary = is_array($websiteAuditContext['asset_summary'] ?? null) ? $websiteAuditContext['asset_summary'] : [];
        $designSummary = is_array($websiteAuditContext['design_summary'] ?? null) ? $websiteAuditContext['design_summary'] : [];
        $storageSummary = is_array($websiteAuditContext['storage_summary'] ?? null) ? $websiteAuditContext['storage_summary'] : [];
        $recordCounts = is_array($storageSummary['database_record_counts'] ?? null) ? $storageSummary['database_record_counts'] : [];
        $crawlErrors = is_array($websiteAuditContext['crawl_errors'] ?? null) ? $websiteAuditContext['crawl_errors'] : [];
        $sectionCoverage = is_array($websiteAuditContext['section_coverage'] ?? null) ? $websiteAuditContext['section_coverage'] : [];
        $crawlTelemetry = is_array($websiteAuditContext['crawl_telemetry'] ?? null) ? $websiteAuditContext['crawl_telemetry'] : [];

        return [
            'enabled' => true,
            'ingestion_attempted' => true,
            'stored_in_database' => (bool) ($storageSummary['stored_in_database'] ?? false),
            'profile_id' => $storageSummary['profile_id'] ?? null,
            'source_url' => $websiteAuditContext['url'] ?? null,
            'crawl_status' => ($websiteAuditContext['status'] ?? null) === 200 ? 'completed' : 'partial',
            'crawl_errors' => $crawlErrors,
            'crawl_telemetry' => $crawlTelemetry,
            'discovered_counts' => [
                'contacts' => (int) ($businessSummary['contacts_found'] ?? 0),
                'team_members' => (int) ($businessSummary['team_members_found'] ?? 0),
                'services' => (int) ($businessSummary['services_found'] ?? 0),
                'packages' => (int) ($businessSummary['packages_found'] ?? 0),
                'assets' => (int) ($assetSummary['assets_found'] ?? 0),
                'links' => (int) ($assetSummary['link_map_entries'] ?? 0),
                'logo_candidates' => (int) ($assetSummary['logo_candidates'] ?? 0),
                'colors' => is_array($designSummary['colors'] ?? null) ? count($designSummary['colors']) : 0,
                'font_families' => is_array($designSummary['font_families'] ?? null) ? count($designSummary['font_families']) : 0,
                'ui_components' => is_array($designSummary['ui_components'] ?? null) ? count($designSummary['ui_components']) : 0,
            ],
            'database_record_counts' => [
                'profiles' => (int) ($recordCounts['profiles'] ?? 0),
                'pages' => (int) ($recordCounts['pages'] ?? 0),
                'assets' => (int) ($recordCounts['assets'] ?? 0),
                'contacts' => (int) ($recordCounts['contacts'] ?? 0),
                'team_members' => (int) ($recordCounts['team_members'] ?? 0),
                'services' => (int) ($recordCounts['services'] ?? 0),
                'packages' => (int) ($recordCounts['packages'] ?? 0),
                'navigation_maps' => (int) ($recordCounts['navigation_maps'] ?? 0),
                'seo_signals' => (int) ($recordCounts['seo_signals'] ?? 0),
                'conversion_signals' => (int) ($recordCounts['conversion_signals'] ?? 0),
                'technical_signals' => (int) ($recordCounts['technical_signals'] ?? 0),
                'compliance_signals' => (int) ($recordCounts['compliance_signals'] ?? 0),
                'change_logs' => (int) ($recordCounts['change_logs'] ?? 0),
            ],
            'section_coverage' => $sectionCoverage,
            'note' => $websiteAuditContext['note'] ?? 'Website intelligence ingestion completed.',
        ];
    }

    private function extractPageTitle(string $html): ?string
    {
        if (! preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $matches)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/', ' ', strip_tags($matches[1])));

        return $value !== '' ? $value : null;
    }

    private function extractMetaDescription(string $html): ?string
    {
        if (! preg_match('/<meta[^>]+name=["\']description["\'][^>]*content=["\'](.*?)["\'][^>]*>/is', $html, $matches)
            && ! preg_match('/<meta[^>]+content=["\'](.*?)["\'][^>]*name=["\']description["\'][^>]*>/is', $html, $matches)) {
            return null;
        }

        $value = trim((string) preg_replace('/\s+/', ' ', strip_tags($matches[1])));

        return $value !== '' ? $value : null;
    }

    private function extractTagTextValues(string $html, string $tag, int $maxItems): array
    {
        $pattern = '/<' . preg_quote($tag, '/') . '[^>]*>(.*?)<\/' . preg_quote($tag, '/') . '>/is';
        preg_match_all($pattern, $html, $matches);

        $results = [];

        foreach ($matches[1] ?? [] as $rawValue) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $rawValue)));

            if ($normalized !== '') {
                $results[] = $normalized;
            }

            if (count($results) >= $maxItems) {
                break;
            }
        }

        return $results;
    }

    private function extractEvidenceSnippets(string $normalizedText, int $maxItems, int $maxLength): array
    {
        if ($normalizedText === '') {
            return [];
        }

        $sentences = preg_split('/(?<=[.!?])\s+/', $normalizedText) ?: [];
        $snippets = [];

        foreach ($sentences as $sentence) {
            $trimmed = trim($sentence);

            if ($trimmed === '') {
                continue;
            }

            $snippets[] = mb_substr($trimmed, 0, $maxLength);

            if (count($snippets) >= $maxItems) {
                break;
            }
        }

        return $snippets;
    }

    /**
     * Get the list of messages comprising the conversation so far.
     *
     * @return Message[]
     */
    public function messages(): iterable
    {
        return [];
    }

    /**
     * Get the tools available to the agent.
     *
     * @return Tool[]
     */
    public function tools(): iterable
    {
        return [];
    }

    /**
     * Get the agent's structured output schema definition.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'project_name' => $schema->string()->required(),
            'business_overview' => $schema->string()->required(),
            'primary_goals' => $schema->array($schema->string())->required(),
            'target_audience' => $schema->string()->required(),
            'key_pages' => $schema->array($schema->string())->required(),
            'sitemap_mermaid' => $schema->string()->required(),
            'branding_notes' => $schema->string()->required(),
            'existing_website_audit' => $schema->string()->required(),
            'technical_requirements' => $schema->array($schema->string())->required(),
            'suggested_package' => $schema->string()->required(),
            'timeline_estimate' => $schema->string()->required(),
            'ai_features_recommended' => $schema->array($schema->string())->required(),
        ];
    }
}
