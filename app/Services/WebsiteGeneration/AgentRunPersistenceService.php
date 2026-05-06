<?php

namespace App\Services\WebsiteGeneration;

class AgentRunPersistenceService
{
    public function initializePhaseRefs(array $phases): array
    {
        $refs = [];

        foreach ($phases as $phase) {
            $phaseName = (string) ($phase['phase'] ?? 'phase');
            $refs[$phaseName] = [
                'status' => 'queued',
                'agent_id' => null,
                'run_id' => null,
                'started_at' => null,
                'finished_at' => null,
                'error' => null,
            ];
        }

        return $refs;
    }

    public function markPhaseRunning(array $refs, string $phase, string $agentId, string $runId): array
    {
        $refs[$phase] = array_merge($refs[$phase] ?? [], [
            'status' => 'running',
            'agent_id' => $agentId,
            'run_id' => $runId,
            'started_at' => now()->toIso8601String(),
            'error' => null,
        ]);

        return $refs;
    }

    public function markPhaseCompleted(array $refs, string $phase): array
    {
        $refs[$phase] = array_merge($refs[$phase] ?? [], [
            'status' => 'completed',
            'finished_at' => now()->toIso8601String(),
        ]);

        return $refs;
    }

    public function markPhaseFailed(array $refs, string $phase, string $errorMessage): array
    {
        $refs[$phase] = array_merge($refs[$phase] ?? [], [
            'status' => 'failed',
            'finished_at' => now()->toIso8601String(),
            'error' => $errorMessage,
        ]);

        return $refs;
    }
}
