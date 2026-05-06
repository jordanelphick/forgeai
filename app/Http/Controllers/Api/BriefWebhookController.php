<?php

namespace App\Http\Controllers\Api;

use App\Jobs\ProcessBriefSubmission;
use App\Models\BriefJob;
use App\Models\BriefSubmission;
use App\Services\Brief\BriefEtaEstimator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class BriefWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $incomingPayload = $request->all();

        if (isset($incomingPayload['body']) && is_array($incomingPayload['body'])) {
            $incomingPayload = $incomingPayload['body'];
        }

        $validator = Validator::make($incomingPayload, [
            'business_name' => ['required', 'string', 'max:255'],
            'client_email' => ['required', 'email'],
            'goals' => ['required', 'string', 'min:20'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'industry' => ['nullable', 'string', 'max:255'],
            'transcript' => ['nullable', 'string'],
            'selected_plan' => ['nullable', 'string', 'in:Unified Smooth Decreasing Plan'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();
        $submissionId = (string) Str::ulid();
        $jobId = (string) Str::ulid();
        $publishedToken = hash('sha256', "{$submissionId}|{$jobId}|{$validated['client_email']}");
        $etaEstimator = app(BriefEtaEstimator::class);
        $initialEtaSeconds = $etaEstimator->estimateInitialSeconds($validated);

        BriefSubmission::query()->updateOrCreate(
            ['submission_id' => $submissionId],
            [
                'brief_job_id' => $jobId,
                'business_name' => (string) ($validated['business_name'] ?? ''),
                'client_email' => (string) ($validated['client_email'] ?? ''),
                'industry' => (string) ($validated['industry'] ?? ''),
                'website_url' => (string) ($validated['website_url'] ?? ''),
                'generation_mode' => 'queued',
                'generation_note' => null,
                'intake_payload' => $validated,
                'brief_payload' => [],
                'brief_status' => BriefJob::STATUS_QUEUED,
                'brief_status_detail' => 'queued',
                'brief_progress_percent' => 0,
                'brief_eta_seconds_remaining' => $initialEtaSeconds,
                'brief_eta_confidence' => 'low',
                'brief_started_at' => null,
                'brief_finished_at' => null,
                'brief_last_heartbeat_at' => now(),
                'brief_last_error' => null,
                'published_token' => $publishedToken,
                'completion_email_sent_at' => null,
            ]
        );

        BriefJob::query()->create([
            'job_id' => $jobId,
            'submission_id' => $submissionId,
            'target_url' => (string) ($validated['website_url'] ?? ''),
            'status' => BriefJob::STATUS_QUEUED,
            'status_detail' => 'queued',
            'last_heartbeat_at' => now(),
            'progress_percent' => 0,
            'eta_seconds_remaining' => $initialEtaSeconds,
            'eta_confidence' => 'low',
            'completion_email_state' => 'pending',
        ]);

        \Log::info('brief.job.transition', [
            'submission_id' => $submissionId,
            'job_id' => $jobId,
            'status' => BriefJob::STATUS_QUEUED,
            'status_detail' => 'queued',
            'progress_percent' => 0,
            'eta_seconds_remaining' => $initialEtaSeconds,
            'eta_confidence' => 'low',
            'website_url' => (string) ($validated['website_url'] ?? ''),
        ]);

        if (Queue::getDefaultDriver() === 'sync') {
            ProcessBriefSubmission::dispatchSync($submissionId, $jobId);
        } else {
            ProcessBriefSubmission::dispatch($submissionId, $jobId);
        }

        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->first();

        $responsePayload = [
            'submission_id' => $submissionId,
            'job_id' => $jobId,
            'status' => $submission?->brief_status ?? BriefJob::STATUS_QUEUED,
            'published_url' => route('briefs.published', [
                'submissionId' => $submissionId,
                't' => $publishedToken,
            ]),
            'status_url' => route('brief.status.show', ['submissionId' => $submissionId]),
        ];

        $briefPayload = is_array($submission?->brief_payload) ? $submission->brief_payload : [];

        if ($briefPayload !== []) {
            $responsePayload = array_merge($briefPayload, $responsePayload);
        } else {
            $responsePayload['message'] = 'Brief generation queued. Visit the published page to follow live progress.';
        }

        return response()->json($responsePayload);
    }
}
