<?php

namespace App\Services\BriefPreview;

class HomepagePreviewChatEditService
{
    public function apply(array $previewPayload, string $message): array
    {
        $instruction = trim($message);
        if ($instruction === '') {
            return $previewPayload;
        }

        $updatedPayload = $previewPayload;

        $updatedPayload['chat_edits'] = is_array($updatedPayload['chat_edits'] ?? null)
            ? $updatedPayload['chat_edits']
            : [];
        $updatedPayload['chat_edits'][] = [
            'message' => $instruction,
            'applied_at' => now()->toIso8601String(),
        ];

        $instructionParts = preg_split('/[\n;]+/', $instruction) ?: [];

        foreach ($instructionParts as $instructionPart) {
            $part = trim($instructionPart);
            if ($part === '') {
                continue;
            }

            $normalized = strtolower($part);

            $this->applyTextFieldUpdate($updatedPayload, $part, $normalized, 'headline', ['hero', 'headline']);
            $this->applyTextFieldUpdate($updatedPayload, $part, $normalized, 'subheadline', ['hero', 'subheadline']);
            $this->applyTextFieldUpdate($updatedPayload, $part, $normalized, 'primary cta', ['hero', 'primary_cta']);
            $this->applyTextFieldUpdate($updatedPayload, $part, $normalized, 'secondary cta', ['hero', 'secondary_cta']);

            if (preg_match('/(?:primary color|brand color|accent color)\s*[:=]?\s*(#[0-9a-fA-F]{3,8})/', $part, $matches) === 1) {
                $updatedPayload['theme_tokens']['colors']['primary'] = $matches[1];
            }

            if (preg_match('/(?:secondary color)\s*[:=]?\s*(#[0-9a-fA-F]{3,8})/', $part, $matches) === 1) {
                $updatedPayload['theme_tokens']['colors']['secondary'] = $matches[1];
            }

            if (preg_match('/(?:background color)\s*[:=]?\s*(#[0-9a-fA-F]{3,8})/', $part, $matches) === 1) {
                $updatedPayload['theme_tokens']['colors']['background'] = $matches[1];
            }

            if (preg_match('/(?:text color)\s*[:=]?\s*(#[0-9a-fA-F]{3,8})/', $part, $matches) === 1) {
                $updatedPayload['theme_tokens']['colors']['text'] = $matches[1];
            }

            if (preg_match('/(?:hero image|image|replace image)\s*[:=]?\s*(https?:\/\/\S+)/i', $part, $matches) === 1) {
                $updatedPayload['hero']['hero_image_asset_url'] = trim($matches[1]);
            }

            if (preg_match('/(?:logo image|logo)\s*[:=]?\s*(https?:\/\/\S+)/i', $part, $matches) === 1) {
                $updatedPayload['hero']['logo_asset_url'] = trim($matches[1]);
            }

            if (preg_match('/(?:video|hero video)\s*[:=]?\s*(https?:\/\/\S+)/i', $part, $matches) === 1) {
                $updatedPayload['hero']['hero_video_url'] = trim($matches[1]);
            }

            if (str_contains($normalized, 'remove video')) {
                $updatedPayload['hero']['hero_video_url'] = null;
            }

            if (str_contains($normalized, 'more professional tone')) {
                $updatedPayload['hero']['subheadline'] = 'Crafted with a clear, professional structure to build confidence and drive qualified action.';
            } elseif (str_contains($normalized, 'more friendly tone')) {
                $updatedPayload['hero']['subheadline'] = 'Designed to feel welcoming and easy to follow while guiding visitors to the right next step.';
            }

            if (str_contains($normalized, 'add testimonial') || str_contains($normalized, 'add social proof')) {
                $updatedPayload['improvement_focus']['items'][] = 'Added stronger social proof and testimonial placement near key conversion points.';
                $updatedPayload['improvement_focus']['items'] = array_values(array_unique($updatedPayload['improvement_focus']['items']));
            }
        }

        return $updatedPayload;
    }

    private function applyTextFieldUpdate(array &$payload, string $instruction, string $normalizedInstruction, string $fieldLabel, array $path): void
    {
        if (! str_contains($normalizedInstruction, $fieldLabel)) {
            return;
        }

        if (preg_match('/(?:' . preg_quote($fieldLabel, '/') . ')\s*[:=]\s*(.+)$/i', $instruction, $matches) !== 1) {
            return;
        }

        $value = trim($matches[1]);
        if ($value === '') {
            return;
        }

        data_set($payload, implode('.', $path), $value);
    }
}
