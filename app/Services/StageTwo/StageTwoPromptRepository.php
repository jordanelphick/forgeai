<?php

namespace App\Services\StageTwo;

use App\Models\StageTwoDesignPrompt;
use Illuminate\Support\Str;

class StageTwoPromptRepository
{
    public function nextPromptVersion(?string $sourcePageId): int
    {
        if (! is_string($sourcePageId) || $sourcePageId === '') {
            return 1;
        }

        $latest = StageTwoDesignPrompt::query()
            ->where('source_page_id', $sourcePageId)
            ->max('prompt_version');

        return is_numeric($latest) ? ((int) $latest + 1) : 1;
    }

    public function store(array $context, array $promptSet, array $inputPayload, array $quality, array $operationalMetrics = []): array
    {
        $stageId = (string) Str::ulid();
        $promptVersion = $this->nextPromptVersion($context['source_page_id']);

        StageTwoDesignPrompt::query()->create([
            'stage_id' => $stageId,
            'source_page_id' => $context['source_page_id'],
            'project_name' => $context['project_name'],
            'status' => $context['status'],
            'recommended_style' => $promptSet['recommended_style'],
            'priority_pages' => $promptSet['priority_pages'],
            'suggested_color_palette' => $promptSet['suggested_color_palette'],
            'key_conversion_elements' => $promptSet['key_conversion_elements'],
            'galileo_prompts' => $promptSet['galileo_prompts'],
            'figma_ai_prompts' => $promptSet['figma_ai_prompts'],
            'uizard_relume_prompts' => $promptSet['uizard_relume_prompts'],
            'master_design_brief' => $promptSet['master_design_brief'],
            'input_payload' => $inputPayload,
            'prompt_version' => $promptVersion,
            'strategy_summary' => $context['strategy_summary'],
            'assumptions' => $context['assumptions'],
            'missing_inputs' => $context['missing_inputs'],
            'audience_segments' => $context['audience_segments'],
            'conversion_strategy' => $promptSet['conversion_strategy'],
            'prompt_layers' => $promptSet['prompt_layers'] ?? null,
            'design_directions' => $promptSet['design_directions'],
            'generation_mode' => $quality['quality_passed'] ? 'rules_quality_checked' : 'rules_quality_enhanced',
            'quality_score' => $quality['quality_score'],
            'quality_breakdown' => $quality['quality_breakdown'],
            'quality_threshold' => $quality['quality_threshold'],
            'quality_passed' => $quality['quality_passed'],
            'critique_notes' => $quality['critique_notes'],
            'generation_iterations' => $quality['generation_iterations'],
            'generation_latency_ms' => $operationalMetrics['generation_latency_ms'] ?? null,
            'writeback_latency_ms' => $operationalMetrics['writeback_latency_ms'] ?? null,
            'end_to_end_latency_ms' => $operationalMetrics['end_to_end_latency_ms'] ?? null,
            'writeback_attempted' => $operationalMetrics['writeback_attempted'] ?? false,
            'writeback_success' => $operationalMetrics['writeback_success'] ?? false,
        ]);

        return [
            'stage_id' => $stageId,
            'prompt_version' => $promptVersion,
        ];
    }
}
