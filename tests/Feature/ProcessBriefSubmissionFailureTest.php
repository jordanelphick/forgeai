<?php

namespace Tests\Feature;

use App\Jobs\ProcessBriefSubmission;
use App\Mail\BriefCompletionNotification;
use App\Models\BriefJob;
use App\Models\BriefSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ProcessBriefSubmissionFailureTest extends TestCase
{
    use RefreshDatabase;

    public function test_failed_job_marks_terminal_failed_state_and_sends_completion_email(): void
    {
        Mail::fake();

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01JFAILSUBMISSION0000000000',
            'brief_job_id' => '01JFAILJOB0000000000000000',
            'published_token' => 'failure-token',
            'business_name' => 'Failure Co',
            'client_email' => 'owner@failureco.example',
            'intake_payload' => ['business_name' => 'Failure Co'],
            'brief_payload' => [],
            'brief_status' => 'running',
            'brief_status_detail' => 'crawling',
            'brief_progress_percent' => 20,
            'brief_eta_seconds_remaining' => 500,
            'brief_eta_confidence' => 'low',
        ]);

        $job = BriefJob::query()->create([
            'job_id' => '01JFAILJOB0000000000000000',
            'submission_id' => $submission->submission_id,
            'status' => 'running',
            'status_detail' => 'crawling',
            'progress_percent' => 20,
            'eta_seconds_remaining' => 500,
            'eta_confidence' => 'low',
            'completion_email_state' => 'pending',
        ]);

        $processJob = new ProcessBriefSubmission($submission->submission_id, $job->job_id);
        $processJob->failed(new \RuntimeException('Simulated processing failure'));

        $submission->refresh();
        $job->refresh();

        $this->assertSame('failed', $submission->brief_status);
        $this->assertSame('failed', $job->status);
        $this->assertSame(0, (int) $submission->brief_eta_seconds_remaining);
        $this->assertSame(0, (int) $job->eta_seconds_remaining);
        $this->assertNotNull($submission->completion_email_sent_at);
        $this->assertNotNull($job->completion_email_sent_at);

        Mail::assertSent(BriefCompletionNotification::class, function (BriefCompletionNotification $mail): bool {
            return str_contains($mail->subjectLine, 'encountered an issue')
                && str_contains($mail->publishedUrl, 't=failure-token');
        });
    }
}
