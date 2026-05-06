<?php

namespace App\Services\StageTwo;

use App\Services\StageTwo\ToolPromptCompiler\FigmaAIPromptCompiler;
use App\Services\StageTwo\ToolPromptCompiler\GalileoPromptCompiler;
use App\Services\StageTwo\ToolPromptCompiler\RelumePromptCompiler;
use App\Services\StageTwo\ToolPromptCompiler\UizardPromptCompiler;
use Illuminate\Support\Str;

class StageTwoPromptGenerator
{
    private const FORGEAI_DESIGN_PHILOSOPHY = 'AI-augmented strategy with human craft discipline and conversion excellence.';

    public function buildPromptSet(array $context): array
    {
        $projectContext = $this->resolveProjectContextFallbacks($context);
        $recommendedStyle = $this->recommendedStyleForIndustry($projectContext['industry']);
        $palette = $this->colorPaletteForIndustry($projectContext['industry']);
        $priorityPages = $this->priorityPagesFromSitemap($projectContext['sitemap_text']);
        $conversionElements = $this->conversionElementsForIndustry($projectContext['industry']);
        $designSystemGuidance = $this->buildDesignSystemGuidance($recommendedStyle, $palette);
        $conversionArchitecture = $this->buildConversionArchitecture($priorityPages);
        $componentTargets = ['Hero', 'Value props', 'Testimonials', 'FAQ', 'CTA', 'Footer', 'Lead form'];

        $constraints = [
            'recommended_style' => $recommendedStyle,
            'palette' => $palette,
            'priority_pages' => $priorityPages,
            'conversion_elements' => $conversionElements,
            'design_system_guidance' => $designSystemGuidance,
            'conversion_architecture' => $conversionArchitecture,
            'component_targets' => $componentTargets,
            'strategic_core' => "Business intent: qualified conversions for {$projectContext['project_name']} in {$projectContext['industry']}.",
            'visual_guardrails' => "Keep visual execution aligned to '{$recommendedStyle}' and avoid aesthetics that weaken CTA clarity or trust hierarchy.",
            'business_goals' => $projectContext['business_context_objectives'] ?? 'Not provided',
            'audience_psychology' => $projectContext['audience_psychology_triggers'] ?? 'Not provided',
            'brand_positioning' => $projectContext['brand_positioning_tone_of_voice'] ?? 'Not provided',
            'technical_constraints' => $projectContext['technical_conversion_constraints'] ?? 'Not provided',
            'competitive_context' => $projectContext['competitive_landscape_differentiation'] ?? 'Not provided',
        ];

        $galileoPrompts = app(GalileoPromptCompiler::class)->compile($projectContext, $constraints);
        $figmaPrompts = app(FigmaAIPromptCompiler::class)->compile($projectContext, $constraints);
        $relumePrompts = app(RelumePromptCompiler::class)->compile($projectContext, $constraints);
        $uizardPrompts = app(UizardPromptCompiler::class)->compile($projectContext, $constraints);
        $uizardRelumePrompts = [$relumePrompts[0], $uizardPrompts[0]];
        $roleLayer = $this->buildRoleAndExpertiseLayer($projectContext);
        $deepContextLayer = $this->buildDeepContextAnalysisLayer($projectContext);
        $strategicDirectionLayer = $this->buildStrategicDirectionLayer($projectContext, $priorityPages, $conversionArchitecture);
        $visualAestheticLayer = $this->buildVisualAestheticStrategyLayer($projectContext, $recommendedStyle, $palette);
        $toolOptimizationLayer = $this->buildToolSpecificOptimizationLayer(
            $projectContext,
            $galileoPrompts,
            $figmaPrompts,
            $relumePrompts,
            $uizardPrompts
        );
        $promptLayers = [
            'layer_1_role_expertise' => $roleLayer,
            'layer_2_deep_context_analysis' => $deepContextLayer,
            'layer_3_strategic_direction' => $strategicDirectionLayer,
            'layer_4_visual_aesthetic_strategy' => $visualAestheticLayer,
            'layer_5_tool_specific_optimization' => $toolOptimizationLayer,
        ];

        $designDirections = [
            "Conservative: trust-first enterprise clarity for {$projectContext['industry']}.",
            "Balanced: modern editorial with conversion focus for {$projectContext['industry']}.",
            "Bold: high-contrast premium narrative and conversion intent for {$projectContext['industry']}.",
        ];

        $masterBrief = "Master Design Brief\n"
            . "Project: {$projectContext['project_name']}\n"
            . "Industry: {$projectContext['industry']}\n"
            . "Client: {$projectContext['client_text']}\n"
            . "Recommended style: {$recommendedStyle}\n"
            . "Priority pages: " . implode(', ', $priorityPages) . "\n"
            . "Color palette: " . implode(', ', $palette) . "\n"
            . "Conversion elements: " . implode('; ', $conversionElements) . "\n"
            . "Design system guidance: " . implode('; ', $designSystemGuidance) . "\n"
            . "Conversion architecture: " . implode(' | ', $conversionArchitecture) . "\n"
            . "Audience segments: " . implode(', ', $projectContext['audience_segments']) . "\n"
            . "Source brief: {$projectContext['brief_text']}\n";

        return [
            'design_brief_summary' => "Create a conversion-focused {$projectContext['industry']} website direction for {$projectContext['project_name']}.",
            'recommended_style' => $recommendedStyle,
            'priority_pages' => $priorityPages,
            'suggested_color_palette' => $palette,
            'key_conversion_elements' => $conversionElements,
            'design_system_guidance' => $designSystemGuidance,
            'conversion_architecture' => $conversionArchitecture,
            'conversion_strategy' => [
                'primary_goal' => 'Generate qualified conversions with trust-focused messaging hierarchy.',
                'cta_model' => 'Primary CTA above the fold, secondary CTA at proof sections, final CTA in footer.',
                'objection_blocks' => ['Pricing clarity', 'Proof/testimonials', 'FAQ handling'],
            ],
            'prompt_layers' => $promptLayers,
            'galileo_prompts' => $galileoPrompts,
            'figma_ai_prompts' => $figmaPrompts,
            'uizard_relume_prompts' => $uizardRelumePrompts,
            'master_design_brief' => $masterBrief,
            'design_directions' => $designDirections,
            'prompt_bundle' => [
                'figma_prompt' => $figmaPrompts[0],
                'galileo_prompt' => $galileoPrompts[0],
                'relume_prompt' => $uizardRelumePrompts[0],
                'moonchild_prompt' => $relumePrompts[1],
                'design_direction_prompt' => $designDirections[0],
            ],
        ];
    }

