<?php

namespace App\Services\WebsiteGeneration;

class WebsiteBuildSpecComposer
{
    public function compose(array $intakePayload, array $briefPayload, array $previewPayload = []): array
    {
        $businessName = trim((string) ($briefPayload['business_name'] ?? $intakePayload['business_name'] ?? 'Client Business'));
        $projectName = trim((string) ($briefPayload['project_name'] ?? ($businessName . ' Website')));
        $targetAudience = trim((string) ($briefPayload['target_audience'] ?? 'Primary target audience'));

        $navigation = $this->normalizeList(data_get($previewPayload, 'navigation.items', $briefPayload['key_pages'] ?? []));
        $primaryGoals = $this->normalizeList($briefPayload['primary_goals'] ?? []);
        $technicalRequirements = $this->normalizeList($briefPayload['technical_requirements'] ?? []);
        $featureHighlights = $this->normalizeList(data_get($previewPayload, 'feature_highlights.items', $briefPayload['ai_features_recommended'] ?? []));

        $themeTokens = is_array($previewPayload['theme_tokens'] ?? null) ? $previewPayload['theme_tokens'] : [];
        $hero = is_array($previewPayload['hero'] ?? null) ? $previewPayload['hero'] : [];
        $valuePropositions = is_array($previewPayload['value_propositions'] ?? null) ? $previewPayload['value_propositions'] : [];
        $services = is_array(data_get($previewPayload, 'services_showcase.items', [])) ? data_get($previewPayload, 'services_showcase.items', []) : [];
        $packages = is_array(data_get($previewPayload, 'packages_showcase.items', [])) ? data_get($previewPayload, 'packages_showcase.items', []) : [];

        $routePlan = [
            ['path' => '/', 'name' => 'home', 'source' => 'preview_payload'],
            ['path' => '/contact', 'name' => 'contact', 'source' => 'brief_payload'],
        ];

        foreach ($navigation as $menuItem) {
            $slug = $this->slugify($menuItem);
            if ($slug === '' || in_array($slug, ['home', 'contact'], true)) {
                continue;
            }
            $routePlan[] = [
                'path' => '/' . $slug,
                'name' => $slug,
                'source' => 'preview_payload',
            ];
        }

        return [
            'spec_version' => 'v1',
            'generated_at' => now()->toIso8601String(),
            'stack' => [
                'backend_framework' => 'laravel',
                'frontend_css_framework' => 'tailwindcss',
                'required' => [
                    'Use Laravel for routing, controllers, Blade views, and server-side orchestration.',
                    'Use Tailwind CSS for all styling and layout implementation.',
                    'Do not switch to alternative backend frameworks or CSS frameworks.',
                ],
            ],
            'project' => [
                'name' => $projectName,
                'business_name' => $businessName,
                'target_audience' => $targetAudience,
                'website_url' => (string) ($briefPayload['website_url'] ?? ''),
            ],
            'pages' => [
                'routes' => $routePlan,
                'navigation_menu' => $navigation,
                'homepage' => [
                    'hero' => $hero,
                    'value_propositions' => $valuePropositions,
                    'services' => $services,
                    'packages' => $packages,
                    'feature_highlights' => $featureHighlights,
                ],
            ],
            'design_system' => [
                'theme_tokens' => $themeTokens,
            ],
            'requirements' => [
                'primary_goals' => $primaryGoals,
                'technical_requirements' => $technicalRequirements,
            ],
            'source_payloads' => [
                'intake_payload' => $intakePayload,
                'brief_payload' => $briefPayload,
                'preview_payload' => $previewPayload,
            ],
        ];
    }

    private function normalizeList(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        $result = [];

        foreach ($values as $value) {
            $normalized = trim((string) $value);
            if ($normalized !== '') {
                $result[] = $normalized;
            }
        }

        return array_values(array_unique($result));
    }

    private function slugify(string $value): string
    {
        $normalized = strtolower(trim($value));
        $normalized = preg_replace('/[^a-z0-9]+/', '-', $normalized) ?? '';

        return trim($normalized, '-');
    }
}
