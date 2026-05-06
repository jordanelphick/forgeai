<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class NotionWritebackStatusController extends Controller
{
    private const NOTION_API_VERSION = '2022-06-28';

    public function __invoke(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'page_id' => ['required', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $notionToken = (string) env('NOTION_INTEGRATION_TOKEN', '');

        if ($notionToken === '') {
            return response()->json([
                'success' => false,
                'message' => 'NOTION_INTEGRATION_TOKEN is missing.',
            ], 500);
        }

        $pageId = $validator->validated()['page_id'];
        $propertyMap = [
            'design_brief_summary' => (string) env('NOTION_PROP_DESIGN_BRIEF_SUMMARY', 'Design Brief Summary'),
            'galileo_prompts' => (string) env('NOTION_PROP_GALILEO_PROMPTS', 'Galileo Prompts'),
            'figma_ai_prompts' => (string) env('NOTION_PROP_FIGMA_PROMPTS', 'Figma Prompts'),
            'recommended_style' => (string) env('NOTION_PROP_RECOMMENDED_STYLE', 'Recommended Style'),
            'next_action' => (string) env('NOTION_PROP_NEXT_ACTION', 'Next Action'),
        ];

        try {
            $response = Http::withToken($notionToken)
                ->withHeaders([
                    'Notion-Version' => self::NOTION_API_VERSION,
                    'Accept' => 'application/json',
                ])
                ->timeout(20)
                ->get("https://api.notion.com/v1/pages/{$pageId}");

            if (! $response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => "Notion API returned {$response->status()}",
                    'body' => $response->json(),
                ], 502);
            }

            $page = $response->json();
            $properties = $page['properties'] ?? [];
            $values = [];
            $missing = [];

            foreach ($propertyMap as $key => $propName) {
                $prop = $properties[$propName] ?? null;

                if (! is_array($prop) || ($prop['type'] ?? null) !== 'rich_text') {
                    $missing[] = $propName;
                    $values[$key] = null;
                    continue;
                }

                $richText = $prop['rich_text'] ?? [];
                $values[$key] = $this->flattenRichText($richText);
            }

            return response()->json([
                'success' => true,
                'page_id' => $pageId,
                'property_map' => $propertyMap,
                'missing_properties' => $missing,
                'values' => $values,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Exception checking Notion writeback: ' . $e->getMessage(),
            ], 500);
        }
    }

    private function flattenRichText(array $richText): string
    {
        $segments = [];

        foreach ($richText as $item) {
            if (is_array($item) && isset($item['plain_text']) && is_string($item['plain_text'])) {
                $segments[] = $item['plain_text'];
            }
        }

        return trim(implode('', $segments));
    }
}
