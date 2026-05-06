<?php

namespace App\Services\StageTwo\ToolPromptCompiler;

class RelumePromptCompiler
{
    public function compile(array $context, array $constraints): array
    {
        $projectName = $context['project_name'];
        $sitemapText = $context['sitemap_text'];
        $priorityPages = implode(', ', $constraints['priority_pages']);
        $componentTargets = implode(', ', $constraints['component_targets']);
        $strategicCore = $constraints['strategic_core'];
        $visualGuardrails = $constraints['visual_guardrails'];
        $businessGoals = $constraints['business_goals'];
        $technicalConstraints = $constraints['technical_constraints'];

        return [
            "Relume wireframe structure brief for {$projectName}: build sitemap and section architecture from {$sitemapText}. Prioritize pages: {$priorityPages}. Sequence sections to move from value clarity -> proof -> objections -> CTA action. Business goals: {$businessGoals}. Technical/conversion constraints: {$technicalConstraints}. {$strategicCore}",
            "Generate Relume section/component blueprints for {$projectName} covering {$componentTargets} with explicit page-to-page narrative continuity, trust block placement, and CTA progression. Respect technical constraints: {$technicalConstraints}. {$visualGuardrails}",
        ];
    }
}
