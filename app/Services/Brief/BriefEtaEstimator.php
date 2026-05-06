<?php

namespace App\Services\Brief;

class BriefEtaEstimator
{
    public function estimateInitialSeconds(array $intakePayload): int
    {
        $baseSeconds = 420;
        $hasWebsiteUrl = is_string($intakePayload['website_url'] ?? null) && trim((string) $intakePayload['website_url']) !== '';
        $goalsLength = mb_strlen(trim((string) ($intakePayload['goals'] ?? '')));
        $transcriptLength = mb_strlen(trim((string) ($intakePayload['transcript'] ?? '')));

        if ($hasWebsiteUrl) {
            $baseSeconds += 240;
        }

        if ($goalsLength > 240) {
            $baseSeconds += 60;
        }

        if ($transcriptLength > 600) {
            $baseSeconds += 60;
        }

        return max(300, $baseSeconds);
    }

    public function estimateRemainingSeconds(int $initialSeconds, int $progressPercent, int $elapsedSeconds): int
    {
        $safeProgress = max(1, min(99, $progressPercent));
        $estimatedTotalFromProgress = (int) ceil(($elapsedSeconds * 100) / $safeProgress);
        $blendedTotal = (int) ceil(($initialSeconds * 0.55) + ($estimatedTotalFromProgress * 0.45));
        $remaining = $blendedTotal - $elapsedSeconds;

        return max(15, $remaining);
    }

    public function applyCooldownPenalty(int $remainingSeconds, int $cooldownSeconds): int
    {
        if ($cooldownSeconds <= 0) {
            return $remainingSeconds;
        }

        return max(15, $remainingSeconds + $cooldownSeconds);
    }

    public function confidenceForProgress(int $progressPercent): string
    {
        if ($progressPercent >= 75) {
            return 'high';
        }

        if ($progressPercent >= 35) {
            return 'medium';
        }

        return 'low';
    }
}
