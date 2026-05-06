<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Services\WebsiteGeneration\GeneratedSitePreviewService;
use App\Services\WebsiteGeneration\WebsiteArtifactPathResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ClientGeneratedWebsiteController extends Controller
{
    public function __invoke(
        string $submissionId,
        int $version,
        Request $request,
        GeneratedSitePreviewService $previewService,
        WebsiteArtifactPathResolver $resolver
    ): Response {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $providedToken = trim((string) $request->query('t', ''));
        $expectedToken = trim((string) ($submission->published_token ?? ''));

        if ($expectedToken !== '' && ! hash_equals($expectedToken, $providedToken)) {
            abort(403);
        }

        $html = $previewService->getVersionHtml($submission->submission_id, $version, $resolver);

        if (! is_string($html)) {
            abort(404);
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
