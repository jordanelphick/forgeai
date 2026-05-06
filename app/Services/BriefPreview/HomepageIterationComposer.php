<?php

namespace App\Services\BriefPreview;

class HomepageIterationComposer
{
    public function __construct(
        private readonly HomepagePreviewComposer $previewComposer
    ) {
    }

    public function compose(array $briefPayload, array $submissionMeta = [], array $existingPreviewPayload = []): array
    {
        $previewPayload = is_array($existingPreviewPayload) && $existingPreviewPayload !== []
            ? $existingPreviewPayload
            : $this->previewComposer->compose($briefPayload, $submissionMeta);
        $projectName = (string) ($previewPayload['project_name'] ?? $submissionMeta['business_name'] ?? 'Project');
        $primaryGoals = is_array($briefPayload['primary_goals'] ?? null) ? $briefPayload['primary_goals'] : [];
        $requirements = is_array($briefPayload['technical_requirements'] ?? null) ? $briefPayload['technical_requirements'] : [];
        $auditHighlights = is_array($previewPayload['improvement_focus']['items'] ?? null)
            ? $previewPayload['improvement_focus']['items']
            : [];
        $sectionPlan = is_array($previewPayload['design_synthesis']['section_plan'] ?? null)
            ? $previewPayload['design_synthesis']['section_plan']
            : [];
        $navigationItems = is_array($previewPayload['navigation']['items'] ?? null)
            ? array_values(array_filter(array_map('strval', $previewPayload['navigation']['items'])))
            : [];
        $valuePropositions = is_array($previewPayload['value_propositions'] ?? null)
            ? $previewPayload['value_propositions']
            : [];
        $serviceItems = is_array($previewPayload['services_showcase']['items'] ?? null)
            ? $previewPayload['services_showcase']['items']
            : [];
        $packageItems = is_array($previewPayload['packages_showcase']['items'] ?? null)
            ? $previewPayload['packages_showcase']['items']
            : [];
        $themeTokens = is_array($previewPayload['theme_tokens'] ?? null) ? $previewPayload['theme_tokens'] : [];
        $hero = is_array($previewPayload['hero'] ?? null) ? $previewPayload['hero'] : [];

        return [
            'generated_at' => now()->toIso8601String(),
            'iteration_name' => 'Iteration 1',
            'project_name' => $projectName,
            'source_snapshot' => [
                'submission_id' => (string) ($briefPayload['submission_id'] ?? ''),
                'business_name' => (string) ($briefPayload['business_name'] ?? $submissionMeta['business_name'] ?? ''),
                'website_url' => (string) ($briefPayload['website_url'] ?? ''),
            ],
            'goals_mapping' => [
                'primary_goals' => array_values(array_filter(array_map('strval', $primaryGoals))),
                'audit_highlights' => array_values(array_filter(array_map('strval', $auditHighlights))),
                'requirements' => array_values(array_filter(array_map('strval', $requirements))),
            ],
            'section_blueprint' => array_map(function (array $section): array {
                return [
                    'section_key' => (string) ($section['section_key'] ?? 'section'),
                    'section_label' => (string) ($section['section_label'] ?? 'Section'),
                    'rationale' => (string) ($section['visible_rationale'] ?? ''),
                    'goal_target' => (string) ($section['improvement_intent']['goal_target'] ?? ''),
                ];
            }, $sectionPlan),
            'proposed_website' => [
                'navigation_menu' => $navigationItems,
                'brand_theme' => [
                    'colors' => is_array($themeTokens['colors'] ?? null) ? $themeTokens['colors'] : [],
                    'typography' => is_array($themeTokens['typography'] ?? null) ? $themeTokens['typography'] : [],
                    'effects' => is_array($themeTokens['effects'] ?? null) ? $themeTokens['effects'] : [],
                ],
                'hero_section' => [
                    'headline' => (string) ($hero['headline'] ?? ''),
                    'subheadline' => (string) ($hero['subheadline'] ?? ''),
                    'primary_cta' => (string) ($hero['primary_cta'] ?? ''),
                    'secondary_cta' => (string) ($hero['secondary_cta'] ?? ''),
                    'proof_line' => (string) ($hero['proof_line'] ?? ''),
                    'hero_image_asset_url' => (string) ($hero['hero_image_asset_url'] ?? ''),
                ],
                'homepage_sections' => [
                    'value_propositions' => $valuePropositions,
                    'services' => $serviceItems,
                    'packages' => $packageItems,
                    'feature_highlights' => is_array($previewPayload['feature_highlights']['items'] ?? null)
                        ? $previewPayload['feature_highlights']['items']
                        : [],
                ],
            ],
            'design_iteration' => [
                'theme_tokens' => $themeTokens,
                'hero' => $hero,
                'navigation' => $previewPayload['navigation'] ?? [],
                'goal_strip' => $previewPayload['goal_strip'] ?? [],
                'value_propositions' => $valuePropositions,
                'feature_highlights' => $previewPayload['feature_highlights'] ?? [],
                'services_showcase' => $previewPayload['services_showcase'] ?? [],
                'packages_showcase' => $previewPayload['packages_showcase'] ?? [],
                'delivery_summary' => $previewPayload['delivery_summary'] ?? [],
            ],
            'review_notes' => [
                'status' => 'draft_iteration_ready',
                'message' => 'Iteration 1 generated from brief, crawl intelligence, and preview synthesis.',
            ],
        ];
    }
}
