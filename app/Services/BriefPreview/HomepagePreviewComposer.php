<?php

namespace App\Services\BriefPreview;

use App\Models\WebsiteIntelligenceProfile;

class HomepagePreviewComposer
{
    public function __construct(
        private readonly HomepageThemeTokenResolver $themeTokenResolver,
        private readonly HomepageCopyTransformationService $copyTransformationService,
        private readonly HomepageDesignSynthesisService $designSynthesisService,
    ) {
    }

    public function compose(array $briefPayload, array $submissionMeta = []): array
    {
        $businessName = trim((string) ($briefPayload['business_name'] ?? $submissionMeta['business_name'] ?? 'Your Business'));
        $projectName = trim((string) ($briefPayload['project_name'] ?? $businessName . ' Website Project'));
        $targetAudience = trim((string) ($briefPayload['target_audience'] ?? 'Your ideal customers'));
        $timeline = trim((string) ($briefPayload['timeline_estimate'] ?? '10-14 days'));
        $package = trim((string) ($briefPayload['suggested_package'] ?? 'Unified Smooth Decreasing Plan'));
        $primaryGoals = $this->normalizeList($briefPayload['primary_goals'] ?? []);
        $keyPages = $this->normalizeList($briefPayload['key_pages'] ?? []);
        $technicalRequirements = $this->normalizeList($briefPayload['technical_requirements'] ?? []);
        $features = $this->normalizeList($briefPayload['ai_features_recommended'] ?? []);
        $auditHighlights = $this->extractAuditHighlights((string) ($briefPayload['existing_website_audit'] ?? ''));
        $profile = $this->resolveWebsiteIntelligenceProfile($briefPayload);
        $existingContent = $this->extractExistingContent($profile);
        $existingAssets = $this->extractExistingAssets($profile);
        $designContext = $this->extractDesignContext($profile, (string) ($briefPayload['branding_notes'] ?? ''));
        $logoAssetUrl = $this->resolveLogoAssetUrl($existingAssets);
        $heroImageAssetUrl = $this->resolveHeroImageAssetUrl($existingAssets);
        $serviceCards = $this->extractServiceCards($profile);
        $packageCards = $this->extractPackageCards($profile);
        $primarySnippet = $existingContent[0]['text'] ?? null;

        if ($keyPages === []) {
            $keyPages = ['Home', 'About', 'Services', 'Pricing', 'Contact'];
        }

        if ($primaryGoals === []) {
            $primaryGoals = ['Increase qualified enquiries', 'Improve trust and conversion clarity'];
        }

        if ($features === []) {
            $features = ['Smart lead qualification', 'Automated follow-up journey'];
        }

        $designSystemProfile = $profile && is_array($profile->design_system_profile)
            ? $profile->design_system_profile
            : [];
        $themeTokens = $this->themeTokenResolver->resolve($designSystemProfile, (string) ($briefPayload['branding_notes'] ?? ''));
        $heroCopy = $this->copyTransformationService->transformHero(
            $businessName,
            $targetAudience,
            $primaryGoals,
            $auditHighlights,
            is_string($primarySnippet) ? $primarySnippet : null
        );
        $valuePropositions = $this->copyTransformationService->transformValuePropositions($serviceCards, $primaryGoals, $targetAudience);
        $serviceCards = $this->copyTransformationService->transformServiceCardsForAudience($serviceCards, $targetAudience, $primaryGoals);
        $designSynthesis = $this->designSynthesisService->synthesize([
            'primary_goals' => $primaryGoals,
            'audit_highlights' => $auditHighlights,
            'target_audience' => $targetAudience,
            'business_name' => $businessName,
        ]);

        return [
            'generated_at' => now()->toIso8601String(),
            'project_name' => $projectName,
            'business_name' => $businessName,
            'theme_tokens' => $themeTokens,
            'hero' => [
                'eyebrow' => 'Proposed Final Homepage',
                'headline' => $heroCopy['headline'],
                'subheadline' => $heroCopy['subheadline'],
                'primary_cta' => $heroCopy['primary_cta'],
                'secondary_cta' => $heroCopy['secondary_cta'],
                'proof_line' => $heroCopy['proof_line'] ?? '',
                'logo_asset_url' => $logoAssetUrl,
                'hero_image_asset_url' => $heroImageAssetUrl,
            ],
            'navigation' => [
                'items' => array_slice($keyPages, 0, 7),
            ],
            'existing_website_context' => [
                'source_url' => (string) ($briefPayload['website_url'] ?? ''),
                'profile_id' => $profile?->profile_id,
                'content_snippets' => $existingContent,
                'assets' => $existingAssets,
                'design_elements' => $designContext,
            ],
            'goal_strip' => [
                'title' => "Built for {$targetAudience}",
                'items' => array_slice($primaryGoals, 0, 4),
            ],
            'value_propositions' => $valuePropositions,
            'improvement_focus' => [
                'title' => 'What this final draft improves',
                'items' => $auditHighlights,
            ],
            'feature_highlights' => [
                'title' => 'AI-powered experience ideas',
                'items' => array_slice($features, 0, 4),
            ],
            'services_showcase' => [
                'title' => 'Service Offerings',
                'items' => $serviceCards,
            ],
            'packages_showcase' => [
                'title' => 'Package Snapshot',
                'items' => $packageCards,
            ],
            'delivery_summary' => [
                'package' => $package,
                'timeline' => $timeline,
                'scope_points' => array_slice($technicalRequirements, 0, 4),
            ],
            'design_synthesis' => $designSynthesis,
            'disclaimer' => 'This is the proposed final-form homepage draft generated from your discovery brief, existing website intelligence, and growth goals.',
        ];
    }

