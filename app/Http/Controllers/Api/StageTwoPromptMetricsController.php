<?php

namespace App\Http\Controllers\Api;

use App\Services\StageTwo\StageTwoPromptBenchmarkService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class StageTwoPromptMetricsController extends Controller
{
    public function __invoke(Request $request, StageTwoPromptBenchmarkService $benchmarkService): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $limit = (int) ($validator->validated()['limit'] ?? 100);
        $report = $benchmarkService->benchmark($limit);

        return response()->json([
            'stage' => 'Stage 2: Metrics',
            'report' => $report,
        ]);
    }
}
