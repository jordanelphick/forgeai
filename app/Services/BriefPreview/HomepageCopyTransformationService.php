<?php

namespace App\Services\BriefPreview;

class HomepageCopyTransformationService
{
    public function transformHero(
        string $businessName,
        string $targetAudience,
        array $primaryGoals,
        array $auditHighlights,
        ?string $sourceSnippet = null
    ): array
    {
        $topGoal = $primaryGoals[0] ?? 'Increase qualified enquiries';
        $riskToAddress = $auditHighlights[0] ?? 'clarity and conversion friction';
        $supportingGoal = $primaryGoals[1] ?? 'build trust faster';
        $snippet = trim((string) $sourceSnippet);

        $subheadline = "For {$targetAudience}: clear messaging, stronger trust signals, and a conversion flow aligned to {$topGoal} and {$supportingGoal}.";
        if ($snippet !== '') {
            $subheadline = "{$subheadline} Inspired by existing client language: \"{$snippet}\".";
        }

        return [
            'headline' => "{$businessName} helps {$targetAudience} achieve results with confidence",
            'subheadline' => $subheadline,
            'primary_cta' => 'Book Your Consultation',
            'secondary_cta' => 'See How It Works',
            'proof_line' => "This proposed homepage resolves {$riskToAddress} and prioritizes measurable conversion outcomes.",
        ];
    }

    public function transformValuePropositions(array $serviceCards, array $primaryGoals, string $targetAudience): array
    {
        $goalA = $primaryGoals[0] ?? 'lead quality';
        $goalB = $primaryGoals[1] ?? 'conversion confidence';

        $items = [
            [
                'title' => 'Clear value for the right audience',
                'description' => "Homepage messaging now speaks directly to {$targetAudience} and supports {$goalA}.",
            ],
            [
                'title' => 'Trust-first conversion journey',
                'description' => "Content sequence addresses objections early to improve {$goalB}.",
            ],
            [
                'title' => 'Service pathways by intent',
                'description' => 'Navigation and section structure guide visitors to their best-fit service quickly.',
            ],
        ];

        if ($serviceCards !== []) {
            $items[2]['description'] = 'Prioritizes existing high-value services in the homepage architecture.';
        }

        return $items;
    }

    public function transformServiceCardsForAudience(array $serviceCards, string $targetAudience, array $primaryGoals): array
    {
        if ($serviceCards === []) {
            return [];
        }

        $goal = $primaryGoals[0] ?? 'better outcomes';
        $cards = [];

        foreach ($serviceCards as $serviceCard) {
            $title = trim((string) ($serviceCard['title'] ?? 'Service'));
            $description = trim((string) ($serviceCard['description'] ?? ''));

            $cards[] = [
                'title' => $title,
                'description' => $description !== ''
                    ? "{$description} Designed for {$targetAudience} to achieve {$goal}."
                    : "Tailored for {$targetAudience} with clear delivery outcomes.",
            ];
        }

        return $cards;
    }
}
