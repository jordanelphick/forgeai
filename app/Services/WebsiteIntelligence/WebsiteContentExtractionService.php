<?php

namespace App\Services\WebsiteIntelligence;

class WebsiteContentExtractionService
{
    public function extract(array $pages): array
    {
        $contacts = [];
        $teamMembers = [];
        $services = [];
        $packages = [];
        $companySummary = null;
        $taglines = [];
        $valueProps = [];
        $uspStatements = [];
        $messagingPillars = [];
        $conversionSignals = [];

        foreach ($pages as $page) {
            $html = (string) ($page['html'] ?? '');
            $sourceUrl = (string) ($page['url'] ?? '');
            $text = $this->normalizedText($html);

            if ($companySummary === null && $text !== '') {
                $companySummary = mb_substr($text, 0, 400);
            }

            $contacts = array_merge($contacts, $this->extractContacts($text, $sourceUrl));
            $teamMembers = array_merge($teamMembers, $this->extractTeamMembers($text, $sourceUrl));
            $services = array_merge($services, $this->extractServices($html, $sourceUrl));
            $packages = array_merge($packages, $this->extractPackages($html, $sourceUrl));
            $taglines = array_merge($taglines, $this->extractTaglines($html));
            $valueProps = array_merge($valueProps, $this->extractValueProps($html));
            $uspStatements = array_merge($uspStatements, $this->extractUspStatements($html));
            $messagingPillars = array_merge($messagingPillars, $this->extractMessagingPillars($text));
            $conversionSignals = array_merge($conversionSignals, $this->extractConversionSignals($html, $sourceUrl));
        }

        return [
            'company_profile' => [
                'summary' => $companySummary,
            ],
            'brand_profile' => [
                'taglines' => array_values(array_slice(array_unique($taglines), 0, 10)),
                'value_props' => array_values(array_slice(array_unique($valueProps), 0, 12)),
                'usp_statements' => array_values(array_slice(array_unique($uspStatements), 0, 12)),
                'messaging_pillars' => array_values(array_slice(array_unique($messagingPillars), 0, 10)),
            ],
            'contacts' => $this->uniqueByKey($contacts, 'normalized_value'),
            'team_members' => $this->uniqueByKey($teamMembers, 'full_name'),
            'services' => $this->uniqueByKey($services, 'service_name'),
            'packages' => $this->uniqueByKey($packages, 'package_name'),
            'conversion_signals' => $this->dedupeConversionSignals($conversionSignals),
        ];
    }

    private function normalizedText(string $html): string
    {
        $text = trim((string) preg_replace('/<[^>]+>/', ' ', $html));

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    private function extractContacts(string $text, string $sourceUrl): array
    {
        $contacts = [];

        preg_match_all('/\b[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}\b/i', $text, $emailMatches);
        foreach (array_unique($emailMatches[0] ?? []) as $email) {
            $contacts[] = [
                'contact_type' => 'email',
                'contact_label' => null,
                'contact_value' => $email,
                'normalized_value' => strtolower($email),
                'source_url' => $sourceUrl,
                'selector_path' => null,
                'extraction_confidence' => 85,
            ];
        }

        preg_match_all('/(?:\+?\d[\d\-\s().]{7,}\d)/', $text, $phoneMatches);
        foreach (array_unique($phoneMatches[0] ?? []) as $phone) {
            $normalizedPhone = preg_replace('/\D+/', '', $phone);
            if (! is_string($normalizedPhone) || strlen($normalizedPhone) < 8) {
                continue;
            }

            $contacts[] = [
                'contact_type' => 'phone',
                'contact_label' => null,
                'contact_value' => trim($phone),
                'normalized_value' => $normalizedPhone,
                'source_url' => $sourceUrl,
                'selector_path' => null,
                'extraction_confidence' => 60,
            ];
        }

        return $contacts;
    }

    private function extractTeamMembers(string $text, string $sourceUrl): array
    {
        $results = [];
        $patterns = [
            '/([A-Z][a-z]+ [A-Z][a-z]+)\s*[-,|]\s*(Founder|CEO|Director|Manager|Lead|Designer|Developer)/',
            '/(Founder|CEO|Director|Manager|Lead|Designer|Developer)\s*[:\-]\s*([A-Z][a-z]+ [A-Z][a-z]+)/',
        ];

        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $text, $matches, PREG_SET_ORDER);
            foreach ($matches as $match) {
                if (isset($match[1], $match[2])) {
                    $fullName = trim((string) (str_contains($pattern, '(Founder') ? $match[2] : $match[1]));
                    $roleTitle = trim((string) (str_contains($pattern, '(Founder') ? $match[1] : $match[2]));

                    $results[] = [
                        'full_name' => $fullName,
                        'role_title' => $roleTitle,
                        'bio' => null,
                        'profile_image_url' => null,
                        'email' => null,
                        'phone' => null,
                        'linkedin_url' => null,
                        'source_url' => $sourceUrl,
                        'selector_path' => null,
                        'extraction_confidence' => 30,
                    ];
                }
            }
        }

