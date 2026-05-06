<?php

namespace App\Jobs;

use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use App\Services\WebsiteGeneration\WebsiteQualityGateService;
use App\Services\WebsiteGeneration\WebsiteSecurityScanService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class VerifyGeneratedWebsiteCode implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly string $runId
    ) {
    }

    public function handle(
        WebsiteQualityGateService $qualityGateService,
        WebsiteSecurityScanService $securityScanService
    ): void
    {
        $run = WebsiteGenerationRun::query()
            ->where('run_id', $this->runId)
            ->first();

        if (! $run || $run->status !== WebsiteGenerationRun::STATUS_COMPLETED) {
            return;
        }

        $manifest = is_array($run->artifact_manifest) ? $run->artifact_manifest : [];
        $materializedManifest = is_array($manifest['materialized'] ?? null)
            ? $manifest['materialized']
            : [];
        $quality = $qualityGateService->evaluate($materializedManifest);
        $security = $securityScanService->scan($materializedManifest);
        $isPassed = $quality['status'] === 'passed' && $security['status'] === 'passed';

        $manifest['verification'] = [
            'status' => $isPassed ? 'passed' : 'failed',
            'verified_at' => now()->toIso8601String(),
            'quality' => $quality,
            'security' => $security,
        ];

        $run->update([
            'artifact_manifest' => $manifest,
            'status' => $isPassed ? WebsiteGenerationRun::STATUS_COMPLETED : WebsiteGenerationRun::STATUS_FAILED,
            'error_message' => $isPassed ? null : 'Quality/security gates failed during verification.',
            'finished_at' => now(),
        ]);

        $submission = BriefSubmission::query()
            ->where('submission_id', $run->submission_id)
            ->first();

        if (! $submission) {
            return;
        }

        $submission->update([
            'website_generation_status' => $isPassed ? 'proposal_ready' : WebsiteGenerationRun::STATUS_FAILED,
            'website_generation_last_error' => $isPassed ? null : 'Quality/security gates failed during verification.',
            'website_generation_finished_at' => now(),
        ]);
    }
}
