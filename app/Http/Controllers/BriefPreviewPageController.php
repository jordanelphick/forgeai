<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Services\BriefPreview\HomepagePreviewComposer;
use Illuminate\Contracts\View\View;

class BriefPreviewPageController extends Controller
{
    public function __invoke(string $submissionId, HomepagePreviewComposer $composer): View
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
        $previewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];

        if ($previewPayload === []) {
            $previewPayload = $composer->compose($briefPayload, [
                'business_name' => $submission->business_name,
                'client_email' => $submission->client_email,
            ]);

            $submission->update([
                'preview_payload' => $previewPayload,
                'preview_generated_at' => now(),
            ]);
        }

        return view('client.brief-preview', [
            'submission' => $submission,
            'previewPayload' => $previewPayload,
        ]);
    }
}
