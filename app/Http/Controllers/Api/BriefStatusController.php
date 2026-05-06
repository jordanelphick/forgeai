<?php

namespace App\Http\Controllers\Api;

use App\Models\BriefSubmission;
use App\Models\BriefJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class BriefStatusController extends Controller
{
    public function show(string $submissionId): JsonResponse
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();
        $job = BriefJob::query()
            ->where('job_id', (string) $submission->brief_job_id)
            ->first();

        return response()->json([
            'submission_id' => $submission->submission_id,
            'job_id' => $submission->brief_job_id,
            'status' => $submission->brief_status,
            'status_detail' => $submission->brief_status_detail,
            'progress_percent' => (int) $submission->brief_progress_percent,
            'eta_seconds_remaining' => $submission->brief_eta_seconds_remaining,
            'eta_confidence' => (string) ($submission->brief_eta_confidence ?? 'low'),
            'cooldown_until' => $job?->cooldown_until?->toIso8601String(),
            'started_at' => $submission->brief_started_at?->toIso8601String(),
            'finished_at' => $submission->brief_finished_at?->toIso8601String(),
            'last_heartbeat_at' => $submission->brief_last_heartbeat_at?->toIso8601String(),
            'last_error' => $submission->brief_last_error,
            'is_terminal' => in_array((string) $submission->brief_status, ['completed', 'partial', 'failed'], true),
            'published_url' => route('briefs.published', ['submissionId' => $submission->submission_id]),
            'has_brief_payload' => is_array($submission->brief_payload) && $submission->brief_payload !== [],
        ]);
    }
}
