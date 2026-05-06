<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use Illuminate\Http\JsonResponse;

class AdminSubmissionWebsiteGenerationStatusController extends Controller
{
    public function __invoke(string $submissionId): JsonResponse
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $latestRun = WebsiteGenerationRun::query()
            ->where('submission_id', $submission->submission_id)
            ->orderByDesc('version')
            ->first();

        $phaseRefs = is_array($latestRun?->agent_run_refs) ? $latestRun->agent_run_refs : [];
        $phaseCounts = [
            'completed' => 0,
            'running' => 0,
            'failed' => 0,
            'pending' => 0,
        ];

        foreach ($phaseRefs as $phaseRef) {
            $status = (string) data_get($phaseRef, 'status', 'pending');
            if (! array_key_exists($status, $phaseCounts)) {
                $status = 'pending';
            }
            $phaseCounts[$status]++;
        }

        return response()->json([
            'submission_id' => $submission->submission_id,
            'website_generation_status' => (string) ($submission->website_generation_status ?? 'not_started'),
            'website_generation_version' => (int) ($submission->website_generation_version ?? 0),
            'website_generation_last_error' => (string) ($submission->website_generation_last_error ?? ''),
            'website_generation_started_at' => optional($submission->website_generation_started_at)?->toIso8601String(),
            'website_generation_finished_at' => optional($submission->website_generation_finished_at)?->toIso8601String(),
            'latest_run' => $latestRun ? [
                'run_id' => $latestRun->run_id,
                'version' => (int) $latestRun->version,
                'status' => (string) $latestRun->status,
                'error_message' => (string) ($latestRun->error_message ?? ''),
                'started_at' => optional($latestRun->started_at)?->toIso8601String(),
                'finished_at' => optional($latestRun->finished_at)?->toIso8601String(),
                'phase_counts' => $phaseCounts,
                'phase_refs' => $phaseRefs,
            ] : null,
        ]);
    }
}
