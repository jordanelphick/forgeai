<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Services\WebsiteGeneration\AgentPromptFactory;
use App\Services\WebsiteGeneration\WebsiteBuildSpecComposer;
use App\Services\WebsiteGeneration\WebsiteGenerationOperationsGuardService;
use App\Services\WebsiteGeneration\WebsiteGenerationReadinessService;
use Illuminate\Contracts\View\View;

class AdminSubmissionDetailController extends Controller
{
    public function __invoke(
        string $submissionId,
        WebsiteGenerationOperationsGuardService $guardService,
        WebsiteGenerationReadinessService $readinessService,
        WebsiteBuildSpecComposer $buildSpecComposer,
        AgentPromptFactory $promptFactory
    ): View
    {
        $submission = BriefSubmission::query()
            ->where('submission_id', $submissionId)
            ->firstOrFail();

        $intakePayload = is_array($submission->intake_payload) ? $submission->intake_payload : [];
        $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
        $previewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];
        $iterationPayload = is_array($submission->iteration_payload) ? $submission->iteration_payload : [];
        $guardrailCapacity = $guardService->evaluateDispatchCapacity();
        $generationReadiness = $readinessService->evaluate();
        $buildSpec = is_array($submission->website_build_spec) && $submission->website_build_spec !== []
            ? $submission->website_build_spec
            : $buildSpecComposer->compose($intakePayload, $briefPayload, $previewPayload);
        $agentPrompts = $promptFactory->phases($buildSpec);

        return view('admin.submission-detail', [
            'submission' => $submission,
            'intakePayload' => $intakePayload,
            'briefPayload' => $briefPayload,
            'previewPayload' => $previewPayload,
            'iterationPayload' => $iterationPayload,
            'intakePayloadJson' => json_encode($intakePayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'briefPayloadJson' => json_encode($briefPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'previewPayloadJson' => json_encode($previewPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'iterationPayloadJson' => json_encode($iterationPayload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
            'guardrailCapacity' => $guardrailCapacity,
            'generationReadiness' => $generationReadiness,
            'agentPrompts' => $agentPrompts,
        ]);
    }
}
