<?php

namespace App\Http\Controllers\Api;

use App\Jobs\GenerateClientWebsiteCode;
use App\Models\BriefSubmission;
use App\Services\WebsiteGeneration\WebsiteGenerationAlertService;
use App\Services\WebsiteGeneration\WebsiteGenerationOperationsGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class WebsiteGenerateController extends Controller
{
    public function __invoke(
        Request $request,
        WebsiteGenerationOperationsGuardService $guardService,
        WebsiteGenerationAlertService $alertService
    ): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'submission_id' => ['required', 'string', 'size:26'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $submissionId = (string) $validator->validated()['submission_id'];
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->first();

        if (! $submission) {
            return response()->json([
                'message' => 'Brief submission not found.',
            ], 404);
        }

        $capacity = $guardService->evaluateDispatchCapacity();
        if (! ($capacity['allowed'] ?? false)) {
            $alertService->raiseCapacityAlert((string) $capacity['reason'], $capacity);

            return response()->json([
                'message' => 'Website generation capacity is currently unavailable.',
                'reason' => $capacity['reason'],
                'capacity' => $capacity,
            ], 429);
        }

        $queueName = (string) config('website_generation.queue_name', 'website-generation');
        if (config('queue.default') === 'sync') {
            GenerateClientWebsiteCode::dispatchSync($submissionId);
        } else {
            GenerateClientWebsiteCode::dispatch($submissionId)->onQueue($queueName);
        }

        return response()->json([
            'message' => 'Website code generation has been queued.',
            'submission_id' => $submissionId,
            'website_generation_status' => 'running',
        ]);
    }
}
