<?php

namespace App\Http\Controllers;

use App\Models\BriefSubmission;
use App\Models\BriefJob;
use App\Services\BriefPreview\HomepagePreviewComposer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BriefClientReportController extends Controller
{
    private const DEFAULT_EMPTY_MESSAGE = 'No evidence captured yet.';

    public function __invoke(string $submissionId, HomepagePreviewComposer $composer, Request $request): View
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
        $briefStatus = (string) ($submission->brief_status ?? '');
        $hasBriefPayload = $briefPayload !== [];
        $isProcessing = $briefStatus !== '' && ! in_array($briefStatus, [
            BriefJob::STATUS_COMPLETED,
            BriefJob::STATUS_PARTIAL,
            BriefJob::STATUS_FAILED,
        ], true) && ! $hasBriefPayload;

        if ($previewPayload === [] && $briefPayload !== [] && ! $isProcessing) {
            $previewPayload = $composer->compose($briefPayload, [
                'business_name' => $submission->business_name,
                'client_email' => $submission->client_email,
            ]);

            $submission->update([
                'preview_payload' => $previewPayload,
                'preview_generated_at' => now(),
            ]);
        }

        $auditText = trim((string) ($briefPayload['existing_website_audit'] ?? ''));
        $analysis = $this->analyzeAuditText($auditText);
        $findingScore = $this->calculateFindingScore($analysis);

        return view('client.brief-report', [
            'submission' => $submission,
            'briefPayload' => $briefPayload,
            'auditAnalysis' => $analysis,
            'findingScore' => $findingScore,
            'findingScoreLabel' => $this->findingScoreLabel($findingScore),
            'recommendations' => $this->buildRecommendations($briefPayload, $analysis),
            'positiveSignals' => $analysis['positive'] === [] ? [self::DEFAULT_EMPTY_MESSAGE] : $analysis['positive'],
            'riskSignals' => $analysis['risk'] === [] ? [self::DEFAULT_EMPTY_MESSAGE] : $analysis['risk'],
            'previewUrl' => route('briefs.preview', ['submissionId' => $submission->submission_id]),
            'iterationUrl' => route('briefs.iteration-1', ['submissionId' => $submission->submission_id, 't' => $submission->published_token]),
            'previewGeneratedAt' => $submission->fresh()->preview_generated_at,
            'briefStatus' => (string) $submission->brief_status,
            'briefStatusDetail' => (string) ($submission->brief_status_detail ?? ''),
            'briefProgressPercent' => (int) $submission->brief_progress_percent,
            'briefEtaSecondsRemaining' => $submission->brief_eta_seconds_remaining,
            'briefEtaConfidence' => (string) ($submission->brief_eta_confidence ?? 'low'),
            'briefStartedAt' => $submission->brief_started_at,
            'briefFinishedAt' => $submission->brief_finished_at,
            'briefLastError' => $submission->brief_last_error,
            'statusUrl' => route('brief.status.show', ['submissionId' => $submission->submission_id]),
            'isProcessing' => $isProcessing,
        ]);
    }

    private function analyzeAuditText(string $auditText): array
    {
        $normalized = strtolower($auditText);
        $sentences = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            preg_split('/[\.\n]+/', $auditText) ?: []
        )));

        $positiveKeywords = ['clear', 'strong', 'trust', 'credible', 'improved', 'optimized', 'effective', 'consistent', 'readable', 'conversion'];
        $riskKeywords = ['weak', 'missing', 'poor', 'confusing', 'slow', 'outdated', 'issue', 'risk', 'problem', 'drop-off', 'friction'];

        $positive = array_slice(array_values(array_filter(
            $sentences,
            static fn (string $sentence): bool => collect($positiveKeywords)->contains(
                static fn (string $keyword): bool => str_contains(strtolower($sentence), $keyword)
            )
        )), 0, 4);

        $risk = array_slice(array_values(array_filter(
            $sentences,
            static fn (string $sentence): bool => collect($riskKeywords)->contains(
                static fn (string $keyword): bool => str_contains(strtolower($sentence), $keyword)
            )
        )), 0, 4);

        return [
            'sentence_count' => count($sentences),
            'positive' => $positive,
            'risk' => $risk,
            'keyword_hits' => [
                'positive' => count(array_filter(
                    $positiveKeywords,
                    static fn (string $keyword): bool => str_contains($normalized, $keyword)
                )),
                'risk' => count(array_filter(
                    $riskKeywords,
                    static fn (string $keyword): bool => str_contains($normalized, $keyword)
                )),
            ],
        ];
    }

    private function calculateFindingScore(array $analysis): int
    {
        $baseScore = 40;
        $depthBonus = min(25, (int) $analysis['sentence_count'] * 3);
        $positiveBonus = min(20, (int) ($analysis['keyword_hits']['positive'] ?? 0) * 4);
        $riskPenalty = min(20, (int) ($analysis['keyword_hits']['risk'] ?? 0) * 2);
        $score = $baseScore + $depthBonus + $positiveBonus - $riskPenalty;

        return max(20, min(95, $score));
    }

    private function findingScoreLabel(int $score): string
    {
        if ($score >= 75) {
            return 'Strong actionability and insight depth.';
        }

        if ($score >= 55) {
            return 'Moderate quality. Recommended before build kickoff.';
        }

        return 'Low signal. More discovery detail is required.';
    }

    private function buildRecommendations(array $briefPayload, array $analysis): array
    {
        $recommendations = [];
        $projectName = (string) ($briefPayload['project_name'] ?? $briefPayload['business_name'] ?? 'this project');

        if (($analysis['risk'] ?? []) !== []) {
            $recommendations[] = "Prioritize the top three conversion and trust risks for {$projectName} and assign owner/date for each action.";
        }

        if (is_array($briefPayload['key_pages'] ?? null) && $briefPayload['key_pages'] !== []) {
            $recommendations[] = "Map each key page to one primary CTA and one trust signal to reduce decision friction.";
        }

        $recommendations[] = "Turn this brief into a 7-day quick-wins sprint and a 30-day strategic optimization sprint.";
        $recommendations[] = 'Run A/B tests for CTA hierarchy, proof placement, and objection-handling copy on highest-traffic pages.';

        return array_slice($recommendations, 0, 4);
    }
}
