<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Services\BriefPreview\HomepageIterationComposer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BriefIterationPageController extends Controller
{
    public function __invoke(string $submissionId, HomepageIterationComposer $composer, Request $request): View
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $providedToken = trim((string) $request->query('t', ''));
        $expectedToken = trim((string) ($submission->published_token ?? ''));

        if ($expectedToken !== '' && ! hash_equals($expectedToken, $providedToken)) {
            abort(403);
        }

        $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
        $previewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];
        $iterationPayload = is_array($submission->iteration_payload) ? $submission->iteration_payload : [];

        if ($iterationPayload === [] && $briefPayload !== []) {
            $iterationPayload = $composer->compose($briefPayload, [
                'business_name' => $submission->business_name,
                'client_email' => $submission->client_email,
            ], $previewPayload);

            $submission->update([
                'iteration_payload' => $iterationPayload,
                'iteration_generated_at' => now(),
            ]);
        }

        return view('client.brief-iteration', [
            'submission' => $submission,
            'iterationPayload' => $iterationPayload,
        ]);
    }
}
