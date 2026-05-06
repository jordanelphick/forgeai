<?php

namespace App\Jobs;

use App\Mail\BriefCompletionNotification;
use App\Models\BriefJob;
use App\Models\BriefSubmission;
use App\Services\Brief\BriefEtaEstimator;
use App\Services\Brief\BriefGenerationService;
use App\Services\BriefPreview\HomepageIterationComposer;
use App\Services\BriefPreview\HomepagePreviewComposer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

class ProcessBriefSubmission implements ShouldQueue
{
    use Queueable;

    public int $timeout = 900;

    public int $tries = 1;

    public function __construct(
        private readonly string $submissionId,
        private readonly string $jobId
    ) {
    }

    public function handle(
        BriefGenerationService $briefGenerationService,
        HomepagePreviewComposer $previewComposer,
        HomepageIterationComposer $iterationComposer,
        BriefEtaEstimator $etaEstimator
    ): void
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $this->submissionId)
            ->first();

        if (! $submission) {
            return;
        }

        $job = BriefJob::query()
            ->where('job_id', $this->jobId)
            ->first();

        if (! $job) {
            return;
        }

        $now = now();
        $intakePayload = is_array($submission->intake_payload) ? $submission->intake_payload : [];
        $initialEtaSeconds = $job->eta_seconds_remaining ?? $etaEstimator->estimateInitialSeconds($intakePayload);

        $job->update([
            'status' => BriefJob::STATUS_RUNNING,
            'status_detail' => 'crawling',
            'started_at' => $job->started_at ?? $now,
            'last_heartbeat_at' => $now,
            'progress_percent' => 15,
            'eta_seconds_remaining' => $initialEtaSeconds,
            'eta_confidence' => $etaEstimator->confidenceForProgress(15),
        ]);
        $this->logLifecycleTransition($submission, $job->fresh(), [
            'phase' => 'crawl_started',
        ]);

        $submission->update([
            'brief_status' => BriefJob::STATUS_RUNNING,
            'brief_status_detail' => 'crawling',
            'brief_started_at' => $submission->brief_started_at ?? $now,
            'brief_last_heartbeat_at' => $now,
            'brief_progress_percent' => 15,
            'brief_eta_seconds_remaining' => $initialEtaSeconds,
            'brief_eta_confidence' => $etaEstimator->confidenceForProgress(15),
        ]);

        $briefPayload = $briefGenerationService->generate(
            is_array($submission->intake_payload) ? $submission->intake_payload : [],
            $submission->submission_id,
            function (array $crawlProgress) use ($submission, $job, $etaEstimator, $initialEtaSeconds, $now): void {
                $pagesFoundCount = max(0, (int) ($crawlProgress['pages_found_count'] ?? 0));
                $pagesCrawledCount = max(0, (int) ($crawlProgress['pages_crawled_count'] ?? 0));
                $blockedEvents = max(0, (int) ($crawlProgress['blocked_events'] ?? 0));
                $elapsedSeconds = max(1, (int) $now->diffInSeconds(now()));

                $progressPercent = 15;
                if ($pagesFoundCount > 0) {
                    $crawlRatio = min(1, $pagesCrawledCount / max(1, $pagesFoundCount));
                    $progressPercent = max(15, min(70, (int) round(15 + (55 * $crawlRatio))));
                }

                $etaRemaining = $etaEstimator->estimateRemainingSeconds($initialEtaSeconds, $progressPercent, $elapsedSeconds);

                $job->update([
                    'status' => BriefJob::STATUS_RUNNING,
                    'status_detail' => 'crawling',
                    'pages_discovered_count' => $pagesFoundCount,
                    'pages_fetched_count' => $pagesCrawledCount,
                    'pages_blocked_count' => $blockedEvents,
                    'pages_retried_count' => $blockedEvents,
                    'progress_percent' => $progressPercent,
                    'eta_seconds_remaining' => $etaRemaining,
                    'eta_confidence' => $etaEstimator->confidenceForProgress($progressPercent),
                    'last_heartbeat_at' => now(),
                ]);

                $submission->update([
                    'brief_status' => BriefJob::STATUS_RUNNING,
                    'brief_status_detail' => 'crawling',
                    'brief_progress_percent' => $progressPercent,
                    'brief_eta_seconds_remaining' => $etaRemaining,
                    'brief_eta_confidence' => $etaEstimator->confidenceForProgress($progressPercent),
                    'brief_last_heartbeat_at' => now(),
                ]);
            }
        );

        $websiteFeedback = is_array($briefPayload['website_intelligence_feedback'] ?? null)
            ? $briefPayload['website_intelligence_feedback']
            : [];
        $crawlTelemetry = is_array($websiteFeedback['crawl_telemetry'] ?? null)
            ? $websiteFeedback['crawl_telemetry']
            : [];
        $cooldownSeconds = max(0, (int) ($crawlTelemetry['total_cooldown_seconds'] ?? 0));
        $blockedEvents = max(0, (int) ($crawlTelemetry['blocked_events'] ?? 0));
        $requestsAttempted = max(0, (int) ($crawlTelemetry['requests_attempted'] ?? 0));

        $terminalStatus = ($briefPayload['generation_mode'] ?? 'ai') === 'ai'
            ? BriefJob::STATUS_COMPLETED
            : BriefJob::STATUS_PARTIAL;

        $elapsedSeconds = max(1, (int) $now->diffInSeconds(now()));
        $analyzingEtaSeconds = $etaEstimator->estimateRemainingSeconds($initialEtaSeconds, 80, $elapsedSeconds);
        $analyzingEtaSeconds = $etaEstimator->applyCooldownPenalty($analyzingEtaSeconds, $cooldownSeconds);

        if ($cooldownSeconds > 0) {
            $job->update([
                'status' => BriefJob::STATUS_COOLDOWN,
                'status_detail' => 'cooldown',
                'pages_discovered_count' => $requestsAttempted,
                'pages_fetched_count' => max(0, $requestsAttempted - $blockedEvents),
                'pages_blocked_count' => $blockedEvents,
                'pages_retried_count' => $blockedEvents,
                'progress_percent' => 55,
                'eta_seconds_remaining' => $etaEstimator->applyCooldownPenalty(
                    $etaEstimator->estimateRemainingSeconds($initialEtaSeconds, 55, $elapsedSeconds),
                    $cooldownSeconds
                ),
                'eta_confidence' => $etaEstimator->confidenceForProgress(55),
                'last_heartbeat_at' => now(),
                'cooldown_until' => now()->addSeconds($cooldownSeconds),
            ]);
            $this->logLifecycleTransition($submission, $job->fresh(), [
                'phase' => 'cooldown',
                'cooldown_seconds' => $cooldownSeconds,
                'blocked_events' => $blockedEvents,
                'requests_attempted' => $requestsAttempted,
            ]);

            $submission->update([
                'brief_status' => BriefJob::STATUS_COOLDOWN,
                'brief_status_detail' => 'cooldown',
                'brief_progress_percent' => 55,
                'brief_eta_seconds_remaining' => $etaEstimator->applyCooldownPenalty(
                    $etaEstimator->estimateRemainingSeconds($initialEtaSeconds, 55, $elapsedSeconds),
                    $cooldownSeconds
                ),
                'brief_eta_confidence' => $etaEstimator->confidenceForProgress(55),
                'brief_last_heartbeat_at' => now(),
            ]);
        }

        $job->update([
            'status' => BriefJob::STATUS_ANALYZING,
            'status_detail' => 'analyzing',
            'pages_discovered_count' => $requestsAttempted,
            'pages_fetched_count' => max(0, $requestsAttempted - $blockedEvents),
            'pages_blocked_count' => $blockedEvents,
            'pages_retried_count' => $blockedEvents,
            'progress_percent' => 80,
            'eta_seconds_remaining' => $analyzingEtaSeconds,
            'eta_confidence' => $etaEstimator->confidenceForProgress(80),
            'last_heartbeat_at' => now(),
        ]);
        $this->logLifecycleTransition($submission, $job->fresh(), [
            'phase' => 'analyzing',
            'blocked_events' => $blockedEvents,
            'requests_attempted' => $requestsAttempted,
        ]);

        $submission->update([
            'brief_status' => BriefJob::STATUS_ANALYZING,
            'brief_status_detail' => 'analyzing',
            'brief_progress_percent' => 80,
            'brief_eta_seconds_remaining' => $analyzingEtaSeconds,
            'brief_eta_confidence' => $etaEstimator->confidenceForProgress(80),
            'brief_last_heartbeat_at' => now(),
        ]);

        $job->update([
            'status' => $terminalStatus,
            'status_detail' => 'completed',
            'pages_analyzed_count' => 1,
            'progress_percent' => 100,
            'eta_seconds_remaining' => 0,
            'eta_confidence' => 'high',
            'last_heartbeat_at' => now(),
            'finished_at' => now(),
            'last_error' => $briefPayload['generation_note'] ?? null,
        ]);
        $this->logLifecycleTransition($submission, $job->fresh(), [
            'phase' => 'completed',
            'generation_mode' => (string) ($briefPayload['generation_mode'] ?? 'ai'),
            'blocked_events' => $blockedEvents,
            'requests_attempted' => $requestsAttempted,
        ]);

        $previewPayload = $previewComposer->compose($briefPayload, [
            'business_name' => $submission->business_name,
            'client_email' => $submission->client_email,
        ]);
        $iterationPayload = $iterationComposer->compose($briefPayload, [
            'business_name' => $submission->business_name,
            'client_email' => $submission->client_email,
        ], $previewPayload);

        $submission->update([
            'generation_mode' => (string) ($briefPayload['generation_mode'] ?? 'ai'),
            'generation_note' => $briefPayload['generation_note'] ?? null,
            'brief_payload' => $briefPayload,
            'preview_payload' => $previewPayload,
            'preview_generated_at' => now(),
            'iteration_payload' => $iterationPayload,
            'iteration_generated_at' => now(),
            'brief_status' => $terminalStatus,
            'brief_status_detail' => 'completed',
            'brief_progress_percent' => 100,
            'brief_eta_seconds_remaining' => 0,
            'brief_eta_confidence' => 'high',
            'brief_last_heartbeat_at' => now(),
            'brief_finished_at' => now(),
            'brief_last_error' => $blockedEvents > 0
                ? 'Rate limiting encountered during crawl; adaptive cooldown was applied.'
                : ($briefPayload['generation_note'] ?? null),
        ]);

        $this->sendCompletionEmailIfNeeded($submission->fresh(), $job->fresh());
    }

    private function sendCompletionEmailIfNeeded(BriefSubmission $submission, BriefJob $job): void
    {
        if ($submission->completion_email_sent_at !== null || $job->completion_email_sent_at !== null) {
            return;
        }

        $recipient = trim((string) $submission->client_email);

        if ($recipient === '') {
            return;
        }

        $publishedUrl = route('briefs.published', [
            'submissionId' => $submission->submission_id,
            't' => $submission->published_token,
        ]);
        $terminalStatus = (string) $job->status;

        $subjectLine = 'Your Fluxora brief is ready';
        $headline = 'Your published brief is now available.';
        $messageBody = 'BriefAgent has finished processing your website crawl and analysis.';

        if ($terminalStatus === BriefJob::STATUS_PARTIAL) {
            $subjectLine = 'Your Fluxora brief is ready (partial completion)';
            $headline = 'Your published brief is available with partial completion.';
            $messageBody = 'BriefAgent completed with crawl constraints and published the best available analysis.';
        } elseif ($terminalStatus === BriefJob::STATUS_FAILED) {
            $subjectLine = 'Your Fluxora brief encountered an issue';
            $headline = 'BriefAgent could not complete this run.';
            $messageBody = 'A published page is available with the latest processing state and failure detail.';
        }

        Mail::to($recipient)->send(new BriefCompletionNotification(
            $subjectLine,
            $headline,
            $messageBody,
            $publishedUrl
        ));

        $timestamp = now();

        $job->update([
            'completion_email_sent_at' => $timestamp,
            'completion_email_state' => 'sent',
        ]);
        $this->logLifecycleTransition($submission, $job->fresh(), [
            'phase' => 'completion_email_sent',
            'email_state' => 'sent',
        ]);

        $submission->update([
            'completion_email_sent_at' => $timestamp,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $this->submissionId)
            ->first();

        $job = BriefJob::query()
            ->where('job_id', $this->jobId)
            ->first();

        if (! $submission || ! $job) {
            return;
        }

        $errorMessage = mb_substr($exception->getMessage(), 0, 2000);
        $timestamp = now();

        $job->update([
            'status' => BriefJob::STATUS_FAILED,
            'status_detail' => 'failed',
            'progress_percent' => max(1, (int) $job->progress_percent),
            'eta_seconds_remaining' => 0,
            'eta_confidence' => 'high',
            'last_error' => $errorMessage,
            'last_heartbeat_at' => $timestamp,
            'finished_at' => $timestamp,
        ]);
        $this->logLifecycleTransition($submission, $job->fresh(), [
            'phase' => 'failed',
            'error' => $errorMessage,
        ]);

        $submission->update([
            'generation_mode' => 'fallback',
            'generation_note' => $errorMessage,
            'brief_status' => BriefJob::STATUS_FAILED,
            'brief_status_detail' => 'failed',
            'brief_progress_percent' => max(1, (int) $submission->brief_progress_percent),
            'brief_eta_seconds_remaining' => 0,
            'brief_eta_confidence' => 'high',
            'brief_last_heartbeat_at' => $timestamp,
            'brief_finished_at' => $timestamp,
            'brief_last_error' => $errorMessage,
        ]);

        $this->sendCompletionEmailIfNeeded($submission->fresh(), $job->fresh());
    }

    private function logLifecycleTransition(BriefSubmission $submission, BriefJob $job, array $context = []): void
    {
        \Log::info('brief.job.transition', array_merge([
            'submission_id' => $submission->submission_id,
            'job_id' => $job->job_id,
            'status' => $job->status,
            'status_detail' => $job->status_detail,
            'progress_percent' => $job->progress_percent,
            'eta_seconds_remaining' => $job->eta_seconds_remaining,
            'eta_confidence' => $job->eta_confidence,
            'cooldown_until' => $job->cooldown_until?->toIso8601String(),
            'completion_email_state' => $job->completion_email_state,
        ], $context));
    }
}
