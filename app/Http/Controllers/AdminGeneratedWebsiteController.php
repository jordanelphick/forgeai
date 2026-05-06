<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateClientWebsiteCode;
use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use App\Services\WebsiteGeneration\GeneratedSitePreviewService;
use App\Services\WebsiteGeneration\WebsiteGenerationAlertService;
use App\Services\WebsiteGeneration\WebsiteArtifactPathResolver;
use App\Services\WebsiteGeneration\WebsiteGenerationOperationsGuardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class AdminGeneratedWebsiteController extends Controller
{
    public function generate(
        string $submissionId,
        WebsiteGenerationOperationsGuardService $guardService,
        WebsiteGenerationAlertService $alertService
    ): RedirectResponse
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $capacity = $guardService->evaluateDispatchCapacity();
        if (! ($capacity['allowed'] ?? false)) {
            $alertService->raiseCapacityAlert((string) $capacity['reason'], $capacity);

            return redirect()
                ->route('admin.submissions.show', ['submissionId' => $submission->submission_id])
                ->withErrors(['website_generation' => 'Website generation capacity unavailable: ' . $capacity['reason']]);
        }

        // Long-running generation must run async in non-test environments to
        // avoid HTTP request timeouts from PHP max_execution_time limits.
        if (app()->environment('testing')) {
            GenerateClientWebsiteCode::dispatchSync($submission->submission_id);
            $submission->refresh();
            $finalStatus = (string) ($submission->website_generation_status ?? 'running');

            return redirect()
                ->route('admin.submissions.show', ['submissionId' => $submission->submission_id])
                ->with('status', 'Website generation completed with status: ' . strtoupper(str_replace('_', ' ', $finalStatus)) . '.');
        }

        GenerateClientWebsiteCode::dispatch($submission->submission_id);

        return redirect()
            ->route('admin.submissions.show', ['submissionId' => $submission->submission_id])
            ->with('status', 'Website generation queued. Refresh this page shortly to view live status updates.');
    }

    public function show(
        string $submissionId,
        int $version,
        GeneratedSitePreviewService $previewService,
        WebsiteArtifactPathResolver $resolver
    ): Response {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $html = $previewService->getVersionHtml($submission->submission_id, $version, $resolver);

        if (! is_string($html)) {
            abort(404);
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function delete(string $submissionId): RedirectResponse
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $artifactRootPath = trim((string) ($submission->website_artifact_path ?? ''));
        if ($artifactRootPath !== '' && File::exists($artifactRootPath)) {
            File::deleteDirectory($artifactRootPath);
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

        return redirect()
            ->route('admin.submissions.show', ['submissionId' => $submission->submission_id])
            ->with('status', 'Generated website code deleted successfully.');
    }
}
