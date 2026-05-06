<?php

namespace App\Services\BriefPreview;

class HomepageDesignSynthesisService
{
    public function synthesize(array $input): array
    {
        $primaryGoals = is_array($input['primary_goals'] ?? null) ? $input['primary_goals'] : [];
        $auditHighlights = is_array($input['audit_highlights'] ?? null) ? $input['audit_highlights'] : [];
        $targetAudience = trim((string) ($input['target_audience'] ?? 'ideal customers'));
        $businessName = trim((string) ($input['business_name'] ?? 'the business'));

        $layoutVariant = $this->resolveLayoutVariant($targetAudience, $primaryGoals);

        $sectionPlan = [
            $this->buildSectionIntent(
                'hero',
                'Hero and primary CTA',
                $primaryGoals[0] ?? 'Increase qualified enquiries',
                'Clarify value proposition and direct users to one high-intent action quickly.'
            ),
            $this->buildSectionIntent(
                'proof',
                'Trust and proof section',
                $primaryGoals[1] ?? 'Improve trust and conversion clarity',
                'Address credibility gaps observed in existing audit findings before key CTAs.'
            ),
            $this->buildSectionIntent(
                'services',
                'Service pathway section',
                $primaryGoals[0] ?? 'Increase qualified enquiries',
                'Present services by visitor intent to reduce confusion and drop-off.'
            ),
            $this->buildSectionIntent(
                'conversion',
                'Conversion CTA block',
                $primaryGoals[0] ?? 'Increase qualified enquiries',
                'Reinforce next-step CTA with clear outcome framing and objection handling.'
            ),
        ];

        return [
            'design_direction' => [
                'structure_summary' => "Custom {$layoutVariant['name']} layout synthesized for {$businessName} and tailored to {$targetAudience}.",
                'audit_focus' => array_slice($auditHighlights, 0, 3),
                'layout_variant' => $layoutVariant,
            ],
            'section_plan' => $sectionPlan,
        ];
    }

    private function buildSectionIntent(string $sectionKey, string $sectionLabel, string $goalTarget, string $rationale): array
    {
        return [
            'section_key' => $sectionKey,
            'section_label' => $sectionLabel,
            'improvement_intent' => [
                'goal_target' => $goalTarget,
                'rationale' => $rationale,
            ],
            'visible_rationale' => "{$sectionLabel}: {$rationale}",
        ];
    }

    private function resolveLayoutVariant(string $targetAudience, array $primaryGoals): array
    {
        $audience = strtolower($targetAudience);
        $goals = strtolower(implode(' ', $primaryGoals));

        if (str_contains($audience, 'family') || str_contains($audience, 'consumer')) {
            return [
                'name' => 'story-led trust builder',
                'hero_style' => 'split-media',
                'section_order' => ['hero', 'proof', 'services', 'conversion'],
            ];
        }

        if (str_contains($audience, 'decision maker') || str_contains($audience, 'b2b') || str_contains($goals, 'qualified')) {
            return [
                'name' => 'proof-first conversion architecture',
                'hero_style' => 'headline-metrics',
                'section_order' => ['hero', 'services', 'proof', 'conversion'],
            ];
        }

        return [
            'name' => 'custom conversion narrative',
            'hero_style' => 'value-journey',
            'section_order' => ['hero', 'proof', 'services', 'conversion'],
        ];
    }
}
