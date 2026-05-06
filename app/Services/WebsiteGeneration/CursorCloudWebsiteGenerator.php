<?php

namespace App\Services\WebsiteGeneration;

use App\Models\BriefSubmission;
use Illuminate\Support\Facades\Process;

class CursorCloudWebsiteGenerator
{
    public function __construct(
        private readonly AgentPromptFactory $promptFactory,
        private readonly AgentRunPersistenceService $runPersistence
    ) {
    }

    public function generate(BriefSubmission $submission, array $buildSpec, int $version, ?string $repoUrlOverride = null): array
    {
        $phases = $this->promptFactory->phases($buildSpec);
        $phaseRefs = $this->runPersistence->initializePhaseRefs($phases);
        $agentTopology = [];
        $apiKey = trim((string) config('website_generation.cursor_api_key', config('services.cursor_cloud_agent.api_key', '')));
        $repoUrl = trim((string) ($repoUrlOverride ?? config('website_generation.cloud_repo_url', '')));
        $baseBranch = trim((string) config('website_generation.cloud_base_branch', 'main'));
        $model = trim((string) config('website_generation.agent_model', 'auto'));
        $isTesting = app()->environment('testing');
        $mode = $isTesting ? 'simulated' : 'cloud';
        $workingBranch = '';

        if (! $isTesting && ($apiKey === '' || $repoUrl === '')) {
            return [
                'status' => 'failed',
                'error_message' => 'Real Cursor agent execution requires CURSOR_API_KEY and WEBSITE_GENERATION_CLOUD_REPO_URL.',
                'agent_topology' => [],
                'agent_run_refs' => $phaseRefs,
                'artifact_manifest' => [],
                'runtime_mode' => 'cloud',
            ];
        }

        foreach ($phases as $phaseDefinition) {
            $phase = (string) $phaseDefinition['phase'];
            $prompt = (string) ($phaseDefinition['prompt'] ?? '');

            $execution = $isTesting
                ? $this->simulatePhaseExecution($phase, $prompt)
                : $this->runRealCursorPhase(
                    submissionId: $submission->submission_id,
                    version: $version,
                    workingBranch: $workingBranch,
                    phase: $phase,
                    prompt: $prompt,
                    apiKey: $apiKey,
                    repoUrl: $repoUrl,
                    baseBranch: $baseBranch,
                    model: $model
                );

            if (($execution['status'] ?? 'error') !== 'completed') {
                $phaseRefs = $this->runPersistence->markPhaseFailed(
                    $phaseRefs,
                    $phase,
                    (string) ($execution['message'] ?? 'Phase execution failed.')
                );

                $agentTopology[] = [
                    'phase' => $phase,
                    'mode' => $mode,
                    'agent_id' => $execution['agent_id'] ?? null,
                    'run_id' => $execution['run_id'] ?? null,
                    'prompt' => $prompt,
                    'prompt_digest' => substr(hash('sha256', $prompt), 0, 16),
                    'error' => (string) ($execution['message'] ?? 'Phase execution failed.'),
                ];

                return [
                    'status' => 'failed',
                    'error_message' => (string) ($execution['message'] ?? 'Phase execution failed.'),
                    'agent_topology' => $agentTopology,
                    'agent_run_refs' => $phaseRefs,
                    'artifact_manifest' => [],
                    'runtime_mode' => $mode,
                ];
            }

            $phaseRefs = $this->runPersistence->markPhaseRunning(
                $phaseRefs,
                $phase,
                (string) ($execution['agent_id'] ?? ''),
                (string) ($execution['run_id'] ?? '')
            );
            $phaseRefs = $this->runPersistence->markPhaseCompleted($phaseRefs, $phase);
            if (trim((string) ($execution['generated_branch'] ?? '')) !== '') {
                $workingBranch = trim((string) $execution['generated_branch']);
            }

            $agentTopology[] = [
                'phase' => $phase,
                'mode' => $mode,
                'agent_id' => $execution['agent_id'] ?? null,
                'run_id' => $execution['run_id'] ?? null,
                'prompt' => $prompt,
                'prompt_digest' => substr(hash('sha256', $prompt), 0, 16),
                'message' => $execution['message'] ?? null,
            ];
        }

        $artifactManifest = [
            'submission_id' => $submission->submission_id,
            'version' => $version,
            'generator_runtime' => $mode,
            'working_branch' => $workingBranch !== '' ? $workingBranch : $baseBranch,
            'phase_order' => array_map(
                static fn (array $item): string => (string) $item['phase'],
                $agentTopology
            ),
            'generated_at' => now()->toIso8601String(),
        ];

        return [
            'status' => 'completed',
            'agent_topology' => $agentTopology,
            'agent_run_refs' => $phaseRefs,
            'artifact_manifest' => $artifactManifest,
            'runtime_mode' => $mode,
            'working_branch' => $workingBranch !== '' ? $workingBranch : $baseBranch,
        ];
    }

