<?php

namespace App\Services\BriefPreview;

class HomepageThemeTokenResolver
{
    public function resolve(array $designSystemProfile, string $brandingNotes = ''): array
    {
        $colorRoles = is_array($designSystemProfile['color_roles'] ?? null) ? $designSystemProfile['color_roles'] : [];
        $typographyScale = is_array($designSystemProfile['typography_scale'] ?? null) ? $designSystemProfile['typography_scale'] : [];

        $primary = $this->sanitizeColor($this->extractColorRole($colorRoles, ['primary', 'brand', 'accent'])) ?? '#0EA5E9';
        $secondary = $this->sanitizeColor($this->extractColorRole($colorRoles, ['secondary', 'support', 'muted'])) ?? '#1F2937';
        $background = $this->sanitizeColor($this->extractColorRole($colorRoles, ['background', 'surface'])) ?? '#F8FAFC';
        $text = $this->sanitizeColor($this->extractColorRole($colorRoles, ['text', 'foreground'])) ?? '#0F172A';

        $headingFont = $this->sanitizeFontStack((string) ($typographyScale['heading_font_family'] ?? $typographyScale['heading'] ?? 'Inter, system-ui, sans-serif'));
        $bodyFont = $this->sanitizeFontStack((string) ($typographyScale['body_font_family'] ?? $typographyScale['body'] ?? 'Inter, system-ui, sans-serif'));

        $radius = '16px';
        $shadow = '0 8px 30px rgba(15, 23, 42, 0.08)';

        if (str_contains(strtolower($brandingNotes), 'minimal')) {
            $radius = '12px';
        }

        return [
            'colors' => [
                'primary' => $primary,
                'secondary' => $secondary,
                'background' => $background,
                'text' => $text,
                'surface' => '#FFFFFF',
            ],
            'typography' => [
                'heading_font' => $headingFont,
                'body_font' => $bodyFont,
            ],
            'effects' => [
                'radius' => $radius,
                'shadow' => $shadow,
            ],
        ];
    }

    private function extractColorRole(array $colorRoles, array $candidateKeys): ?string
    {
        foreach ($candidateKeys as $candidateKey) {
            foreach ($colorRoles as $role => $value) {
                if (! is_string($role)) {
                    continue;
                }

                if (strtolower($role) !== strtolower($candidateKey)) {
                    continue;
                }

                if (is_string($value)) {
                    return $value;
                }

                if (is_array($value)) {
                    foreach (['hex', 'value', 'color'] as $nestedKey) {
                        $nestedValue = $value[$nestedKey] ?? null;
                        if (is_string($nestedValue) && $nestedValue !== '') {
                            return $nestedValue;
                        }
                    }
                }
            }
        }

        return null;
    }

    private function sanitizeColor(?string $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        if (preg_match('/^#[0-9A-Fa-f]{3,8}$/', $trimmed) === 1) {
            return $trimmed;
        }

        return null;
    }

    private function sanitizeFontStack(string $fontStack): string
    {
        $cleaned = preg_replace('/[^A-Za-z0-9,\-\s"\']/', '', $fontStack);
        $trimmed = trim((string) $cleaned);

        return $trimmed !== '' ? $trimmed : 'Inter, system-ui, sans-serif';
    }
}
