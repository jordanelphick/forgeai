<?php

namespace App\Services\Brief;

use App\Agents\BriefAgent;

class BriefGenerationService
{
    private const MAX_GENERATION_ATTEMPTS = 2;
    private const RETRY_DELAY_MICROSECONDS = 500000;
    /**
     * Fluxora unified pricing model labels. Must stay aligned with resources/views/pricing.blade.php.
     */
    private const FLUXORA_SUGGESTED_PACKAGES = ['Unified Smooth Decreasing Plan', 'Custom'];

    private const LEGACY_SUGGESTED_PACKAGE_ALIASES = [
        'Starter AI Launch' => 'Unified Smooth Decreasing Plan',
        'Growth AI Package' => 'Unified Smooth Decreasing Plan',
        'Launch' => 'Unified Smooth Decreasing Plan',
        'Growth' => 'Unified Smooth Decreasing Plan',
        'Scale' => 'Unified Smooth Decreasing Plan',
        'Legacy' => 'Unified Smooth Decreasing Plan',
    ];

    private const REQUIRED_BRIEF_KEYS = [
        'project_name',
        'business_overview',
        'primary_goals',
        'target_audience',
        'key_pages',
        'sitemap_mermaid',
        'branding_notes',
        'existing_website_audit',
        'technical_requirements',
        'suggested_package',
        'timeline_estimate',
        'ai_features_recommended',
    ];

    public function generate(array $input, string $submissionId, ?callable $progressCallback = null): array
    {
        $lastExceptionMessage = null;

        for ($attempt = 1; $attempt <= self::MAX_GENERATION_ATTEMPTS; $attempt++) {
            try {
                $agent = new BriefAgent();
                $result = $agent->run($input, $progressCallback);

                return $this->normalizeBriefResult($result, $input, $submissionId);
            } catch (\Throwable $e) {
                $lastExceptionMessage = $e->getMessage();

                \Log::error('BriefAgent Error: ' . $e->getMessage(), [
                    'submission_id' => $submissionId,
                    'payload' => $input,
                    'attempt' => $attempt,
                    'max_attempts' => self::MAX_GENERATION_ATTEMPTS,
                ]);

                $shouldRetry = $attempt < self::MAX_GENERATION_ATTEMPTS
                    && $this->isTimeoutException($e);

                if ($shouldRetry) {
                    usleep(self::RETRY_DELAY_MICROSECONDS);
                    continue;
                }

                break;
            }
        }

        return $this->fallbackBrief($input, (string) $lastExceptionMessage, $submissionId);
    }

    private function normalizeBriefResult(array $result, array $input, string $submissionId): array
    {
        $normalized = [];

        foreach (self::REQUIRED_BRIEF_KEYS as $key) {
            if (! array_key_exists($key, $result)) {
                return $this->fallbackBrief(
                    $input,
                    "AI output missing required key: {$key}",
                    $submissionId
                );
            }

            $normalized[$key] = $result[$key];
        }

        $normalized['primary_goals'] = $this->normalizeStringArray($normalized['primary_goals']);
        $normalized['key_pages'] = $this->normalizeStringArray($normalized['key_pages']);
        $normalized['technical_requirements'] = $this->normalizeStringArray($normalized['technical_requirements']);
        $normalized['ai_features_recommended'] = $this->normalizeStringArray($normalized['ai_features_recommended']);

        if ($normalized['primary_goals'] === [] ||
            $normalized['key_pages'] === [] ||
            $normalized['technical_requirements'] === [] ||
            $normalized['ai_features_recommended'] === []) {
            return $this->fallbackBrief(
                $input,
                'AI output included invalid array values for required list fields.',
                $submissionId
            );
        }

        foreach ([
            'project_name',
            'business_overview',
            'target_audience',
            'sitemap_mermaid',
            'branding_notes',
            'existing_website_audit',
            'suggested_package',
            'timeline_estimate',
        ] as $stringKey) {
            $normalized[$stringKey] = trim((string) $normalized[$stringKey]);
        }

        $normalized['suggested_package'] = $this->normalizeFluxoraSuggestedPackage((string) $normalized['suggested_package']);

        if ($normalized['timeline_estimate'] === '') {
            $normalized['timeline_estimate'] = '10-14 days';
        }

        return array_merge($normalized, [
            'submission_id' => $submissionId,
            'business_name' => $input['business_name'],
            'client_email' => $input['client_email'],
            'industry' => $input['industry'] ?? null,
            'website_url' => $input['website_url'] ?? null,
            'website_intelligence_feedback' => is_array($result['website_intelligence_feedback'] ?? null)
                ? $result['website_intelligence_feedback']
                : [
                    'enabled' => false,
                    'ingestion_attempted' => false,
                    'stored_in_database' => false,
                    'database_record_counts' => [],
                    'section_coverage' => [],
                    'note' => 'Website intelligence feedback was not returned by the agent run.',
                ],
        ]);
    }

