<?php

namespace App\Services\StageTwo\ToolPromptCompiler;

class GalileoPromptCompiler
{
    public function compile(array $context, array $constraints): array
    {
        $projectName = $context['project_name'];
        $industry = $context['industry'];
        $briefText = $context['brief_text'];
        $priorityPages = implode(', ', $constraints['priority_pages']);
        $conversionElements = implode('; ', $constraints['conversion_elements']);
        $strategicCore = $constraints['strategic_core'];
        $visualGuardrails = $constraints['visual_guardrails'];
        $businessGoals = $constraints['business_goals'];
        $audiencePsychology = $constraints['audience_psychology'];
        $brandPositioning = $constraints['brand_positioning'];

        return [
            "Galileo AI concept generation brief for {$projectName} ({$industry}): produce 3 materially different high-fidelity concept directions (conservative, balanced, bold) with explicit conversion logic. Prioritize pages: {$priorityPages}. Conversion elements: {$conversionElements}. Business goals: {$businessGoals}. Audience psychology: {$audiencePsychology}. Brand positioning: {$brandPositioning}. {$strategicCore} {$visualGuardrails} Source brief: {$briefText}",
            "Generate a homepage-first direction set for {$projectName} that tests alternate value-proposition framing, trust narrative sequencing, and CTA placement hypotheses while preserving brand credibility and conversion intent for {$industry}.",
        ];
    }
}