    private function normalizeList(mixed $values): array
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

    private function extractAuditHighlights(string $audit): array
    {
        $sentences = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            preg_split('/[\.\n]+/', $audit) ?: []
        )));

        if ($sentences === []) {
            return [
                'Sharpen headline and CTA hierarchy to increase clarity.',
                'Improve section sequencing to reduce drop-off points.',
                'Strengthen trust cues and objection-handling across key pages.',
            ];
        }

        return array_slice($sentences, 0, 4);
    }

    private function resolveWebsiteIntelligenceProfile(array $briefPayload): ?WebsiteIntelligenceProfile
    {
        $feedback = is_array($briefPayload['website_intelligence_feedback'] ?? null)
            ? $briefPayload['website_intelligence_feedback']
            : [];
        $profileId = trim((string) ($feedback['profile_id'] ?? ''));

        if ($profileId === '') {
            return null;
        }

        return WebsiteIntelligenceProfile::query()
            ->where('profile_id', $profileId)
            ->with(['pages', 'assets', 'services', 'packages'])
            ->first();
    }

    private function extractExistingContent(?WebsiteIntelligenceProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $snippets = [];

        foreach ($profile->pages->take(4) as $page) {
            $title = trim((string) ($page->page_title ?: $page->h1_heading ?: $page->url_path ?: 'Page'));
            $description = trim((string) ($page->meta_description ?? ''));
            $contentSnapshot = is_array($page->content_snapshot ?? null) ? $page->content_snapshot : [];
            $excerpt = trim((string) ($contentSnapshot['excerpt'] ?? $contentSnapshot['summary'] ?? ''));

            $parts = array_values(array_filter([$description, $excerpt]));
            $snippetText = $parts !== [] ? implode(' ', array_slice($parts, 0, 1)) : 'Existing messaging from this page can be modernized and clarified.';

            $snippets[] = [
                'page' => $title,
                'text' => $snippetText,
            ];
        }

        return $snippets;
    }

    private function extractExistingAssets(?WebsiteIntelligenceProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $assets = [];

        foreach ($profile->assets->take(8) as $asset) {
            $assetUrl = trim((string) $asset->asset_url);

            if ($assetUrl === '') {
                continue;
            }

            $assets[] = [
                'url' => $assetUrl,
                'type' => trim((string) $asset->asset_type) !== '' ? (string) $asset->asset_type : 'asset',
                'is_logo' => (bool) $asset->is_logo,
                'purpose' => trim((string) ($asset->asset_purpose ?? $asset->usage_context ?? 'Visual reference')),
            ];
        }

        return $assets;
    }

    private function extractDesignContext(?WebsiteIntelligenceProfile $profile, string $brandingNotes): array
    {
        $elements = [];

        if ($profile) {
            $designProfile = is_array($profile->design_system_profile) ? $profile->design_system_profile : [];
            $colorRoles = is_array($designProfile['color_roles'] ?? null) ? $designProfile['color_roles'] : [];
            $typographyScale = is_array($designProfile['typography_scale'] ?? null) ? $designProfile['typography_scale'] : [];

            foreach (array_keys($colorRoles) as $role) {
                $normalizedRole = trim((string) $role);
                if ($normalizedRole !== '') {
                    $elements[] = 'Color role: ' . $normalizedRole;
                }
            }

            foreach (array_keys($typographyScale) as $typeRole) {
                $normalizedTypeRole = trim((string) $typeRole);
                if ($normalizedTypeRole !== '') {
                    $elements[] = 'Typography role: ' . $normalizedTypeRole;
                }
            }

            $brandVoice = is_array($profile->brand_voice_traits) ? $profile->brand_voice_traits : [];
            foreach (array_slice($brandVoice, 0, 3) as $trait) {
                $normalizedTrait = trim((string) $trait);
                if ($normalizedTrait !== '') {
                    $elements[] = 'Brand voice: ' . $normalizedTrait;
                }
            }
        }

        if ($brandingNotes !== '') {
            $elements[] = 'Branding note: ' . $brandingNotes;
        }

        if ($elements === []) {
            return ['Clean hierarchy, strong readability, and conversion-oriented contrast.'];
        }

        return array_slice(array_values(array_unique($elements)), 0, 8);
    }

    private function resolveLogoAssetUrl(array $assets): ?string
    {
        foreach ($assets as $asset) {
            if (($asset['is_logo'] ?? false) === true && is_string($asset['url'] ?? null) && $asset['url'] !== '') {
                return $asset['url'];
            }
        }

        return null;
    }

    private function resolveHeroImageAssetUrl(array $assets): ?string
    {
        foreach ($assets as $asset) {
            $type = strtolower((string) ($asset['type'] ?? ''));

            if (in_array($type, ['image', 'photo', 'hero'], true) && is_string($asset['url'] ?? null) && $asset['url'] !== '') {
                return $asset['url'];
            }
        }

        foreach ($assets as $asset) {
            if (is_string($asset['url'] ?? null) && $asset['url'] !== '') {
                return $asset['url'];
            }
        }

        return null;
    }

    private function extractServiceCards(?WebsiteIntelligenceProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $cards = [];
        foreach ($profile->services->take(4) as $service) {
            $name = trim((string) $service->service_name);
            if ($name === '') {
                continue;
            }

            $cards[] = [
                'title' => $name,
                'description' => trim((string) ($service->service_description ?? '')),
            ];
        }

        return $cards;
    }

    private function extractPackageCards(?WebsiteIntelligenceProfile $profile): array
    {
        if (! $profile) {
            return [];
        }

        $cards = [];
        foreach ($profile->packages->take(3) as $package) {
            $name = trim((string) $package->package_name);
            if ($name === '') {
                continue;
            }

            $cards[] = [
                'title' => $name,
                'price' => trim((string) ($package->price_label ?? '')),
                'description' => trim((string) ($package->package_description ?? '')),
            ];
        }

        return $cards;
    }
}
