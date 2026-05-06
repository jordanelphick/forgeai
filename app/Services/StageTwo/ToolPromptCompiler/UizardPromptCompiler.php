<?php

namespace App\Services\StageTwo\ToolPromptCompiler;

class UizardPromptCompiler
{
    public function compile(array $context, array $constraints): array
    {
        $projectName = $context['project_name'];
        $priorityPages = implode(', ', $constraints['priority_pages']);
        $audienceSegments = implode(', ', $context['audience_segments']);
        $conversionArchitecture = implode(' | ', $constraints['conversion_architecture']);
        $strategicCore = $constraints['strategic_core'];
        $visualGuardrails = $constraints['visual_guardrails'];
        $audiencePsychology = $constraints['audience_psychology'];
        $competitiveContext = $constraints['competitive_context'];

        return [
            "Uizard rapid prototype brief for {$projectName}: generate low-to-mid fidelity screens for {$priorityPages} with clear interaction intent for audience segments {$audienceSegments}. Audience psychology profile: {$audiencePsychology}. Keep flows friction-light and conversion-explicit. {$strategicCore}",
            "Produce alternative Uizard prototype variants for {$projectName} with measurable conversion checkpoints and section mapping to {$conversionArchitecture}. Competitive context: {$competitiveContext}. Preserve clear CTA visibility, trust signaling, and readable interaction rhythm. {$visualGuardrails}",
        ];
    }
}