        return $results;
    }

    private function extractServices(string $html, string $sourceUrl): array
    {
        preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $html, $headingMatches);
        $services = [];

        foreach ($headingMatches[1] ?? [] as $rawHeading) {
            $heading = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $rawHeading)));
            if ($heading === '' || mb_strlen($heading) < 3 || mb_strlen($heading) > 90) {
                continue;
            }

            if (! preg_match('/service|solution|package|offer|what we do|capability/i', $heading)) {
                continue;
            }

            $services[] = [
                'service_name' => $heading,
                'service_slug' => str($heading)->slug()->value(),
                'service_description' => null,
                'feature_bullets' => [],
                'display_order' => count($services) + 1,
                'source_url' => $sourceUrl,
                'selector_path' => null,
                'extraction_confidence' => 30,
            ];
        }

        return $services;
    }

    private function extractPackages(string $html, string $sourceUrl): array
    {
        preg_match_all('/<h[2-4][^>]*>(.*?)<\/h[2-4]>/is', $html, $headingMatches);
        preg_match_all('/(?:\$|USD|AUD|EUR)\s?\d[\d,.]*/i', strip_tags($html), $priceMatches);
        $prices = array_values(array_unique($priceMatches[0] ?? []));
        $packages = [];

        foreach ($headingMatches[1] ?? [] as $index => $rawHeading) {
            $heading = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $rawHeading)));
            if ($heading === '' || ! preg_match('/starter|growth|pro|premium|enterprise|package|plan/i', $heading)) {
                continue;
            }

            $packages[] = [
                'package_name' => $heading,
                'package_slug' => str($heading)->slug()->value(),
                'price_label' => $prices[$index] ?? null,
                'billing_period' => null,
                'currency_code' => null,
                'package_description' => null,
                'inclusions' => [],
                'cta_label' => null,
                'cta_url' => null,
                'is_featured' => preg_match('/most popular|featured|recommended/i', $heading) === 1,
                'display_order' => count($packages) + 1,
                'source_url' => $sourceUrl,
                'selector_path' => null,
                'extraction_confidence' => 30,
            ];
        }

        return $packages;
    }

    private function uniqueByKey(array $records, string $key): array
    {
        $unique = [];
        $seen = [];

        foreach ($records as $record) {
            $value = strtolower(trim((string) ($record[$key] ?? '')));
            if ($value === '' || isset($seen[$value])) {
                continue;
            }

            $seen[$value] = true;
            $unique[] = $record;
        }

        return $unique;
    }

    private function extractTaglines(string $html): array
    {
        preg_match_all('/<h1[^>]*>(.*?)<\/h1>/is', $html, $matches);
        $results = [];
        foreach ($matches[1] ?? [] as $headline) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $headline)));
            if ($normalized !== '' && mb_strlen($normalized) <= 120) {
                $results[] = $normalized;
            }
        }

        return $results;
    }

    private function extractValueProps(string $html): array
    {
        preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $html, $matches);
        $results = [];
        foreach ($matches[1] ?? [] as $paragraph) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $paragraph)));
            if ($normalized !== '' && preg_match('/results|benefit|value|trusted|fast|efficient|growth|quality/i', $normalized)) {
                $results[] = mb_substr($normalized, 0, 180);
            }
        }

        return $results;
    }

    private function extractUspStatements(string $html): array
    {
        preg_match_all('/<li[^>]*>(.*?)<\/li>/is', $html, $matches);
        $results = [];
        foreach ($matches[1] ?? [] as $item) {
            $normalized = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $item)));
            if ($normalized !== '' && preg_match('/only|unique|exclusive|guarantee|certified|award|best/i', $normalized)) {
                $results[] = mb_substr($normalized, 0, 180);
            }
        }

        return $results;
    }

    private function extractMessagingPillars(string $text): array
    {
        $pillars = [];
        $keywordMap = [
            'trust' => ['trust', 'credible', 'reliable', 'proven'],
            'speed' => ['fast', 'quick', 'rapid'],
            'quality' => ['quality', 'premium', 'high standard'],
            'growth' => ['growth', 'scale', 'increase'],
            'support' => ['support', 'help', 'guidance'],
        ];

        foreach ($keywordMap as $pillar => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains(strtolower($text), $keyword)) {
                    $pillars[] = $pillar;
                    break;
                }
            }
        }

        return $pillars;
    }

    private function extractConversionSignals(string $html, string $sourceUrl): array
    {
        $signals = [];

        preg_match_all('/<a[^>]*>(.*?)<\/a>/is', $html, $anchorMatches);
        foreach ($anchorMatches[1] ?? [] as $anchorText) {
            $label = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) $anchorText)));
            if ($label === '' || ! preg_match('/book|start|get|call|contact|quote|demo|buy|subscribe/i', $label)) {
                continue;
            }

            $signals[] = [
                'signal_type' => 'cta',
                'signal_label' => $label,
                'signal_value' => $label,
                'signal_payload' => ['source' => 'anchor_text'],
                'is_primary' => preg_match('/book|start|get/i', $label) === 1,
                'funnel_stage' => 'decision',
                'source_url' => $sourceUrl,
                'selector_path' => null,
                'extraction_confidence' => 60,
            ];
        }

        if (preg_match('/<form\b/i', $html) === 1) {
            $signals[] = [
                'signal_type' => 'form',
                'signal_label' => 'Lead form detected',
                'signal_value' => 'form_present',
                'signal_payload' => ['source' => 'dom'],
                'is_primary' => true,
                'funnel_stage' => 'capture',
                'source_url' => $sourceUrl,
                'selector_path' => 'form',
                'extraction_confidence' => 85,
            ];
        }

        return $signals;
    }

    private function dedupeConversionSignals(array $signals): array
    {
        $seen = [];
        $results = [];
        foreach ($signals as $signal) {
            $key = strtolower((string) ($signal['signal_type'] ?? '')) . '|' . strtolower((string) ($signal['signal_label'] ?? ''));
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $results[] = $signal;
        }

        return $results;
    }
}
