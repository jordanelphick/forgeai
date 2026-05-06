<?php

namespace App\Jobs;

use App\Models\BriefSubmission;
use App\Models\WebsiteGenerationRun;
use App\Services\WebsiteGeneration\CursorCloudWebsiteGenerator;
use App\Services\WebsiteGeneration\GeneratedSiteMaterializer;
use App\Services\WebsiteGeneration\WebsiteGenerationAlertService;
use App\Services\WebsiteGeneration\WebsiteGenerationOperationsGuardService;
use App\Services\WebsiteGeneration\WebsiteArtifactPathResolver;
use App\Services\WebsiteGeneration\WebsiteBuildSpecComposer;
use App\Services\WebsiteGeneration\WebsiteProjectProvisioner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

class GenerateClientWebsiteCode implements ShouldQueue
{
    use Queueable;

    public int $timeout = 1800;

    public int $tries = 1;

    public function __construct(
        private readonly string $submissionId
    ) {
    }

    public function handle(
        WebsiteBuildSpecComposer $buildSpecComposer,
        CursorCloudWebsiteGenerator $cloudGenerator,
        GeneratedSiteMaterializer $materializer,
        WebsiteProjectProvisioner $projectProvisioner,
        WebsiteArtifactPathResolver $pathResolver,
        WebsiteGenerationOperationsGuardService $guardService,
        WebsiteGenerationAlertService $alertService
    ): void {
        $submission = BriefSubmission::query()
            ->where('submission_id', $this->submissionId)
            ->first();

        if (! $submission) {
            return;
        }

        $capacity = $guardService->evaluateDispatchCapacity();
        if (! ($capacity['allowed'] ?? false)) {
            $alertService->raiseCapacityAlert((string) $capacity['reason'], $capacity);

            $submission->update([
                'website_generation_status' => WebsiteGenerationRun::STATUS_FAILED,
                'website_generation_last_error' => 'Capacity guardrail blocked generation: ' . ($capacity['reason'] ?? 'unknown'),
                'website_generation_finished_at' => now(),
            ]);

            return;
        }

        $version = ((int) ($submission->website_generation_version ?? 0)) + 1;
        $intakePayload = is_array($submission->intake_payload) ? $submission->intake_payload : [];
        $briefPayload = is_array($submission->brief_payload) ? $submission->brief_payload : [];
        $previewPayload = is_array($submission->preview_payload) ? $submission->preview_payload : [];
        $buildSpec = $buildSpecComposer->compose($intakePayload, $briefPayload, $previewPayload);
        $artifactRoot = $pathResolver->rootPath($submission->submission_id, $version);
        $runId = strtolower((string) Str::ulid());

        $run = WebsiteGenerationRun::query()->create([
            'run_id' => $runId,
            'submission_id' => $submission->submission_id,
            'version' => $version,
            'status' => WebsiteGenerationRun::STATUS_RUNNING,
            'build_spec_payload' => $buildSpec,
            'artifact_root_path' => $artifactRoot,
            'started_at' => now(),
        ]);

        $submission->update([
            'website_build_spec' => $buildSpec,
            'website_generation_status' => WebsiteGenerationRun::STATUS_RUNNING,
            'website_generation_version' => $version,
            'website_artifact_path' => $artifactRoot,
            'website_generation_started_at' => now(),
            'website_generation_last_error' => null,
        ]);

        try {
            $provisioning = $projectProvisioner->provision($submission->submission_id, $version, $pathResolver);
            $provisionedRepoUrl = (string) data_get($provisioning, 'github_repository.url', '');

            $result = $cloudGenerator->generate(
                $submission,
                $buildSpec,
                $version,
                $provisionedRepoUrl !== '' ? $provisionedRepoUrl : null
            );

            if (($result['status'] ?? 'failed') !== 'completed') {
                throw new \RuntimeException((string) ($result['error_message'] ?? 'Website generation failed.'));
            }

            $projectProvisioner->syncGeneratedBranchToSource(
                (string) data_get($provisioning, 'source_path', ''),
                (string) ($result['working_branch'] ?? '')
            );

            $materializedManifest = $materializer->materialize(
                $buildSpec,
                $submission->submission_id,
                $version,
                $pathResolver
            );

            $run->update([
                'status' => WebsiteGenerationRun::STATUS_COMPLETED,
                'agent_topology' => $result['agent_topology'] ?? [],
                'agent_run_refs' => $result['agent_run_refs'] ?? [],
                'artifact_manifest' => array_merge(
                    is_array($result['artifact_manifest'] ?? null) ? $result['artifact_manifest'] : [],
                    [
                        'materialized' => $materializedManifest,
                        'provisioning' => $provisioning,
                    ]
                ),
                'finished_at' => now(),
            ]);

            $submission->update([
                'website_generation_status' => WebsiteGenerationRun::STATUS_COMPLETED,
                'website_artifact_manifest' => $materializedManifest,
                'website_preview_url' => route('briefs.generated-website', [
                    'submissionId' => $submission->submission_id,
                    'version' => $version,
                    't' => $submission->published_token,
                ]),
                'website_generation_finished_at' => now(),
            ]);

            VerifyGeneratedWebsiteCode::dispatch($run->run_id);
        } catch (\Throwable $exception) {
            $run->update([
                'status' => WebsiteGenerationRun::STATUS_FAILED,
                'error_message' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            $submission->update([
                'website_generation_status' => WebsiteGenerationRun::STATUS_FAILED,
                'website_generation_last_error' => $exception->getMessage(),
                'website_generation_finished_at' => now(),
            ]);
        }
    }
}
