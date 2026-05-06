<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Services\WebsiteGeneration\WebsiteGenerationMetricsService;
use Illuminate\Contracts\View\View;

class AdminSubmissionDashboardController extends Controller
{
    private const MAX_SUBMISSIONS = 100;

    public function __invoke(WebsiteGenerationMetricsService $metricsService): View
    {
        $adminKey = (string) request()->query('admin_key', '');
        $websiteMetrics = $metricsService->buildDashboardMetrics('30d');

        $submissions = BriefSubmission::query()
            ->latest()
            ->take(self::MAX_SUBMISSIONS)
            ->get()
            ->map(function (BriefSubmission $submission) use ($adminKey): array {
                $intakePayload = is_array($submission->intake_payload) ? $submission->intake_payload : [];
                $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];

                return [
                    'submission_id' => $submission->submission_id,
                    'created_at' => $submission->created_at,
                    'detail_url' => route('admin.submissions.show', [
                        'submissionId' => $submission->submission_id,
                        'admin_key' => $adminKey,
                    ]),
                    'business_name' => $submission->business_name,
                    'client_email' => $submission->client_email,
                    'website_url' => $submission->website_url,
                    'industry' => $submission->industry,
                    'selected_plan' => (string) ($intakePayload['selected_plan'] ?? 'Not provided'),
                    'goals' => $this->sanitizeSnippet((string) ($intakePayload['goals'] ?? '')),
                    'transcript' => $this->sanitizeSnippet((string) ($intakePayload['transcript'] ?? '')),
                    'project_name' => (string) ($briefPayload['project_name'] ?? 'Not available'),
                    'target_audience' => (string) ($briefPayload['target_audience'] ?? 'Not available'),
                    'suggested_package' => (string) ($briefPayload['suggested_package'] ?? 'Not available'),
                    'timeline_estimate' => (string) ($briefPayload['timeline_estimate'] ?? 'Not available'),
                    'brief_payload_exists' => $briefPayload !== [],
                    'preview_payload_exists' => is_array($submission->preview_payload) && $submission->preview_payload !== [],
                    'iteration_payload_exists' => is_array($submission->iteration_payload) && $submission->iteration_payload !== [],
                    'launch_ready' => (string) ($submission->website_generation_status ?? '') === 'proposal_ready',
                    'progress_action_url' => route('admin.submissions.progress-control', [
                        'submissionId' => $submission->submission_id,
                    ]),
                ];
            });

        return view('admin.submissions', [
            'submissions' => $submissions,
            'websiteMetrics' => $websiteMetrics,
        ]);
    }

    private function sanitizeSnippet(string $value, int $maxLength = 220): string
    {
        $normalized = trim(preg_replace('/\s+/', ' ', strip_tags($value)) ?? '');

        if ($normalized === '') {
            return 'Not provided';
        }

        if (mb_strlen($normalized) <= $maxLength) {
            return $normalized;
        }

        return mb_substr($normalized, 0, $maxLength - 1) . '…';
    }
}
