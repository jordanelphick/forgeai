<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\StripeWebhookController;
use App\Http\Controllers\Api\BriefPreviewChatUpdateController;
use App\Http\Controllers\Api\BriefIterationGenerateController;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\Api\BriefPreviewGenerateController;
use App\Http\Controllers\Api\BriefStatusController;
use App\Http\Controllers\Api\BriefWebhookController;
use App\Http\Controllers\Api\GenerateDesignPromptsController;
use App\Http\Controllers\Api\NotionWritebackStatusController;
use App\Http\Controllers\Api\WebsiteGenerateController;
use App\Http\Controllers\Api\StageTwoPromptMetricsController;
use App\Http\Controllers\Api\WebsiteIntelligenceController;
use App\Models\StageTwoDesignPrompt;

Route::post('/brief-webhook', [BriefWebhookController::class, '__invoke'])
    ->middleware('throttle:20,1')
    ->name('brief.webhook');

Route::get('/brief-status/{submissionId}', [BriefStatusController::class, 'show'])
    ->middleware('throttle:120,1')
    ->where('submissionId', '[A-Za-z0-9]+')
    ->name('brief.status.show');

Route::post('/brief-preview-generate', BriefPreviewGenerateController::class)
    ->middleware('throttle:30,1')
    ->name('brief.preview.generate');

Route::post('/brief-iteration-generate', BriefIterationGenerateController::class)
    ->middleware('throttle:30,1')
    ->name('brief.iteration.generate');

Route::post('/brief-preview-chat-update', BriefPreviewChatUpdateController::class)
    ->middleware('throttle:30,1')
    ->name('brief.preview.chat.update');

Route::post('/website-generate', WebsiteGenerateController::class)
    ->middleware('throttle:20,1')
    ->name('website.generate');

Route::post('/generate-design-prompts', [GenerateDesignPromptsController::class, '__invoke'])
    ->middleware('throttle:30,1')
    ->name('design.prompts.generate');

Route::post('/billing/stripe/webhook', StripeWebhookController::class)
    ->middleware('throttle:60,1')
    ->name('billing.stripe.webhook');

Route::get('/notion-writeback-status', NotionWritebackStatusController::class)
    ->name('notion.writeback.status');

Route::get('/design-prompts-history', function () {
    $records = StageTwoDesignPrompt::query()
        ->latest()
        ->limit(50)
        ->get([
            'stage_id',
            'source_page_id',
            'project_name',
            'status',
            'recommended_style',
            'prompt_version',
            'created_at',
        ]);

    return response()->json([
        'count' => $records->count(),
        'records' => $records,
    ]);
})->name('design.prompts.history');

Route::get('/design-prompts-metrics', StageTwoPromptMetricsController::class)
    ->name('design.prompts.metrics');

Route::get('/website-intelligence-profiles', [WebsiteIntelligenceController::class, 'index'])
    ->name('website.intelligence.index');

Route::get('/website-intelligence-profiles/{profileId}', [WebsiteIntelligenceController::class, 'show'])
    ->name('website.intelligence.show');

Route::get('/website-intelligence-profiles/{profileId}/delta', [WebsiteIntelligenceController::class, 'delta'])
    ->name('website.intelligence.delta');

Route::post('/notion-create-project-page', function (Request $request) {
    $notionToken = (string) env('NOTION_INTEGRATION_TOKEN', '');
    $databaseId = (string) env('NOTION_FORGEAI_PROJECTS_DATABASE_ID', env('NOTION_DATABASE_ID', ''));
    $notionApiVersion = (string) env('NOTION_API_VERSION', '2022-06-28');

    if ($notionToken === '') {
        return response()->json([
            'message' => 'NOTION_INTEGRATION_TOKEN is missing.',
        ], 422);
    }

    if ($databaseId === '') {
        return response()->json([
            'message' => 'NOTION_FORGEAI_PROJECTS_DATABASE_ID (or NOTION_DATABASE_ID) is missing.',
        ], 422);
    }

    $briefPayload = $request->input('brief_payload', []);

    if (! is_array($briefPayload)) {
        return response()->json([
            'message' => 'brief_payload must be an object.',
        ], 422);
    }

    $projectName = trim((string) ($briefPayload['project_name'] ?? $briefPayload['business_name'] ?? 'Untitled Project'));
    if ($projectName === '') {
        $projectName = 'Untitled Project';
    }

    $briefJson = json_encode([
        'business_overview' => $briefPayload['business_overview'] ?? null,
        'primary_goals' => $briefPayload['primary_goals'] ?? null,
        'branding_notes' => $briefPayload['branding_notes'] ?? null,
        'technical_requirements' => $briefPayload['technical_requirements'] ?? null,
        'generation_mode' => $briefPayload['generation_mode'] ?? null,
        'generation_note' => $briefPayload['generation_note'] ?? null,
    ], JSON_PRETTY_PRINT);
    $briefText = substr((string) $briefJson, 0, 1990);
    $sitemapText = trim((string) ($briefPayload['sitemap_mermaid'] ?? 'No sitemap generated'));
    $clientText = trim((string) ($briefPayload['client_email'] ?? data_get($briefPayload, 'data.client_email', 'unknown@client.local')));
    $statusText = 'Discovery';

    $notionPayload = [
        'parent' => [
            'database_id' => $databaseId,
        ],
        'properties' => [
            'Project Name' => [
                'title' => [
                    [
                        'text' => ['content' => $projectName],
                    ],
                ],
            ],
            'Brief' => [
                'rich_text' => [
                    [
                        'text' => ['content' => $briefText],
                    ],
                ],
            ],
            'Sitemap' => [
                'rich_text' => [
                    [
                        'text' => ['content' => $sitemapText !== '' ? $sitemapText : 'No sitemap generated'],
                    ],
                ],
            ],
            'Discovery Date' => [
                'date' => [
                    'start' => now()->toIso8601String(),
                ],
            ],
            'Client' => [
                'rich_text' => [
                    [
                        'text' => ['content' => $clientText !== '' ? $clientText : 'unknown@client.local'],
                    ],
                ],
            ],
            'Status' => [
                'rich_text' => [
                    [
                        'text' => ['content' => $statusText],
                    ],
                ],
            ],
        ],
    ];

    try {
        $response = Http::withToken($notionToken)
            ->withHeaders([
                'Notion-Version' => $notionApiVersion,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])
            ->timeout(20)
            ->post('https://api.notion.com/v1/pages', $notionPayload);

        if (! $response->successful()) {
            return response()->json([
                'message' => 'Failed to create Notion project page.',
                'status' => $response->status(),
                'response' => $response->json(),
            ], 502);
        }

        $responseJson = $response->json();

        return response()->json([
            'message' => 'Notion project page created successfully.',
            'page_id' => $responseJson['id'] ?? null,
            'url' => $responseJson['url'] ?? null,
            'request_mapping' => [
                'project_name' => $projectName,
                'status' => $statusText,
                'database_id' => $databaseId,
            ],
        ]);
    } catch (\Throwable $e) {
        \Log::error('Notion create project page failed', [
            'message' => $e->getMessage(),
        ]);

        return response()->json([
            'message' => 'Exception during Notion page creation.',
            'error' => $e->getMessage(),
        ], 502);
    }
})->name('notion.project.create');

Route::get('/test-brief', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'API routes are working!',
        'time' => now()->toDateTimeString()
    ]);
})->name('test.brief');
