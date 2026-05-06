<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdminSubmissionProgressControlController extends Controller
{
    public function __invoke(string $submissionId, Request $request): RedirectResponse
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $action = trim((string) $request->input('action', ''));

        match ($action) {
            'rollback_to_submission' => $this->rollbackToSubmission($submission),
            'rollback_to_brief' => $this->rollbackToBrief($submission),
            'rollback_to_preview' => $this->rollbackToPreview($submission),
            'promote_to_brief' => $this->promoteToBrief($submission),
            'promote_to_preview' => $this->promoteToPreview($submission),
            'promote_to_iteration' => $this->promoteToIteration($submission),
            'promote_to_launch_ready' => $this->promoteToLaunchReady($submission),
            default => null,
        };

        return redirect()
            ->route('admin.submissions.index')
            ->with('status', 'Submission progress updated: ' . $action);
    }

    private function rollbackToSubmission(BriefSubmission $submission): void
    {
        $this->wipeWebsiteGeneration($submission);

        $submission->update([
            'brief_payload' => [],
            'preview_payload' => [],
            'preview_generated_at' => null,
            'iteration_payload' => [],
            'iteration_generated_at' => null,
            'brief_status' => 'queued',
            'brief_status_detail' => 'queued',
            'brief_progress_percent' => 0,
        ]);
    }

    private function rollbackToBrief(BriefSubmission $submission): void
    {
        $this->wipeWebsiteGeneration($submission);

        $submission->update([
            'preview_payload' => [],
            'preview_generated_at' => null,
            'iteration_payload' => [],
            'iteration_generated_at' => null,
            'brief_status' => 'completed',
            'brief_status_detail' => 'completed',
            'brief_progress_percent' => 100,
        ]);
    }

    private function rollbackToPreview(BriefSubmission $submission): void
    {
        $this->wipeWebsiteGeneration($submission);

        $submission->update([
            'iteration_payload' => [],
            'iteration_generated_at' => null,
            'brief_status' => 'completed',
            'brief_status_detail' => 'completed',
            'brief_progress_percent' => 100,
        ]);
    }

    private function promoteToBrief(BriefSubmission $submission): void
    {
        $submission->update([
            'brief_status' => 'completed',
            'brief_status_detail' => 'completed',
            'brief_progress_percent' => 100,
        ]);
    }

    private function promoteToPreview(BriefSubmission $submission): void
    {
        if (! is_array($submission->preview_payload) || $submission->preview_payload === []) {
            $submission->update([
                'preview_payload' => [
                    'hero' => [
                        'headline' => $submission->business_name . ' preview headline',
                    ],
                ],
                'preview_generated_at' => now(),
            ]);
        }
    }

    private function promoteToIteration(BriefSubmission $submission): void
    {
        if (! is_array($submission->iteration_payload) || $submission->iteration_payload === []) {
            $submission->update([
                'iteration_payload' => [
                    'iteration_name' => 'Iteration 1',
                    'project_name' => $submission->business_name . ' Iteration',
                ],
                'iteration_generated_at' => now(),
            ]);
        }
    }

    private function promoteToLaunchReady(BriefSubmission $submission): void
    {
        $version = max(1, (int) $submission->website_generation_version);

        $submission->update([
            'website_generation_status' => 'proposal_ready',
            'website_generation_version' => $version,
            'website_preview_url' => route('briefs.generated-website', [
                'submissionId' => $submission->submission_id,
                'version' => $version,
                't' => $submission->published_token,
            ]),
        ]);
    }

    private function wipeWebsiteGeneration(BriefSubmission $submission): void
    {
        $artifactPath = trim((string) ($submission->website_artifact_path ?? ''));
        if ($artifactPath !== '' && File::exists($artifactPath)) {
            File::deleteDirectory($artifactPath);
        }

        WebsiteGenerationRun::query()
            ->where('submission_id', $submission->submission_id)
            ->delete();

        $submission->update([
            'website_build_spec' => null,
            'website_generation_status' => null,
            'website_generation_version' => 0,
            'website_artifact_path' => null,
            'website_artifact_manifest' => null,
            'website_preview_url' => null,
            'website_generation_last_error' => null,
            'website_generation_started_at' => null,
            'website_generation_finished_at' => null,
        ]);
    }
}
