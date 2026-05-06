<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBriefSubmission;
use App\Models\BriefJob;
use App\Models\BriefSubmission;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class AdminBriefJobRecrawlController extends Controller
{
    public function __invoke(string $jobId): RedirectResponse
    {
        $job = BriefJob::query()
            ->where('job_id', $jobId)
            ->firstOrFail();

        $submission = BriefSubmission::query()
            ->where('submission_id', $job->submission_id)
            ->firstOrFail();

        $newJobId = (string) Str::ulid();

        BriefJob::query()->create([
            'job_id' => $newJobId,
            'submission_id' => $submission->submission_id,
            'target_url' => (string) ($submission->website_url ?: $job->target_url),
            'status' => BriefJob::STATUS_QUEUED,
            'status_detail' => 'queued',
            'pages_discovered_count' => 0,
            'pages_fetched_count' => 0,
            'pages_blocked_count' => 0,
            'pages_retried_count' => 0,
            'pages_analyzed_count' => 0,
            'progress_percent' => 0,
            'eta_seconds_remaining' => $job->eta_seconds_remaining ?: 600,
            'eta_confidence' => 'low',
            'last_heartbeat_at' => now(),
            'completion_email_state' => 'pending',
        ]);

        $submission->update([
            'brief_job_id' => $newJobId,
            'brief_status' => BriefJob::STATUS_QUEUED,
            'brief_status_detail' => 'queued',
            'brief_progress_percent' => 0,
            'brief_eta_seconds_remaining' => $job->eta_seconds_remaining ?: 600,
            'brief_eta_confidence' => 'low',
            'brief_started_at' => null,
            'brief_finished_at' => null,
            'brief_last_heartbeat_at' => now(),
            'brief_last_error' => null,
            'completion_email_sent_at' => null,
        ]);

        ProcessBriefSubmission::dispatch($submission->submission_id, $newJobId);

        return redirect()
            ->route('admin.brief-jobs.index')
            ->with('status', 'Recrawl queued for submission ' . $submission->submission_id . '.');
    }
}
