<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GenerateDesignPromptsTest extends TestCase
{
    use RefreshDatabase;

    public function test_generate_design_prompts_requires_data_payload(): void
    {
        $response = $this->postJson('/api/generate-design-prompts', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['data']);
    }

    public function test_generate_design_prompts_returns_prompt_bundle_for_n8n_data_shape(): void
    {
        $response = $this->postJson('/api/generate-design-prompts', [
            'data' => [
                'id' => 'abc123',
                'properties' => [
                    'Project Name' => [
                        'title' => [
                            ['text' => ['content' => 'White Barn Pokolbin']],
                        ],
                    ],
                    'Status' => [
                        'select' => [
                            'name' => 'Design',
                        ],
                    ],
                    'Brief' => [
                        'rich_text' => [
                            ['text' => ['content' => 'All-inclusive wedding destination brand positioning.']],
                        ],
                    ],
                    'Sitemap' => [
                        'rich_text' => [
                            ['text' => ['content' => 'Home > Packages > Gallery > Contact']],
                        ],
                    ],
                    'Client' => [
                        'rich_text' => [
                            ['text' => ['content' => 'bookings@whitebarn.com.au']],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('project_name', 'White Barn Pokolbin');
        $response->assertJsonPath('status', 'Design');
        $response->assertJsonPath('source_page_id', 'abc123');
        $response->assertJsonStructure([
            'stage',
            'stage_id',
            'project_name',
            'design_brief_summary',
            'galileo_prompts',
            'figma_ai_prompts',
            'uizard_relume_prompts',
            'master_design_brief',
            'design_directions',
            'recommended_style',
            'priority_pages',
            'suggested_color_palette',
            'key_conversion_elements',
            'design_system_guidance',
            'conversion_architecture',
            'prompt_version',
            'prompt_layers' => [
                'layer_1_role_expertise',
                'layer_2_deep_context_analysis',
                'layer_3_strategic_direction',
                'layer_4_visual_aesthetic_strategy',
                'layer_5_tool_specific_optimization',
            ],
            'quality_score',
            'quality_threshold',
            'quality_passed',
            'quality_breakdown',
            'release_gates',
            'critique_notes',
            'generation_iterations',
            'status',
            'source_page_id',
            'input_fingerprint',
            'prompt_bundle' => [
                'figma_prompt',
                'galileo_prompt',
                'relume_prompt',
                'moonchild_prompt',
                'design_direction_prompt',
            ],
            'deliverables',
            'component_library_suggestions',
            'operational_metrics' => [
                'generation_latency_ms',
                'writeback_latency_ms',
                'end_to_end_latency_ms',
                'writeback_attempted',
                'writeback_success',
            ],
            'next_action',
        ]);
        $response->assertJsonPath('prompt_version', 1);
        $response->assertJsonPath('quality_threshold', 80);
        $response->assertJsonPath('quality_passed', true);
        $response->assertJsonPath('operational_metrics.writeback_attempted', true);
        $response->assertJsonPath('input_fingerprint', fn (string $value) => strlen($value) === 64);
        $response->assertJsonPath('prompt_layers.layer_1_role_expertise.persona', 'Senior product designer with 15+ years of conversion-focused digital product experience.');
        $response->assertJsonPath('release_gates.strategic_depth.passed', true);
        $response->assertJsonPath('release_gates.conversion_architecture_completeness.passed', true);
        $response->assertJsonPath('release_gates.tool_instruction_integrity.passed', true);
        $response->assertJsonPath('galileo_prompts.0', fn (string $value) => str_contains($value, 'Galileo AI concept generation brief'));
        $response->assertJsonPath('figma_ai_prompts.0', fn (string $value) => str_contains($value, 'Figma AI layout + component brief'));
        $response->assertJsonPath('uizard_relume_prompts.0', fn (string $value) => str_contains($value, 'Relume wireframe structure brief'));
        $response->assertJsonPath('uizard_relume_prompts.1', fn (string $value) => str_contains($value, 'Uizard rapid prototype brief'));
        $response->assertJsonCount(6, 'conversion_architecture');
        $response->assertJsonCount(2, 'galileo_prompts');
        $response->assertJsonCount(2, 'figma_ai_prompts');
    }

    public function test_generate_design_prompts_supports_nested_body_payload_shape(): void
    {
        $response = $this->postJson('/api/generate-design-prompts', [
            'body' => [
                'data' => [
                    'properties' => [
                        'Project Name' => [
                            'title' => [
                                ['text' => ['content' => 'Mraz-Boyle Co']],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('project_name', 'Mraz-Boyle Co');
    }

    public function test_generate_design_prompts_versions_increment_for_same_source_page(): void
    {
        $payload = [
            'data' => [
                'id' => 'same-page-id',
                'properties' => [
                    'Project Name' => [
                        'title' => [
                            ['text' => ['content' => 'Versioned Project']],
                        ],
                    ],
                ],
            ],
        ];

        $first = $this->postJson('/api/generate-design-prompts', $payload);
        $second = $this->postJson('/api/generate-design-prompts', $payload);

        $first->assertOk();
        $second->assertOk();
        $first->assertJsonPath('prompt_version', 1);
        $second->assertJsonPath('prompt_version', 2);

        $this->assertDatabaseCount('stage_two_design_prompts', 2);
        $this->assertDatabaseHas('stage_two_design_prompts', [
            'source_page_id' => 'same-page-id',
            'prompt_version' => 2,
            'quality_threshold' => 80,
            'quality_passed' => 1,
            'writeback_attempted' => 1,
        ]);
    }

    public function test_generate_design_prompts_uses_project_context_fallbacks_when_fields_are_missing(): void
    {
        $response = $this->postJson('/api/generate-design-prompts', [
            'data' => [
                'id' => 'fallback-page-id',
                'properties' => [
                    'Project Name' => [
                        'title' => [],
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('project_name', 'Untitled Project');
        $response->assertJsonPath('recommended_style', 'Clean professional with modern trust-focused conversion design');
        $response->assertJsonCount(2, 'uizard_relume_prompts');
        $response->assertJsonPath('quality_passed', true);
    }

    public function test_design_prompts_history_endpoint_returns_saved_records(): void
    {
        $this->postJson('/api/generate-design-prompts', [
            'data' => [
                'id' => 'history-page-id',
                'properties' => [
                    'Project Name' => [
                        'title' => [
                            ['text' => ['content' => 'History Project']],
                        ],
                    ],
                    'Status' => [
                        'select' => [
                            'name' => 'Design',
                        ],
                    ],
                ],
            ],
        ])->assertOk();

        $history = $this->getJson('/api/design-prompts-history');

        $history->assertOk();
        $history->assertJsonPath('count', 1);
        $history->assertJsonPath('records.0.project_name', 'History Project');
        $history->assertJsonPath('records.0.prompt_version', 1);
    }

    public function test_design_prompts_metrics_endpoint_returns_report(): void
    {
        $payload = [
            'data' => [
                'id' => 'metrics-page-id',
                'properties' => [
                    'Project Name' => [
                        'title' => [
                            ['text' => ['content' => 'Metrics Project']],
                        ],
                    ],
                ],
            ],
        ];

        $this->postJson('/api/generate-design-prompts', $payload)->assertOk();
        $this->postJson('/api/generate-design-prompts', $payload)->assertOk();

        $response = $this->getJson('/api/design-prompts-metrics?limit=10');

        $response->assertOk();
        $response->assertJsonPath('stage', 'Stage 2: Metrics');
        $response->assertJsonStructure([
            'stage',
            'report' => [
                'sample_size',
                'quality' => [
                    'avg_quality_score',
                    'quality_pass_rate',
                ],
                'latency' => [
                    'avg_generation_latency_ms',
                    'avg_end_to_end_latency_ms',
                ],
                'writeback' => [
                    'attempted_count',
                    'successful_count',
                    'success_rate',
                ],
                'release_gates' => [
                    'strategic_depth_pass_rate',
                    'conversion_architecture_pass_rate',
                    'tool_instruction_integrity_pass_rate',
                ],
                'layered_depth' => [
                    'avg_strategic_depth_score',
                    'min_strategic_depth_score',
                    'max_strategic_depth_score',
                ],
                'intake_funnel' => [
                    'records_with_intake_context',
                    'avg_completion_rate',
                    'high_completion_rate_80_plus',
                ],
                'quality_trends',
            ],
        ]);
    }

    public function test_generate_design_prompts_figma_prompt_changes_with_strategic_brief_inputs(): void
    {
        $basePayload = [
            'data' => [
                'id' => 'dynamic-prompt-page-id',
                'properties' => [
                    'Project Name' => [
                        'title' => [
                            ['text' => ['content' => 'White Barn Pokolbin']],
                        ],
                    ],
                    'Status' => [
                        'select' => [
                            'name' => 'Design',
                        ],
                    ],
                    'Sitemap' => [
                        'rich_text' => [
                            ['text' => ['content' => 'Home > Packages > Gallery > Contact']],
                        ],
                    ],
                    'Client' => [
                        'rich_text' => [
                            ['text' => ['content' => 'bookings@whitebarn.com.au']],
                        ],
                    ],
                ],
            ],
        ];

        $payloadA = $basePayload;
        $payloadA['data']['properties']['Brief'] = [
            'rich_text' => [
                ['text' => ['content' => 'Main business goals: Increase qualified inbound leads and improve close rate. Target audience: Premium buyers seeking trust and quality. Brand positioning: Premium and high-trust market leader. Current challenges: Low website conversion rate despite steady traffic.']],
            ],
        ];

        $payloadB = $basePayload;
        $payloadB['data']['properties']['Brief'] = [
            'rich_text' => [
                ['text' => ['content' => 'Main business goals: Grow online bookings and appointment volume. Target audience: Price-sensitive buyers needing clear value comparison. Brand positioning: Value-driven and practical choice. Current challenges: Unclear offer positioning and value communication.']],
            ],
        ];

        $first = $this->postJson('/api/generate-design-prompts', $payloadA)->assertOk();
        $second = $this->postJson('/api/generate-design-prompts', $payloadB)->assertOk();

        $firstPrompt = (string) $first->json('prompt_bundle.figma_prompt');
        $secondPrompt = (string) $second->json('prompt_bundle.figma_prompt');
        $firstFingerprint = (string) $first->json('input_fingerprint');
        $secondFingerprint = (string) $second->json('input_fingerprint');

        $this->assertNotSame($firstPrompt, $secondPrompt);
        $this->assertNotSame($firstFingerprint, $secondFingerprint);
    }
}