    private function normalizeStringArray(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $normalized = [];

        foreach ($values as $value) {
            $item = trim((string) $value);

            if ($item !== '') {
                $normalized[] = $item;
            }
        }

        return $normalized;
    }

    private function fallbackBrief(array $data, string $reason, string $submissionId): array
    {
        $businessName = (string) ($data['business_name'] ?? 'New Project');
        $industry = (string) ($data['industry'] ?? 'Business Services');
        $goalsText = (string) ($data['goals'] ?? '');

        return [
            'project_name' => trim($businessName . ' Website Project'),
            'business_overview' => trim($businessName . ' operates in ' . $industry . '. Discovery brief generated using fallback mode.'),
            'primary_goals' => $goalsText !== ''
                ? [$goalsText]
                : ['Generate qualified leads', 'Improve brand credibility', 'Increase conversion rate'],
            'target_audience' => 'Prospective customers actively evaluating providers in this market segment.',
            'key_pages' => ['Home', 'About', 'Services', 'Pricing', 'Contact'],
            'sitemap_mermaid' => "flowchart TD\n  A[Home] --> B[About]\n  A --> C[Services]\n  A --> D[Pricing]\n  A --> E[Contact]",
            'branding_notes' => 'Use a clean, trustworthy visual direction with clear hierarchy and conversion-focused messaging.',
            'existing_website_audit' => ($data['website_url'] ?? null)
                ? 'Website audit unavailable due to fallback mode. Existing URL provided but live review could not be completed.'
                : 'No valid existing website URL was provided for audit.',
            'technical_requirements' => ['Responsive design', 'Lead capture forms', 'Analytics tracking', 'SEO-ready structure'],
            'suggested_package' => 'Unified Smooth Decreasing Plan',
            'timeline_estimate' => '10-14 days',
            'ai_features_recommended' => ['Smart lead qualification form', 'Personalized content blocks', 'Automated follow-up triggers'],
            'submission_id' => $submissionId,
            'business_name' => $businessName,
            'client_email' => (string) ($data['client_email'] ?? ''),
            'industry' => $industry,
            'website_url' => (string) ($data['website_url'] ?? ''),
            'generation_mode' => 'fallback',
            'generation_note' => $reason,
            'website_intelligence_feedback' => [
                'enabled' => is_string($data['website_url'] ?? null) && $data['website_url'] !== '',
                'ingestion_attempted' => false,
                'stored_in_database' => false,
                'database_record_counts' => [],
                'section_coverage' => [],
                'note' => 'Brief generated in fallback mode before website intelligence ingestion could complete.',
            ],
        ];
    }

    private function normalizeFluxoraSuggestedPackage(string $raw): string
    {
        $trimmed = trim($raw);

        if (isset(self::LEGACY_SUGGESTED_PACKAGE_ALIASES[$trimmed])) {
            return self::LEGACY_SUGGESTED_PACKAGE_ALIASES[$trimmed];
        }

        if (in_array($trimmed, self::FLUXORA_SUGGESTED_PACKAGES, true)) {
            return $trimmed;
        }

        return 'Unified Smooth Decreasing Plan';
    }

    private function isTimeoutException(\Throwable $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'curl error 28')
            || str_contains($message, 'operation timed out')
            || str_contains($message, 'timed out');
    }
}
