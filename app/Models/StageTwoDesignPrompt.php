<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StageTwoDesignPrompt extends Model
{
    protected $fillable = [
        'stage_id',
        'source_page_id',
        'project_name',
        'status',
        'strategy_summary',
        'assumptions',
        'missing_inputs',
        'audience_segments',
        'recommended_style',
        'priority_pages',
        'suggested_color_palette',
        'key_conversion_elements',
        'conversion_strategy',
        'prompt_layers',
        'galileo_prompts',
        'figma_ai_prompts',
        'uizard_relume_prompts',
        'design_directions',
        'master_design_brief',
        'input_payload',
        'generation_mode',
        'quality_score',
        'quality_breakdown',
        'quality_threshold',
        'quality_passed',
        'critique_notes',
        'generation_iterations',
        'generation_latency_ms',
        'writeback_latency_ms',
        'end_to_end_latency_ms',
        'writeback_attempted',
        'writeback_success',
        'prompt_version',
    ];

    protected function casts(): array
    {
        return [
            'priority_pages' => 'array',
            'suggested_color_palette' => 'array',
            'key_conversion_elements' => 'array',
            'assumptions' => 'array',
            'missing_inputs' => 'array',
            'audience_segments' => 'array',
            'conversion_strategy' => 'array',
            'prompt_layers' => 'array',
            'galileo_prompts' => 'array',
            'figma_ai_prompts' => 'array',
            'uizard_relume_prompts' => 'array',
            'design_directions' => 'array',
            'input_payload' => 'array',
            'quality_breakdown' => 'array',
            'quality_passed' => 'boolean',
            'critique_notes' => 'array',
            'writeback_attempted' => 'boolean',
            'writeback_success' => 'boolean',
        ];
    }
}
