<?php

namespace App\Services\StageTwo;

class StageTwoPromptQualityScorer
{
    public function score(array $context, array $promptSet, int $threshold = 80): array
    {
        $releaseGates = $this->evaluateReleaseGates($promptSet);
        $breakdown = [
            'strategic_clarity' => $this->scoreStrategicClarity($promptSet),
            'business_specificity' => $this->scoreBusinessSpecificity($context, $promptSet),
            'audience_depth' => $this->scoreAudienceDepth($context),
            'conversion_quality' => $this->scoreConversionQuality($promptSet),
            'design_coherence' => $this->scoreDesignCoherence($promptSet),
            'tool_prompt_usability' => $this->scoreToolPromptUsability($promptSet),
            'strategic_depth_score' => $releaseGates['strategic_depth_score'],
            'conversion_architecture_completeness' => $releaseGates['conversion_architecture_completeness'],
            'tool_instruction_integrity_score' => $releaseGates['tool_instruction_integrity_score'],
            'release_gates' => $releaseGates['gates'],
        ];

        $weights = [
            'strategic_clarity' => 0.2,
            'business_specificity' => 0.15,
            'audience_depth' => 0.15,
            'conversion_quality' => 0.2,
            'design_coherence' => 0.15,
            'tool_prompt_usability' => 0.15,
        ];

        $score = 0;
        foreach ($breakdown as $key => $value) {
            if (! is_numeric($value)) {
                continue;
            }
            $score += $value * ($weights[$key] ?? 0);
        }

        $rounded = (int) round($score);

        return [
            'quality_score' => $rounded,
            'quality_breakdown' => $breakdown,
            'quality_threshold' => $threshold,
            'quality_passed' => $rounded >= $threshold && $releaseGates['all_passed'],
        ];
    }

    private function scoreStrategicClarity(array $promptSet): int
    {
        $summary = (string) ($promptSet['design_brief_summary'] ?? '');
        $hasStrategy = isset($promptSet['conversion_strategy']['primary_goal']);

        return $summary !== '' && $hasStrategy ? 92 : 65;
    }

    private function scoreBusinessSpecificity(array $context, array $promptSet): int
    {
        $projectName = (string) ($context['project_name'] ?? '');
        $masterBrief = (string) ($promptSet['master_design_brief'] ?? '');

        if ($projectName !== '' && str_contains($masterBrief, $projectName)) {
            return 90;
        }

        return 60;
    }

    private function scoreAudienceDepth(array $context): int
    {
        $segments = $context['audience_segments'] ?? [];

        if (is_array($segments) && count($segments) >= 3) {
            return 88;
        }

        if (is_array($segments) && count($segments) >= 2) {
            return 75;
        }

        return 55;
    }

    private function scoreConversionQuality(array $promptSet): int
    {
        $elements = $promptSet['key_conversion_elements'] ?? [];
        $strategy = $promptSet['conversion_strategy'] ?? [];

        if (is_array($elements) && count($elements) >= 5 && is_array($strategy) && isset($strategy['cta_model'])) {
            return 91;
        }

        return 62;
    }

    private function scoreDesignCoherence(array $promptSet): int
    {
        $style = (string) ($promptSet['recommended_style'] ?? '');
        $palette = $promptSet['suggested_color_palette'] ?? [];
        $directions = $promptSet['design_directions'] ?? [];

        if ($style !== '' && is_array($palette) && count($palette) >= 4 && is_array($directions) && count($directions) >= 3) {
            return 90;
        }

        return 60;
    }

    private function scoreToolPromptUsability(array $promptSet): int
    {
        $galileo = $promptSet['galileo_prompts'] ?? [];
        $figma = $promptSet['figma_ai_prompts'] ?? [];
        $uizard = $promptSet['uizard_relume_prompts'] ?? [];

        if (is_array($galileo) && count($galileo) >= 2
            && is_array($figma) && count($figma) >= 2
            && is_array($uizard) && count($uizard) >= 2) {
            return 93;
        }

        return 58;
    }

    private function evaluateReleaseGates(array $promptSet): array
    {
        $promptLayers = is_array($promptSet['prompt_layers'] ?? null) ? $promptSet['prompt_layers'] : [];
        $strategicDirectionLayer = is_array($promptLayers['layer_3_strategic_direction'] ?? null)
            ? $promptLayers['layer_3_strategic_direction']
            : [];
        $conversionArchitecture = is_array($promptSet['conversion_architecture'] ?? null)
            ? $promptSet['conversion_architecture']
            : [];
        $galileoPrompt = (string) (($promptSet['galileo_prompts'][0] ?? '') ?: '');
        $figmaPrompt = (string) (($promptSet['figma_ai_prompts'][0] ?? '') ?: '');
        $relumePrompt = (string) (($promptSet['uizard_relume_prompts'][0] ?? '') ?: '');
        $uizardPrompt = (string) (($promptSet['uizard_relume_prompts'][1] ?? '') ?: '');

        $strategicDirectionKeys = [
            'information_hierarchy_user_flow',
            'conversion_psychology_framework',
            'trust_building_architecture',
            'emotional_journey_mapping',
        ];
        $strategicDirectionFilled = 0;
        foreach ($strategicDirectionKeys as $key) {
            if (is_string($strategicDirectionLayer[$key] ?? null) && trim($strategicDirectionLayer[$key]) !== '') {
                $strategicDirectionFilled++;
            }
        }

        $strategicDepthScore = (int) round(($strategicDirectionFilled / count($strategicDirectionKeys)) * 100);
        $conversionArchitectureCompleteness = count($conversionArchitecture) >= 6 ? 100 : (int) round((count($conversionArchitecture) / 6) * 100);

        $toolSignals = [
            str_contains($galileoPrompt, 'Galileo AI concept generation brief'),
            str_contains($figmaPrompt, 'Figma AI layout + component brief'),
            str_contains($relumePrompt, 'Relume wireframe structure brief'),
            str_contains($uizardPrompt, 'Uizard rapid prototype brief'),
        ];
        $toolInstructionIntegrityScore = (int) round((collect($toolSignals)->filter()->count() / 4) * 100);

        $gates = [
            'strategic_depth' => [
                'minimum_required' => 85,
                'actual' => $strategicDepthScore,
                'passed' => $strategicDepthScore >= 85,
            ],
            'conversion_architecture_completeness' => [
                'minimum_required' => 95,
                'actual' => $conversionArchitectureCompleteness,
                'passed' => $conversionArchitectureCompleteness >= 95,
            ],
            'tool_instruction_integrity' => [
                'minimum_required' => 100,
                'actual' => $toolInstructionIntegrityScore,
                'passed' => $toolInstructionIntegrityScore >= 100,
            ],
        ];

        return [
            'strategic_depth_score' => $strategicDepthScore,
            'conversion_architecture_completeness' => $conversionArchitectureCompleteness,
            'tool_instruction_integrity_score' => $toolInstructionIntegrityScore,
            'gates' => $gates,
            'all_passed' => collect($gates)->every(fn (array $gate) => $gate['passed'] === true),
        ];
    }
}
