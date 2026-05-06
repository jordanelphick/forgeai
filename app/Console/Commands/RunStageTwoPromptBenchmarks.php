<?php

namespace App\Console\Commands;

use App\Services\StageTwo\StageTwoPromptBenchmarkService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('stage-two:benchmark {--limit=100 : Number of records to evaluate (max 500)}')]
#[Description('Run Stage 2 prompt quality/latency benchmark report')]
class RunStageTwoPromptBenchmarks extends Command
{
    public function handle(StageTwoPromptBenchmarkService $benchmarkService): int
    {
        $limit = (int) $this->option('limit');
        $report = $benchmarkService->benchmark($limit);

        $this->info('Stage 2 Prompt Benchmark Report');
        $this->line("Sample size: {$report['sample_size']}");

        $this->newLine();
        $this->info('Quality');
        $this->line('Average score: ' . ($report['quality']['avg_quality_score'] ?? 'N/A'));
        $this->line('Min score: ' . ($report['quality']['min_quality_score'] ?? 'N/A'));
        $this->line('Max score: ' . ($report['quality']['max_quality_score'] ?? 'N/A'));
        $this->line('Pass rate: ' . $report['quality']['quality_pass_rate'] . '%');

        $this->newLine();
        $this->info('Latency (ms)');
        $this->line('Average generation: ' . ($report['latency']['avg_generation_latency_ms'] ?? 'N/A'));
        $this->line('Average writeback: ' . ($report['latency']['avg_writeback_latency_ms'] ?? 'N/A'));
        $this->line('Average end-to-end: ' . ($report['latency']['avg_end_to_end_latency_ms'] ?? 'N/A'));

        $this->newLine();
        $this->info('Writeback');
        $this->line('Attempted: ' . $report['writeback']['attempted_count']);
        $this->line('Successful: ' . $report['writeback']['successful_count']);
        $this->line('Success rate: ' . $report['writeback']['success_rate'] . '%');

        $this->newLine();
        $this->info('Release Gates');
        $this->line('Strategic depth pass rate: ' . ($report['release_gates']['strategic_depth_pass_rate'] ?? 'N/A') . '%');
        $this->line('Conversion architecture pass rate: ' . ($report['release_gates']['conversion_architecture_pass_rate'] ?? 'N/A') . '%');
        $this->line('Tool instruction integrity pass rate: ' . ($report['release_gates']['tool_instruction_integrity_pass_rate'] ?? 'N/A') . '%');

        $this->newLine();
        $this->info('Layered Depth');
        $this->line('Average strategic depth: ' . ($report['layered_depth']['avg_strategic_depth_score'] ?? 'N/A'));
        $this->line('Min strategic depth: ' . ($report['layered_depth']['min_strategic_depth_score'] ?? 'N/A'));
        $this->line('Max strategic depth: ' . ($report['layered_depth']['max_strategic_depth_score'] ?? 'N/A'));

        $this->newLine();
        $this->info('Intake Funnel');
        $this->line('Records with intake context: ' . ($report['intake_funnel']['records_with_intake_context'] ?? 0));
        $this->line('Average completion rate: ' . ($report['intake_funnel']['avg_completion_rate'] ?? 'N/A') . '%');
        $this->line('80%+ completion records: ' . ($report['intake_funnel']['high_completion_rate_80_plus'] ?? 0));

        $trendRows = collect($report['quality_trends'])
            ->map(fn (array $trend) => [
                $trend['project_name'] ?? 'Unknown',
                $trend['source_page_id'],
                "{$trend['first_prompt_version']} -> {$trend['latest_prompt_version']}",
                $trend['first_quality_score'],
                $trend['latest_quality_score'],
                $trend['quality_delta'],
            ])
            ->all();

        $this->newLine();
        $this->info('Quality Trends');
        if ($trendRows === []) {
            $this->line('No multi-version prompt history available yet.');
        } else {
            $this->table(
                ['Project', 'Source Page', 'Versions', 'First Score', 'Latest Score', 'Delta'],
                $trendRows
            );
        }

        return self::SUCCESS;
    }
}
