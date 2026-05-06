<?php

namespace App\Http\Controllers\Api;

use App\Models\BriefSubmission;
use App\Services\BriefPreview\HomepagePreviewChatEditService;
use App\Services\BriefPreview\HomepagePreviewComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class BriefPreviewChatUpdateController extends Controller
{
    public function __invoke(
        Request $request,
        HomepagePreviewComposer $composer,
        HomepagePreviewChatEditService $chatEditService
    ): JsonResponse {
        $validator = Validator::make($request->all(), [
            'submission_id' => ['required', 'string', 'size:26'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $submission = BriefSubmission::query()
            ->where('submission_id', (string) $validated['submission_id'])
            ->first();

        if (! $submission) {
            return response()->json([
                'message' => 'Brief submission not found.',
            ], 404);
        }

        $currentPreviewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];
        if ($currentPreviewPayload === []) {
            $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
            $currentPreviewPayload = $composer->compose($briefPayload, [
                'business_name' => $submission->business_name,
                'client_email' => $submission->client_email,
            ]);
        }

        $updatedPreviewPayload = $chatEditService->apply($currentPreviewPayload, (string) $validated['message']);

        $submission->update([
            'preview_payload' => $updatedPreviewPayload,
            'preview_generated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Preview updated from chat request.',
            'submission_id' => $submission->submission_id,
            'preview_url' => route('briefs.preview', ['submissionId' => $submission->submission_id]),
            'preview_generated_at' => $submission->fresh()->preview_generated_at?->toIso8601String(),
            'preview_payload' => $updatedPreviewPayload,
        ]);
    }
}
