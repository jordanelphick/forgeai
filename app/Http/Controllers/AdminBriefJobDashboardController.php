<?php

namespace App\Http\Controllers;

use App\Models\BriefJob;
use App\Models\BriefSubmission;
use Illuminate\Contracts\View\View;

class AdminBriefJobDashboardController extends Controller
{
    private const MAX_JOBS = 200;

    public function __invoke(): View
    {
        $jobs = BriefJob::query()
            ->latest()
            ->take(self::MAX_JOBS)
            ->get()
            ->map(function (BriefJob $job): array {
                $submission = BriefSubmission::query()
                    ->where('submission_id', $job->submission_id)
                    ->first();

                return [
                    'job_id' => $job->job_id,
                    'submission_id' => $job->submission_id,
                    'business_name' => $submission?->business_name ?? 'Unknown',
                    'client_email' => $submission?->client_email ?? 'Unknown',
                    'target_url' => $job->target_url ?: ($submission?->website_url ?: 'Not provided'),
                    'status' => $job->status,
                    'status_detail' => $job->status_detail,
                    'progress_percent' => (int) $job->progress_percent,
                    'eta_seconds_remaining' => $job->eta_seconds_remaining,
                    'eta_confidence' => $job->eta_confidence,
                    'cooldown_until' => $job->cooldown_until,
                    'blocked_count' => (int) $job->pages_blocked_count,
                    'retried_count' => (int) $job->pages_retried_count,
                    'pages_found_count' => (int) $job->pages_discovered_count,
                    'pages_crawled_count' => (int) $job->pages_fetched_count,
                    'started_at' => $job->started_at,
                    'finished_at' => $job->finished_at,
                    'created_at' => $job->created_at,
                    'last_error' => $job->last_error,
                    'elapsed_seconds' => $this->calculateElapsedSeconds($job),
                    'elapsed_label' => $this->formatElapsedLabel($this->calculateElapsedSeconds($job)),
                ];
            });

        $activeJobs = $jobs->filter(function (array $job): bool {
            return in_array((string) $job['status'], [
                BriefJob::STATUS_QUEUED,
                BriefJob::STATUS_RUNNING,
                BriefJob::STATUS_COOLDOWN,
                BriefJob::STATUS_ANALYZING,
            ], true);
        })->values();

        $completedJobs = $jobs->filter(function (array $job): bool {
            return in_array((string) $job['status'], [
                BriefJob::STATUS_COMPLETED,
                BriefJob::STATUS_PARTIAL,
                BriefJob::STATUS_FAILED,
            ], true);
        })->values();

        return view('admin.brief-jobs', [
            'activeJobs' => $activeJobs,
            'completedJobs' => $completedJobs,
            'totalJobs' => $jobs->count(),
        ]);
    }

    private function calculateElapsedSeconds(BriefJob $job): int
    {
        $start = $job->created_at;
        $end = $job->finished_at ?? now();

        if (! $start) {
            return 0;
        }

        return max(0, (int) $start->diffInSeconds($end));
    }

    private function formatElapsedLabel(int $totalSeconds): string
    {
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        return sprintf('%02dh %02dm %02ds', $hours, $minutes, $seconds);
    }
}
