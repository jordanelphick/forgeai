<?php

namespace App\Http\Controllers\Api;

use App\Services\StageTwo\StageTwoContextAssembler;
use App\Services\StageTwo\StageTwoPromptCritiqueService;
use App\Services\StageTwo\StageTwoPromptGenerator;
use App\Services\StageTwo\StageTwoPromptQualityScorer;
use App\Services\StageTwo\StageTwoPromptRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class GenerateDesignPromptsController extends Controller
{
    private const NOTION_API_VERSION = '2022-06-28';
    private const NOTION_RICH_TEXT_CHUNK_LIMIT = 1800;

    public function __invoke(Request $request): JsonResponse
    {
        $requestStartedAt = hrtime(true);
        $assembler = app(StageTwoContextAssembler::class);
        $generator = app(StageTwoPromptGenerator::class);
        $critiqueService = app(StageTwoPromptCritiqueService::class);
        $qualityScorer = app(StageTwoPromptQualityScorer::class);
        $repository = app(StageTwoPromptRepository::class);

        $payload = $assembler->resolvePayload($request->all());

        $validator = Validator::make($payload, [
            'data' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $notionData = $validator->validated()['data'];
        $context = $assembler->buildContext($notionData);
        $promptSet = $generator->buildPromptSet($context);
        $critique = $critiqueService->critique($context, $promptSet);
        $promptSet = $critique['prompt_set'];
        $quality = $qualityScorer->score($context, $promptSet);
        $generationIterations = 1;

        if (! $quality['quality_passed']) {
            $promptSet = $critiqueService->enforceThresholdEnhancements($context, $promptSet);
            $quality = $qualityScorer->score($context, $promptSet);
            $generationIterations = 2;
            $critique['critique_notes'][] = 'Applied deterministic threshold enhancements and rescored output.';
        }

        $quality['critique_notes'] = $critique['critique_notes'];
        $quality['generation_iterations'] = $generationIterations;
        $generationLatencyMs = (int) round((hrtime(true) - $requestStartedAt) / 1_000_000);

        // Update Notion Page with generated prompts
        $notionWriteback = [
            'attempted' => false,
            'success' => false,
            'message' => 'Not attempted',
        ];
        $writebackStartedAt = hrtime(true);
        $writebackLatencyMs = null;

        if ($context['source_page_id']) {
            $notionWriteback = $this->updateNotionPageWithPrompts($context['source_page_id'], [
                'project_name' => $context['project_name'],
                'design_brief_summary' => $promptSet['design_brief_summary'],
                'galileo_prompts' => $promptSet['galileo_prompts'],
                'figma_ai_prompts' => $promptSet['figma_ai_prompts'],
                'recommended_style' => $promptSet['recommended_style'],
                'next_action' => 'Generate initial design concepts, review internally, then prepare client-facing options.',
            ]);
            $writebackLatencyMs = (int) round((hrtime(true) - $writebackStartedAt) / 1_000_000);
        }

        $endToEndLatencyMs = (int) round((hrtime(true) - $requestStartedAt) / 1_000_000);
        $operationalMetrics = [
            'generation_latency_ms' => $generationLatencyMs,
            'writeback_latency_ms' => $writebackLatencyMs,
            'end_to_end_latency_ms' => $endToEndLatencyMs,
            'writeback_attempted' => (bool) ($notionWriteback['attempted'] ?? false),
            'writeback_success' => (bool) ($notionWriteback['success'] ?? false),
        ];
        $record = $repository->store($context, $promptSet, $payload, $quality, $operationalMetrics);
        $inputFingerprint = $this->buildInputFingerprint($context, $promptSet);

        \Log::info('Stage 2 operational metrics', [
            'stage_id' => $record['stage_id'],
            'source_page_id' => $context['source_page_id'],
            'generation_latency_ms' => $generationLatencyMs,
            'writeback_latency_ms' => $writebackLatencyMs,
            'end_to_end_latency_ms' => $endToEndLatencyMs,
            'writeback_attempted' => $operationalMetrics['writeback_attempted'],
            'writeback_success' => $operationalMetrics['writeback_success'],
            'quality_score' => $quality['quality_score'],
            'quality_passed' => $quality['quality_passed'],
        ]);

        // Return response
        return response()->json([
            'stage' => 'Stage 2: Design & Prototyping',
            'stage_id' => $record['stage_id'],
            'project_name' => $context['project_name'],
            'status' => $context['status'],
            'source_page_id' => $context['source_page_id'],
            'strategy_summary' => $context['strategy_summary'],
            'audience_segments' => $context['audience_segments'],
            'assumptions' => $context['assumptions'],
            'missing_inputs' => $context['missing_inputs'],
            'design_brief_summary' => $promptSet['design_brief_summary'],
            'galileo_prompts' => $promptSet['galileo_prompts'],
            'figma_ai_prompts' => $promptSet['figma_ai_prompts'],
            'uizard_relume_prompts' => $promptSet['uizard_relume_prompts'],
            'master_design_brief' => $promptSet['master_design_brief'],
            'design_directions' => $promptSet['design_directions'],
            'recommended_style' => $promptSet['recommended_style'],
            'priority_pages' => $promptSet['priority_pages'],
            'suggested_color_palette' => $promptSet['suggested_color_palette'],
            'key_conversion_elements' => $promptSet['key_conversion_elements'],
            'design_system_guidance' => $promptSet['design_system_guidance'],
            'conversion_architecture' => $promptSet['conversion_architecture'],
            'conversion_strategy' => $promptSet['conversion_strategy'],
            'prompt_layers' => $promptSet['prompt_layers'] ?? [],
            'prompt_version' => $record['prompt_version'],
            'quality_score' => $quality['quality_score'],
            'quality_threshold' => $quality['quality_threshold'],
            'quality_passed' => $quality['quality_passed'],
            'quality_breakdown' => $quality['quality_breakdown'],
            'release_gates' => $quality['quality_breakdown']['release_gates'] ?? [],
            'critique_notes' => $quality['critique_notes'],
            'generation_iterations' => $quality['generation_iterations'],
            'prompt_bundle' => $promptSet['prompt_bundle'],
            'input_fingerprint' => $inputFingerprint,
            'deliverables' => [
                '2-3 high-fidelity design directions (desktop + mobile)',
                'Component library draft with reusable sections',
                'Style direction covering typography, color, and tone',
                'Client review deck with recommended direction and rationale',
            ],
            'component_library_suggestions' => [
                'Conversion hero sections with trust badges and social proof',
                'Service/offer cards with clear value hierarchy',
                'Testimonial and review modules with visual credibility markers',
                'FAQ accordion and objections handling blocks',
                'Sticky CTA/contact modules and lead capture forms',
            ],
            'notion_writeback' => $notionWriteback,
            'operational_metrics' => $operationalMetrics,
            'next_action' => 'Generate initial design concepts, review internally, then prepare client-facing options.',
        ]);
    }

    private function buildInputFingerprint(array $context, array $promptSet): string
    {
        $drivers = [
            'project_name' => $context['project_name'] ?? null,
            'industry' => $context['industry'] ?? null,
            'business_context_objectives' => $context['business_context_objectives'] ?? null,
            'audience_psychology_triggers' => $context['audience_psychology_triggers'] ?? null,
            'competitive_landscape_differentiation' => $context['competitive_landscape_differentiation'] ?? null,
            'brand_positioning_tone_of_voice' => $context['brand_positioning_tone_of_voice'] ?? null,
            'technical_conversion_constraints' => $context['technical_conversion_constraints'] ?? null,
            'recommended_style' => $promptSet['recommended_style'] ?? null,
            'priority_pages' => $promptSet['priority_pages'] ?? null,
            'conversion_architecture' => $promptSet['conversion_architecture'] ?? null,
            'figma_prompt' => $promptSet['prompt_bundle']['figma_prompt'] ?? null,
        ];

        return hash('sha256', json_encode($drivers, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function updateNotionPageWithPrompts(string $pageId, array $promptData): array
    {
        $notionToken = (string) env('NOTION_INTEGRATION_TOKEN', '');

        if ($notionToken === '') {
            \Log::warning('Stage 2 Notion writeback skipped: missing NOTION_INTEGRATION_TOKEN', [
                'page_id' => $pageId,
            ]);

            return [
                'attempted' => false,
                'success' => false,
                'message' => 'NOTION_INTEGRATION_TOKEN is missing.',
            ];
        }

        $propertyMap = [
            'design_brief_summary' => (string) env('NOTION_PROP_DESIGN_BRIEF_SUMMARY', 'Design Brief Summary'),
            'galileo_prompts' => (string) env('NOTION_PROP_GALILEO_PROMPTS', 'Galileo Prompts'),
            'figma_ai_prompts' => (string) env('NOTION_PROP_FIGMA_PROMPTS', 'Figma Prompts'),
            'recommended_style' => (string) env('NOTION_PROP_RECOMMENDED_STYLE', 'Recommended Style'),
            'next_action' => (string) env('NOTION_PROP_NEXT_ACTION', 'Next Action'),
        ];

        $properties = [
            $propertyMap['design_brief_summary'] => [
                'rich_text' => $this->toNotionRichText($promptData['design_brief_summary'] ?? ''),
            ],
            $propertyMap['galileo_prompts'] => [
                'rich_text' => $this->toNotionRichText(implode("\n\n", $promptData['galileo_prompts'] ?? [])),
            ],
            $propertyMap['figma_ai_prompts'] => [
                'rich_text' => $this->toNotionRichText(implode("\n\n", $promptData['figma_ai_prompts'] ?? [])),
            ],
            $propertyMap['recommended_style'] => [
                'rich_text' => $this->toNotionRichText($promptData['recommended_style'] ?? ''),
            ],
            $propertyMap['next_action'] => [
                'rich_text' => $this->toNotionRichText($promptData['next_action'] ?? ''),
            ],
        ];

        try {
            $response = Http::withToken($notionToken)
                ->withHeaders([
                    'Notion-Version' => self::NOTION_API_VERSION,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])
                ->timeout(20)
                ->patch("https://api.notion.com/v1/pages/{$pageId}", [
                    'properties' => $properties,
                ]);

            if (! $response->successful()) {
                \Log::error('Stage 2 Notion writeback failed', [
                    'page_id' => $pageId,
                    'status' => $response->status(),
                    'response' => $response->body(),
                    'property_map' => $propertyMap,
                ]);

                return [
                    'attempted' => true,
                    'success' => false,
                    'message' => "Notion API returned {$response->status()}",
                ];
            }

            return [
                'attempted' => true,
                'success' => true,
                'message' => 'Prompts written back to Notion.',
            ];
        } catch (\Throwable $e) {
            \Log::error('Stage 2 Notion writeback exception', [
                'page_id' => $pageId,
                'message' => $e->getMessage(),
            ]);

            return [
                'attempted' => true,
                'success' => false,
                'message' => 'Exception during Notion writeback: ' . $e->getMessage(),
            ];
        }
    }

    private function toNotionRichText(string $content): array
    {
        $text = trim($content);

        if ($text === '') {
            return [
                [
                    'text' => [
                        'content' => 'N/A',
                    ],
                ],
            ];
        }

        $chunks = [];
        $offset = 0;
        $length = mb_strlen($text);

        while ($offset < $length) {
            $chunks[] = [
                'text' => [
                    'content' => mb_substr($text, $offset, self::NOTION_RICH_TEXT_CHUNK_LIMIT),
                ],
            ];

            $offset += self::NOTION_RICH_TEXT_CHUNK_LIMIT;
        }

        return $chunks;
    }
}
