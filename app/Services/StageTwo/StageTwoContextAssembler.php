<?php

namespace App\Services\StageTwo;

use Illuminate\Support\Str;

class StageTwoContextAssembler
{
    public function resolvePayload(array $payload): array
    {
        if (isset($payload['body']) && is_array($payload['body'])) {
            return $payload['body'];
        }

        return $payload;
    }

    public function buildContext(array $notionData): array
    {
        $projectName = $this->extractProjectName($notionData);
        $briefText = $this->extractBriefText($notionData);
        $industry = $this->inferIndustry($briefText, $projectName);

        return [
            'source_page_id' => $notionData['id'] ?? null,
            'project_name' => $projectName,
            'status' => $this->extractStatus($notionData),
            'brief_text' => $briefText,
            'sitemap_text' => $this->extractSitemapText($notionData),
            'client_text' => $this->extractClientText($notionData),
            'industry' => $industry,
            'strategy_summary' => "Design strategy for {$projectName} in {$industry} prioritizing conversion and trust outcomes.",
            'audience_segments' => $this->inferAudienceSegments($industry),
            'assumptions' => $this->inferAssumptions($notionData, $industry),
            'missing_inputs' => $this->inferMissingInputs($notionData),
            'business_context_objectives' => $this->extractLabeledBriefField($briefText, 'Main business goals'),
            'audience_psychology_triggers' => $this->extractLabeledBriefField($briefText, 'Target audience'),
            'competitive_landscape_differentiation' => $this->extractLabeledBriefField($briefText, 'Competitor references'),
            'brand_positioning_tone_of_voice' => $this->extractLabeledBriefField($briefText, 'Brand positioning'),
            'technical_conversion_constraints' => $this->extractLabeledBriefField($briefText, 'Current challenges'),
        ];
    }

    private function extractProjectName(array $notionData): string
    {
        $title =
            $notionData['properties']['Project Name']['title'][0]['text']['content'] ??
            $notionData['properties']['Project Name']['title'][0]['plain_text'] ??
            $notionData['Project Name'] ??
            $notionData['project_name'] ??
            null;

        return is_string($title) && trim($title) !== '' ? trim($title) : 'Untitled Project';
    }

    private function extractStatus(array $notionData): ?string
    {
        $status = $notionData['properties']['Status']['select']['name'] ?? null;

        return is_string($status) ? $status : null;
    }

    private function extractBriefText(array $notionData): string
    {
        $items = $notionData['properties']['Brief']['rich_text'] ?? [];
        $text = $this->flattenRichText($items);

        return $text !== '' ? $text : 'No brief text provided.';
    }

    private function extractSitemapText(array $notionData): string
    {
        $items = $notionData['properties']['Sitemap']['rich_text'] ?? [];
        $text = $this->flattenRichText($items);

        return $text !== '' ? $text : 'No sitemap provided.';
    }

    private function extractClientText(array $notionData): string
    {
        $items = $notionData['properties']['Client']['rich_text'] ?? [];
        $text = $this->flattenRichText($items);

        return $text !== '' ? $text : 'No client contact provided.';
    }

    private function flattenRichText(array $items): string
    {
        $segments = [];

        foreach ($items as $item) {
            $segments[] = $item['plain_text'] ?? $item['text']['content'] ?? '';
        }

        return trim(implode('', $segments));
    }

    private function inferIndustry(string $briefText, string $projectName): string
    {
        $source = Str::lower($briefText . ' ' . $projectName);

        return match (true) {
            Str::contains($source, ['wedding', 'venue', 'events']) => 'Wedding & Events',
            Str::contains($source, ['medical', 'clinic', 'dental', 'health']) => 'Healthcare',
            Str::contains($source, ['retail', 'ecommerce', 'shop']) => 'Ecommerce Retail',
            Str::contains($source, ['law', 'legal']) => 'Legal Services',
            Str::contains($source, ['construction', 'builder', 'trade']) => 'Construction',
            default => 'Professional Services',
        };
    }

    private function inferAudienceSegments(string $industry): array
    {
        return match ($industry) {
            'Wedding & Events' => ['Engaged couples', 'Family decision-makers', 'Destination wedding planners'],
            'Healthcare' => ['New patients', 'Returning patients', 'Caregivers'],
            'Ecommerce Retail' => ['First-time buyers', 'Returning customers', 'High-intent deal seekers'],
            default => ['Primary decision-makers', 'Prospective customers', 'Returning customers'],
        };
    }

    private function inferAssumptions(array $notionData, string $industry): array
    {
        return [
            "Project is in Stage 2 and requires rapid concept generation.",
            "Industry context derived as {$industry}.",
            'Primary objective is conversion-oriented web experience.',
            'Client expects mobile and desktop design outputs.',
        ];
    }

    private function inferMissingInputs(array $notionData): array
    {
        $missing = [];
        $properties = $notionData['properties'] ?? [];

        if (! isset($properties['Brief'])) {
            $missing[] = 'Brief';
        }
        if (! isset($properties['Sitemap'])) {
            $missing[] = 'Sitemap';
        }
        if (! isset($properties['Client'])) {
            $missing[] = 'Client';
        }

        return $missing;
    }

    private function extractLabeledBriefField(string $briefText, string $label): ?string
    {
        if ($briefText === '' || $briefText === 'No brief text provided.') {
            return null;
        }

        $pattern = '/'.preg_quote($label, '/').':\s*(.*?)(?=\s+[A-Z][A-Za-z ]+:\s|$)/i';
        if (preg_match($pattern, $briefText, $matches) !== 1) {
            return null;
        }

        $value = trim($matches[1] ?? '');

        return $value !== '' && strcasecmp($value, 'Not provided') !== 0 ? $value : null;
    }
}
