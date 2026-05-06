<?php

namespace App\Services\WebsiteIntelligence;

class WebsiteDesignExtractionService
{
    public function extract(array $pages): array
    {
        $colors = [];
        $fontFamilies = [];
        $components = [];

        foreach ($pages as $page) {
            $html = (string) ($page['html'] ?? '');

            preg_match_all('/#(?:[A-Fa-f0-9]{3}|[A-Fa-f0-9]{6}|[A-Fa-f0-9]{8})\b/', $html, $hexMatches);
            foreach ($hexMatches[0] ?? [] as $hexColor) {
                $colors[] = strtoupper($hexColor);
            }

            preg_match_all('/font-family\s*:\s*([^;"}]+)/i', $html, $fontMatches);
            foreach ($fontMatches[1] ?? [] as $fontValue) {
                $fontFamilies[] = trim((string) $fontValue, " \t\n\r\0\x0B'\"");
            }

            $components = array_merge($components, $this->detectUiComponents($html));
        }

        return [
            'colors' => array_values(array_slice(array_unique($colors), 0, 24)),
            'font_families' => array_values(array_slice(array_unique($fontFamilies), 0, 12)),
            'ui_components' => array_values(array_unique($components)),
            'design_system_profile' => [
                'color_roles' => $this->inferColorRoles($colors),
                'typography_scale' => $this->inferTypographyScale($pages),
                'spacing_scale' => ['4', '8', '12', '16', '24', '32'],
                'component_variants' => array_values(array_unique($components)),
            ],
        ];
    }

    private function detectUiComponents(string $html): array
    {
        $components = [];
        $componentPatterns = [
            'navigation' => '/<nav\b/i',
            'hero' => '/hero/i',
            'cards' => '/card/i',
            'cta' => '/call-to-action|cta/i',
            'testimonials' => '/testimonial/i',
            'pricing' => '/pricing|price-table|package/i',
            'forms' => '/<form\b/i',
            'footer' => '/<footer\b/i',
        ];

        foreach ($componentPatterns as $component => $pattern) {
            if (preg_match($pattern, $html) === 1) {
                $components[] = $component;
            }
        }

        return $components;
    }

    private function inferColorRoles(array $colors): array
    {
        $unique = array_values(array_unique($colors));

        return [
            'primary' => $unique[0] ?? null,
            'secondary' => $unique[1] ?? null,
            'accent' => $unique[2] ?? null,
        ];
    }

    private function inferTypographyScale(array $pages): array
    {
        $sizes = [];
        foreach ($pages as $page) {
            $html = (string) ($page['html'] ?? '');
            preg_match_all('/font-size\s*:\s*([0-9.]+(?:px|rem|em))/i', $html, $matches);
            foreach ($matches[1] ?? [] as $size) {
                $sizes[] = strtolower((string) $size);
            }
        }

        return array_values(array_slice(array_unique($sizes), 0, 12));
    }
}
