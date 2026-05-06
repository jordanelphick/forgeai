<?php

namespace App\Http\Controllers\Api;

use App\Models\BriefSubmission;
use App\Services\BriefPreview\HomepageIterationComposer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;

class BriefIterationGenerateController extends Controller
{
    public function __invoke(Request $request, HomepageIterationComposer $composer): JsonResponse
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
        $previewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];
        $iterationPayload = $composer->compose($briefPayload, [
            'business_name' => $submission->business_name,
            'client_email' => $submission->client_email,
        ], $previewPayload);

        $submission->update([
            'iteration_payload' => $iterationPayload,
            'iteration_generated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Homepage iteration generated successfully.',
            'submission_id' => $submission->submission_id,
            'iteration_url' => route('briefs.iteration-1', [
                'submissionId' => $submission->submission_id,
                't' => $submission->published_token,
            ]),
            'iteration_generated_at' => $submission->fresh()->iteration_generated_at?->toIso8601String(),
            'iteration_payload' => $iterationPayload,
        ]);
    }
}
