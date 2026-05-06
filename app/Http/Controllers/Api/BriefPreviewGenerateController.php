<?php

namespace App\Http\Controllers\Api;

use App\Models\BriefSubmission;
use App\Services\BriefPreview\HomepagePreviewComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class BriefPreviewGenerateController extends Controller
{
    public function __invoke(Request $request, HomepagePreviewComposer $composer): JsonResponse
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

        $submission = BriefSubmission::query()
            ->where('submission_id', (string) $validator->validated()['submission_id'])
            ->first();

        if (! $submission) {
            return response()->json([
                'message' => 'Brief submission not found.',
            ], 404);
        }

        $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
        $previewPayload = $composer->compose($briefPayload, [
            'business_name' => $submission->business_name,
            'client_email' => $submission->client_email,
        ]);

        $submission->update([
            'preview_payload' => $previewPayload,
            'preview_generated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Homepage preview generated successfully.',
            'submission_id' => $submission->submission_id,
            'preview_url' => route('briefs.preview', ['submissionId' => $submission->submission_id]),
            'preview_generated_at' => $submission->fresh()->preview_generated_at?->toIso8601String(),
            'preview_payload' => $previewPayload,
        ]);
    }
}
