<?php

namespace App\Services\StageTwo;

use App\Models\StageTwoDesignPrompt;
use Illuminate\Support\Collection;

class StageTwoPromptBenchmarkService
{
    public function benchmark(?int $limit = 100): array
    {
        $sampleSize = max(1, min((int) ($limit ?? 100), 500));

        $records = StageTwoDesignPrompt::query()
            ->latest()
            ->limit($sampleSize)
            ->get();

        return [
            'sample_size' => $records->count(),
            'quality' => $this->buildQualityMetrics($records),
            'latency' => $this->buildLatencyMetrics($records),
            'writeback' => $this->buildWritebackMetrics($records),
            'release_gates' => $this->buildReleaseGateMetrics($records),
            'layered_depth' => $this->buildLayeredDepthMetrics($records),
            'intake_funnel' => $this->buildIntakeFunnelMetrics($records),
            'quality_trends' => $this->buildQualityTrends(),
        ];
    }

    public function qualityTrendsByProject(): array
    {
        return $this->buildQualityTrends();
    }

    private function buildQualityMetrics(Collection $records): array
    {
        $qualityScores = $records->pluck('quality_score')->filter(fn ($score) => is_numeric($score));
        $passedCount = $records->where('quality_passed', true)->count();
        $total = max($records->count(), 1);

        return [
            'avg_quality_score' => $qualityScores->isEmpty() ? null : round($qualityScores->avg(), 2),
            'min_quality_score' => $qualityScores->isEmpty() ? null : (int) $qualityScores->min(),
            'max_quality_score' => $qualityScores->isEmpty() ? null : (int) $qualityScores->max(),
            'quality_pass_rate' => round(($passedCount / $total) * 100, 2),
        ];
    }

    private function buildLatencyMetrics(Collection $records): array
    {
        $generation = $records->pluck('generation_latency_ms')->filter(fn ($value) => is_numeric($value));
        $writeback = $records->pluck('writeback_latency_ms')->filter(fn ($value) => is_numeric($value));
        $endToEnd = $records->pluck('end_to_end_latency_ms')->filter(fn ($value) => is_numeric($value));

        return [
            'avg_generation_latency_ms' => $generation->isEmpty() ? null : (int) round($generation->avg()),
            'avg_writeback_latency_ms' => $writeback->isEmpty() ? null : (int) round($writeback->avg()),
            'avg_end_to_end_latency_ms' => $endToEnd->isEmpty() ? null : (int) round($endToEnd->avg()),
        ];
    }

    private function buildWritebackMetrics(Collection $records): array
    {
        $attempted = $records->where('writeback_attempted', true)->count();
        $successful = $records->where('writeback_success', true)->count();
        $attemptedSafeDivisor = max($attempted, 1);

        return [
            'attempted_count' => $attempted,
            'successful_count' => $successful,
            'success_rate' => round(($successful / $attemptedSafeDivisor) * 100, 2),
        ];
    }

    private function buildQualityTrends(): array
    {
        $grouped = StageTwoDesignPrompt::query()
            ->select(['source_page_id', 'project_name', 'prompt_version', 'quality_score', 'created_at'])
            ->whereNotNull('source_page_id')
            ->orderBy('source_page_id')
            ->orderBy('prompt_version')
            ->get()
            ->groupBy('source_page_id');

        $trends = [];

        foreach ($grouped as $sourcePageId => $versions) {
            /** @var Collection $versions */
            if ($versions->count() < 2) {
                continue;
            }

            $first = $versions->first();
            $last = $versions->last();
            $firstScore = is_numeric($first->quality_score) ? (int) $first->quality_score : null;
            $lastScore = is_numeric($last->quality_score) ? (int) $last->quality_score : null;

            if ($firstScore === null || $lastScore === null) {
                continue;
            }

            $trends[] = [
                'source_page_id' => $sourcePageId,
                'project_name' => $last->project_name,
                'first_prompt_version' => (int) $first->prompt_version,
                'latest_prompt_version' => (int) $last->prompt_version,
                'first_quality_score' => $firstScore,
                'latest_quality_score' => $lastScore,
                'quality_delta' => $lastScore - $firstScore,
            ];
        }

        return $trends;
    }

    private function buildReleaseGateMetrics(Collection $records): array
    {
        $total = max($records->count(), 1);
        $strategicDepthPassed = 0;
        $conversionArchitecturePassed = 0;
        $toolIntegrityPassed = 0;

        foreach ($records as $record) {
            $gates = is_array($record->quality_breakdown['release_gates'] ?? null)
                ? $record->quality_breakdown['release_gates']
                : [];
            if (($gates['strategic_depth']['passed'] ?? false) === true) {
                $strategicDepthPassed++;
            }
            if (($gates['conversion_architecture_completeness']['passed'] ?? false) === true) {
                $conversionArchitecturePassed++;
            }
            if (($gates['tool_instruction_integrity']['passed'] ?? false) === true) {
                $toolIntegrityPassed++;
            }
        }

        return [
            'strategic_depth_pass_rate' => round(($strategicDepthPassed / $total) * 100, 2),
            'conversion_architecture_pass_rate' => round(($conversionArchitecturePassed / $total) * 100, 2),
            'tool_instruction_integrity_pass_rate' => round(($toolIntegrityPassed / $total) * 100, 2),
        ];
    }

    private function buildLayeredDepthMetrics(Collection $records): array
    {
        $layeredScores = $records
            ->map(function ($record): ?int {
                $score = $record->quality_breakdown['strategic_depth_score'] ?? null;

                return is_numeric($score) ? (int) $score : null;
            })
            ->filter(fn ($value) => is_int($value));

        return [
            'avg_strategic_depth_score' => $layeredScores->isEmpty() ? null : (int) round($layeredScores->avg()),
            'min_strategic_depth_score' => $layeredScores->isEmpty() ? null : (int) $layeredScores->min(),
            'max_strategic_depth_score' => $layeredScores->isEmpty() ? null : (int) $layeredScores->max(),
        ];
    }

    private function buildIntakeFunnelMetrics(Collection $records): array
    {
        $completionRates = $records
            ->map(function ($record): ?float {
                $brief = (string) ($record->input_payload['data']['properties']['Brief']['rich_text'][0]['text']['content'] ?? '');
                if ($brief === '') {
                    return null;
                }

                $labels = [
                    'Business context:',
                    'Target audience:',
                    'Current challenges:',
                    'Main business goals:',
                    'Primary conversion goals:',
                    'Brand positioning:',
                    'Preferred aesthetic:',
                    'Must-have elements:',
                    'Things to avoid:',
                    'Brand guidelines/assets:',
                    'Competitor references:',
                ];
                $filled = 0;
                foreach ($labels as $label) {
                    $pattern = '/'.preg_quote($label, '/').'\s*(.*?)(?=\s+[A-Z][A-Za-z\- ]+:\s|$)/';
                    if (preg_match($pattern, $brief, $matches) === 1) {
                        $value = trim($matches[1] ?? '');
                        if ($value !== '' && strcasecmp($value, 'Not provided.') !== 0 && strcasecmp($value, 'Not provided') !== 0) {
                            $filled++;
                        }
                    }
                }

                return ($filled / count($labels)) * 100;
            })
            ->filter(fn ($value) => is_float($value) || is_int($value));

        return [
            'records_with_intake_context' => $completionRates->count(),
            'avg_completion_rate' => $completionRates->isEmpty() ? null : round($completionRates->avg(), 2),
            'high_completion_rate_80_plus' => $completionRates->filter(fn ($rate) => $rate >= 80)->count(),
        ];
    }
}
