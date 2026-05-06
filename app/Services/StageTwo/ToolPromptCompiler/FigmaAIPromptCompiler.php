<?php

namespace App\Services\StageTwo\ToolPromptCompiler;

class FigmaAIPromptCompiler
{
    public function compile(array $context, array $constraints): array
    {
        $projectName = $context['project_name'];
        $recommendedStyle = $constraints['recommended_style'];
        $palette = implode(', ', $constraints['palette']);
        $priorityPages = implode(', ', $constraints['priority_pages']);
        $components = implode(', ', $constraints['component_targets']);
        $strategicCore = $constraints['strategic_core'];
        $visualGuardrails = $constraints['visual_guardrails'];
        $businessGoals = $constraints['business_goals'];
        $audiencePsychology = $constraints['audience_psychology'];
        $brandPositioning = $constraints['brand_positioning'];
        $technicalConstraints = $constraints['technical_constraints'];
        $competitiveContext = $constraints['competitive_context'];

        return [
            "Figma AI layout + component brief for {$projectName}: create desktop and mobile page systems using style '{$recommendedStyle}' and palette {$palette}. Prioritize flow: {$priorityPages}. Build components for {$components} with reusable section patterns and explicit conversion hierarchy. Business goals: {$businessGoals}. Audience psychology and trigger profile: {$audiencePsychology}. Brand positioning and tone direction: {$brandPositioning}. Competitive context: {$competitiveContext}. Technical/conversion constraints: {$technicalConstraints}. {$strategicCore} {$visualGuardrails}",
            "Generate a production-ready Figma component library for {$projectName} including variants/states (default, hover, active, focus, validation), semantic color/spacing/typography tokens, and interaction rules that protect CTA prominence and readability. Ensure components reinforce audience trust triggers and maintain the declared brand positioning while respecting technical constraints: {$technicalConstraints}.",
        ];
    }
}
