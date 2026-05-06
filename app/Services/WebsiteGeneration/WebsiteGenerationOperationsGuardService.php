<?php

namespace App\Services\WebsiteGeneration;

use App\Models\WebsiteGenerationRun;

class WebsiteGenerationOperationsGuardService
{
    private const RUN_STALE_MINUTES = 30;

    public function evaluateDispatchCapacity(): array
    {
        $maxConcurrentRuns = max(1, (int) config('website_generation.max_concurrent_runs', 2));
        $dailyRunBudget = max(1, (int) config('website_generation.daily_run_budget', 25));
        $this->markStaleRunsAsFailed();

        $runningCount = WebsiteGenerationRun::query()
            ->where('status', WebsiteGenerationRun::STATUS_RUNNING)
            ->distinct('submission_id')
            ->count();

        $todayRunCount = WebsiteGenerationRun::query()
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($runningCount >= $maxConcurrentRuns) {
            return [
                'allowed' => false,
                'reason' => 'concurrency_limit_reached',
                'running_count' => $runningCount,
                'max_concurrent_runs' => $maxConcurrentRuns,
                'daily_run_count' => $todayRunCount,
                'daily_run_budget' => $dailyRunBudget,
            ];
        }

        if ($todayRunCount >= $dailyRunBudget) {
            return [
                'allowed' => false,
                'reason' => 'daily_budget_reached',
                'running_count' => $runningCount,
                'max_concurrent_runs' => $maxConcurrentRuns,
                'daily_run_count' => $todayRunCount,
                'daily_run_budget' => $dailyRunBudget,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'running_count' => $runningCount,
            'max_concurrent_runs' => $maxConcurrentRuns,
            'daily_run_count' => $todayRunCount,
            'daily_run_budget' => $dailyRunBudget,
        ];
    }

    private function markStaleRunsAsFailed(): void
    {
        $staleBefore = now()->subMinutes(self::RUN_STALE_MINUTES);

        WebsiteGenerationRun::query()
            ->where('status', WebsiteGenerationRun::STATUS_RUNNING)
            ->where(function ($query) use ($staleBefore): void {
                $query->where('started_at', '<', $staleBefore)
                    ->orWhere('updated_at', '<', $staleBefore);
            })
            ->update([
                'status' => WebsiteGenerationRun::STATUS_FAILED,
                'error_message' => 'Run timed out and was auto-failed by capacity guard stale-run sweep.',
                'finished_at' => now(),
            ]);
    }
}