    private function resolveProjectContextFallbacks(array $context): array
    {
        $resolved = $context;
        $resolved['project_name'] = $this->safeString($context['project_name'] ?? null, 'Untitled Project');
        $resolved['industry'] = $this->safeString($context['industry'] ?? null, 'Professional Services');
        $resolved['brief_text'] = $this->safeString($context['brief_text'] ?? null, 'No brief text provided.');
        $resolved['sitemap_text'] = $this->safeString($context['sitemap_text'] ?? null, 'No sitemap provided.');
        $resolved['client_text'] = $this->safeString($context['client_text'] ?? null, 'No client contact provided.');
        $resolved['audience_segments'] = is_array($context['audience_segments'] ?? null) && $context['audience_segments'] !== []
            ? array_values($context['audience_segments'])
            : ['Primary decision-makers', 'Prospective customers', 'Returning customers'];

        return $resolved;
    }

    private function safeString(mixed $value, string $fallback): string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : $fallback;
    }

    private function buildDesignSystemGuidance(string $recommendedStyle, array $palette): array
    {
        return [
            "Style intent: {$recommendedStyle}.",
            'Typography scale: define display, heading, body, caption tiers with consistent vertical rhythm.',
            'Spacing system: apply an 8px base scale with section-level breathing room for readability.',
            'Component states: include default, hover, active, focus, disabled, and validation variants.',
            'Color tokenization: map palette into semantic tokens for primary, surface, text, border, and feedback.',
            'Accessibility baseline: preserve contrast targets and visible focus styles across interactive components.',
            'Palette reference: ' . implode(', ', $palette),
        ];
    }

    private function buildConversionArchitecture(array $priorityPages): array
    {
        $primaryFlow = implode(' -> ', array_slice($priorityPages, 0, min(4, count($priorityPages))));

        return [
            'Attention layer: value proposition and proof above the fold.',
            'Trust layer: testimonials, credentials, and outcome-focused social proof.',
            'Education layer: concise explainer sections and objection handling FAQ.',
            'Decision layer: offer framing with transparent pricing/package anchors.',
            'Action layer: single primary CTA with low-friction capture flow.',
            "Core journey path: {$primaryFlow}",
        ];
    }

    private function recommendedStyleForIndustry(string $industry): string
    {
        return match ($industry) {
            'Wedding & Events' => 'Elegant editorial with premium romantic trust cues',
            'Healthcare' => 'Clean professional with medical trust elements',
            'Ecommerce Retail' => 'Modern commerce-focused with persuasive product storytelling',
            'Legal Services' => 'Authoritative, minimal, and credibility-first',
            'Construction' => 'Bold reliability-focused with pragmatic service proof',
            default => 'Clean professional with modern trust-focused conversion design',
        };
    }

    private function colorPaletteForIndustry(string $industry): array
    {
        return match ($industry) {
            'Wedding & Events' => ['#1E1B18', '#D9B382', '#F7F3EE', '#6F8A7A', '#FFFFFF'],
            'Healthcare' => ['#0A0A0A', '#00D4FF', '#EAF8FF', '#2D6A8A', '#FFFFFF'],
            'Ecommerce Retail' => ['#121212', '#7C3AED', '#F59E0B', '#F3F4F6', '#FFFFFF'],
            'Legal Services' => ['#0F172A', '#334155', '#C9A66B', '#F8FAFC', '#FFFFFF'],
            'Construction' => ['#111827', '#F97316', '#374151', '#E5E7EB', '#FFFFFF'],
            default => ['#0A0A0A', '#00D4FF', '#1F2937', '#F3F4F6', '#FFFFFF'],
        };
    }

    private function priorityPagesFromSitemap(string $sitemapText): array
    {
        $keywords = ['Home', 'Services', 'Packages', 'Pricing', 'About', 'Testimonials', 'FAQ', 'Contact'];
        $priority = [];

        foreach ($keywords as $keyword) {
            if (Str::contains(Str::lower($sitemapText), Str::lower($keyword))) {
                $priority[] = $keyword;
            }
        }

        return $priority === [] ? ['Home', 'Services', 'About', 'Testimonials', 'Contact'] : array_values(array_unique($priority));
    }

    private function conversionElementsForIndustry(string $industry): array
    {
        $base = [
            'Primary above-the-fold CTA',
            'Trust signals (reviews, logos, credentials)',
            'Benefit-led value blocks',
            'Lead capture form with low-friction fields',
            'FAQ addressing common objections',
        ];

        return match ($industry) {
            'Wedding & Events' => array_merge($base, ['Package comparison module', 'Availability/date enquiry CTA']),
            'Healthcare' => array_merge($base, ['Practitioner credibility block', 'Appointment booking CTA']),
            'Ecommerce Retail' => array_merge($base, ['Featured product grid', 'Urgency + social proof stack']),
            default => $base,
        };
    }

    private function buildRoleAndExpertiseLayer(array $projectContext): array
    {
        return [
            'persona' => 'Senior product designer with 15+ years of conversion-focused digital product experience.',
            'operating_principles' => [
                self::FORGEAI_DESIGN_PHILOSOPHY,
                'Translate business strategy into high-signal UX and visual direction.',
                'Prioritize measurable conversion outcomes with defensible rationale.',
            ],
            'project_fit' => "Apply this role to {$projectContext['project_name']} in {$projectContext['industry']}.",
        ];
    }

    private function buildDeepContextAnalysisLayer(array $projectContext): array
    {
        return [
            'business_context_objectives' => $projectContext['business_context_objectives']
                ?? "Drive qualified demand growth for {$projectContext['project_name']} while strengthening market trust.",
            'audience_psychology_triggers' => $projectContext['audience_psychology_triggers']
                ?? 'Confidence, clarity, and low-friction next steps anchored by proof and relevance.',
            'competitive_landscape_differentiation' => $projectContext['competitive_landscape_differentiation']
                ?? 'Differentiate through stronger storytelling hierarchy, evidence-backed claims, and clearer offer framing.',
            'brand_positioning_tone_of_voice' => $projectContext['brand_positioning_tone_of_voice']
                ?? 'Position as premium, credible, and human with concise conversion-oriented language.',
            'technical_conversion_constraints' => $projectContext['technical_conversion_constraints']
                ?? 'Maintain fast-loading modular sections, mobile-first readability, accessible interactions, and friction-minimized forms.',
        ];
    }

    private function buildStrategicDirectionLayer(array $projectContext, array $priorityPages, array $conversionArchitecture): array
    {
        return [
            'information_hierarchy_user_flow' => "Prioritize {$priorityPages[0]} as entry intent, then sequence supporting pages for trust progression.",
            'conversion_psychology_framework' => 'Problem clarity -> authority proof -> offer confidence -> objection handling -> primary action.',
            'trust_building_architecture' => implode(' ', array_slice($conversionArchitecture, 0, 3)),
            'emotional_journey_mapping' => "Move {$projectContext['industry']} visitors from uncertainty to confidence to action with progressive reassurance.",
        ];
    }

    private function buildVisualAestheticStrategyLayer(array $projectContext, string $recommendedStyle, array $palette): array
    {
        return [
            'refined_style_direction' => "{$recommendedStyle} tuned for {$projectContext['industry']} conversion intent.",
            'color_psychology' => 'Use high-contrast CTA accents for action, muted neutrals for readability, and trust-toned supporting colors for credibility.',
            'typography_strategy' => 'Use assertive display headings, legible body copy, and disciplined hierarchy to reinforce confidence.',
            'spatial_visual_rhythm' => 'Apply consistent spacing cadence with alternating dense and breathable sections to guide scanning and momentum.',
            'palette_reference' => $palette,
        ];
    }

    private function buildToolSpecificOptimizationLayer(
        array $projectContext,
        array $galileoPrompts,
        array $figmaPrompts,
        array $relumePrompts,
        array $uizardPrompts
    ): array {
        return [
            'galileo_ai' => [
                'tool_goal' => 'Concept generation and directional exploration.',
                'optimization_notes' => 'Emphasize strategic variation, conversion hierarchy, and emotional framing in early concept outputs.',
                'primary_prompt' => $galileoPrompts[0] ?? "Generate conversion-first concepts for {$projectContext['project_name']}.",
            ],
            'figma_ai' => [
                'tool_goal' => 'Layout and component precision.',
                'optimization_notes' => 'Translate strategy into production-ready section structures, reusable components, and responsive behavior.',
                'primary_prompt' => $figmaPrompts[0] ?? "Generate a responsive component-first layout for {$projectContext['project_name']}.",
            ],
            'relume' => [
                'tool_goal' => 'Wireframing and information structure.',
                'optimization_notes' => 'Enforce page sequencing, modular section flow, and trust/action progression across templates.',
                'primary_prompt' => $relumePrompts[0] ?? "Create structured wireframes for {$projectContext['project_name']}.",
            ],
            'uizard' => [
                'tool_goal' => 'Rapid prototyping and interaction clarity.',
                'optimization_notes' => 'Favor low-friction conversion interactions, clear CTA visibility, and concise interface decision points.',
                'primary_prompt' => $uizardPrompts[0] ?? "Prototype conversion-focused screens for {$projectContext['project_name']}.",
            ],
        ];
    }
}
