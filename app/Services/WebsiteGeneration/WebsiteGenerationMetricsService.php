<?php

namespace App\Services\WebsiteGeneration;

use App\Models\WebsiteGenerationRun;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class WebsiteGenerationMetricsService
{
    public function buildDashboardMetrics(string $windowKey): array
    {
        $windowDays = $windowKey === '7d' ? 7 : 30;
        $window = $this->buildDateWindow($windowDays);
        $runs = WebsiteGenerationRun::query()->get();
        $windowRuns = $runs->filter(fn (WebsiteGenerationRun $run): bool => $this->withinWindow($run->updated_at, $window));
        $completed = $windowRuns->where('status', WebsiteGenerationRun::STATUS_COMPLETED);
        $failed = $windowRuns->where('status', WebsiteGenerationRun::STATUS_FAILED);

        $averageDurationSeconds = (int) round($completed
            ->filter(fn (WebsiteGenerationRun $run): bool => $run->started_at !== null && $run->finished_at !== null)
            ->avg(fn (WebsiteGenerationRun $run): float => (float) max(0, $run->started_at?->diffInSeconds($run->finished_at) ?? 0)) ?? 0);

        $proposalReadyCount = $windowRuns->filter(function (WebsiteGenerationRun $run): bool {
            $manifest = is_array($run->artifact_manifest) ? $run->artifact_manifest : [];
            return (string) data_get($manifest, 'verification.status') === 'passed';
        })->count();

        $throughput = $windowRuns->count();
        $failureRate = $throughput > 0 ? round(($failed->count() / $throughput) * 100, 2) : 0.0;

        return [
            'window' => [
                'key' => $windowDays === 7 ? '7d' : '30d',
                'label' => $windowDays === 7 ? 'Last 7 days' : 'Last 30 days',
                'start' => $window['start'],
                'end' => $window['end'],
            ],
            'kpis' => [
                'total_runs' => $throughput,
                'proposal_ready_runs' => $proposalReadyCount,
                'failed_runs' => $failed->count(),
                'failure_rate' => $failureRate,
                'average_duration_seconds' => $averageDurationSeconds,
            ],
            'recent_runs' => $windowRuns
                ->sortByDesc('updated_at')
                ->take(10)
                ->map(function (WebsiteGenerationRun $run): array {
                    return [
                        'run_id' => $run->run_id,
                        'submission_id' => $run->submission_id,
                        'version' => (int) $run->version,
                        'status' => (string) $run->status,
                        'updated_at' => $run->updated_at?->toIso8601String(),
                    ];
                })
                ->values()
                ->all(),
            'metric_definitions' => [
                'total_runs' => 'All website generation runs updated during the selected window.',
                'proposal_ready_runs' => 'Runs that passed quality and security verification gates.',
                'failed_runs' => 'Runs that ended in failed status.',
                'failure_rate' => 'Failed runs divided by total runs in window.',
                'average_duration_seconds' => 'Average seconds from started_at to finished_at for completed runs.',
            ],
        ];
    }

    private function buildDateWindow(int $days, ?Carbon $endAt = null): array
    {
        $end = ($endAt ?? now())->copy()->endOfDay();
        $start = $end->copy()->subDays($days - 1)->startOfDay();

        return [
            'start' => $start,
            'end' => $end,
        ];
    }

    private function withinWindow(mixed $value, array $window): bool
    {
        if (! $value instanceof Carbon) {
            return false;
        }

        return $value->betweenIncluded($window['start'], $window['end']);
    }
}