    private function runRealCursorPhase(
        string $submissionId,
        int $version,
        string $workingBranch,
        string $phase,
        string $prompt,
        string $apiKey,
        string $repoUrl,
        string $baseBranch,
        string $model
    ): array {
        $payload = json_encode([
            'apiKey' => $apiKey,
            'prompt' => $prompt,
            'repoUrl' => $repoUrl,
            'startingRef' => $workingBranch !== '' ? $workingBranch : $baseBranch,
            'model' => $model,
        ], JSON_UNESCAPED_SLASHES);

        $command = 'node ' . escapeshellarg(base_path('scripts/run-cursor-website-agent.mjs')) . ' ' . escapeshellarg((string) $payload);
        $result = Process::timeout(900)->run($command);

        if (! $result->successful()) {
            $normalizedMessage = $this->normalizeExecutionFailureMessage(
                trim($result->errorOutput()) !== '' ? trim($result->errorOutput()) : trim($result->output())
            );

            return [
                'status' => 'error',
                'message' => $normalizedMessage,
                'agent_id' => null,
                'run_id' => null,
            ];
        }

        $decoded = json_decode($result->output(), true);
        if (! is_array($decoded)) {
            return [
                'status' => 'error',
                'message' => 'Invalid Cursor agent response payload.',
                'agent_id' => null,
                'run_id' => null,
            ];
        }

        return [
            'status' => (string) ($decoded['status'] ?? 'error'),
            'message' => (string) ($decoded['message'] ?? ''),
            'agent_id' => $decoded['agent_id'] ?? null,
            'run_id' => $decoded['run_id'] ?? null,
            'generated_branch' => $decoded['generated_branch'] ?? null,
        ];
    }

    private function isCursorSdkNativeBindingFailure(string $output): bool
    {
        $normalized = strtolower($output);

        return str_contains($normalized, 'could not locate the bindings file')
            && str_contains($normalized, 'sqlite3')
            && str_contains($normalized, 'node_sqlite3.node');
    }

    private function simulatePhaseExecution(string $phase, string $prompt): array
    {
        return [
            'status' => 'completed',
            'message' => 'Simulated execution for ' . $phase,
            'agent_id' => 'sim-agent-' . substr(hash('sha256', $phase), 0, 12),
            'run_id' => 'sim-run-' . substr(hash('sha256', $prompt), 0, 12),
        ];
    }

    private function normalizeExecutionFailureMessage(string $raw): string
    {
        $message = trim($raw);
        $decoded = json_decode($message, true);
        if (is_array($decoded) && isset($decoded['message']) && is_string($decoded['message'])) {
            $message = trim((string) $decoded['message']);
        }

        $normalized = strtolower($message);
        if (str_contains($normalized, '[feature_unavailable]') && str_contains($normalized, 'storage mode is disabled')) {
            return 'Cursor Cloud Agent storage mode is disabled for this API key/workspace. Enable Storage mode in Cursor settings for API agents, then retry generation.';
        }

        return $message;
    }
}
