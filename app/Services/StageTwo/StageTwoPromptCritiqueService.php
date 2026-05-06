<?php

namespace App\Services\StageTwo;

class StageTwoPromptCritiqueService
{
    public function critique(array $context, array $promptSet): array
    {
        $notes = [];
        $revised = $promptSet;

        if (($revised['galileo_prompts'] ?? []) === []) {
            $revised['galileo_prompts'] = [
                "Create 3 conversion-focused concepts for {$context['project_name']} with clear CTA and trust signaling.",
            ];
            $notes[] = 'Added fallback Galileo prompt due to missing prompt entries.';
        }

        if (($revised['figma_ai_prompts'] ?? []) === []) {
            $revised['figma_ai_prompts'] = [
                "Generate responsive Figma layouts for {$context['project_name']} with reusable component blocks.",
            ];
            $notes[] = 'Added fallback Figma prompt due to missing prompt entries.';
        }

        if (($revised['uizard_relume_prompts'] ?? []) === []) {
            $revised['uizard_relume_prompts'] = [
                "Generate wireframes for core conversion pages of {$context['project_name']}.",
            ];
            $notes[] = 'Added fallback Uizard/Relume prompt due to missing prompt entries.';
        }

        if (empty($revised['key_conversion_elements'])) {
            $revised['key_conversion_elements'] = [
                'Primary CTA above the fold',
                'Trust and proof block',
                'Lead capture form',
            ];
            $notes[] = 'Injected baseline conversion elements.';
        }

        if (empty($revised['conversion_strategy']['primary_goal'])) {
            $revised['conversion_strategy']['primary_goal'] = 'Drive qualified leads and reduce decision friction.';
            $notes[] = 'Added default conversion primary goal.';
        }

        if (empty($revised['prompt_bundle'])) {
            $revised['prompt_bundle'] = [
                'figma_prompt' => $revised['figma_ai_prompts'][0] ?? '',
                'galileo_prompt' => $revised['galileo_prompts'][0] ?? '',
                'relume_prompt' => $revised['uizard_relume_prompts'][0] ?? '',
                'moonchild_prompt' => $revised['uizard_relume_prompts'][1] ?? ($revised['uizard_relume_prompts'][0] ?? ''),
                'design_direction_prompt' => $revised['design_directions'][0] ?? '',
            ];
            $notes[] = 'Rebuilt prompt_bundle for compatibility.';
        }

        if ($notes === []) {
            $notes[] = 'No critique corrections required; prompt set met baseline structure.';
        }

        return [
            'prompt_set' => $revised,
            'critique_notes' => $notes,
        ];
    }

    public function enforceThresholdEnhancements(array $context, array $promptSet): array
    {
        $enhanced = $promptSet;
        $enhanced['design_brief_summary'] = ($enhanced['design_brief_summary'] ?? '')
            . " Include explicit conversion KPI targets and measurable section-level success signals.";

        $enhanced['galileo_prompts'][] = "Add a variant emphasizing value proposition clarity, objection handling, and trust hierarchy for {$context['project_name']}.";
        $enhanced['figma_ai_prompts'][] = "Provide a component state matrix (default/hover/active) for CTA, forms, testimonials, and social proof blocks.";
        $enhanced['uizard_relume_prompts'][] = "Include annotated low-fidelity variants for A/B testing hero CTA framing.";

        return $enhanced;
    }
}
