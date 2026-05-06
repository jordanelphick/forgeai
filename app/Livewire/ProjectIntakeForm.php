<?php

namespace App\Livewire;

use App\Http\Controllers\Api\BriefWebhookController;
use Livewire\Component;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class ProjectIntakeForm extends Component
{
    public $business_name = '';
    public $client_email = '';
    public $website_url = '';
    public $industry = '';
    public $target_audience = '';
    public $current_challenges = '';
    public $main_business_goals = '';
    public $primary_conversion_goals = '';
    public $brand_positioning = '';
    public $preferred_aesthetic = '';
    public $must_have_elements = '';
    public $things_to_avoid = '';
    public $brand_guidelines_assets = '';
    public $competitor_references = '';
    public $selected_plan = 'Unified Smooth Decreasing Plan';
    public $unified_plan_acknowledged = false;

    public $success = false;
    public $error = '';
    public $briefResult = [];
    public $isReviewInProgress = false;
    public $reviewStartedAt = null;
    public $estimatedReviewSeconds = 90;
    public $isTestingMode = false;
    public $currentStep = 1;

    protected $rules = [
        'business_name' => 'required|string|max:255',
        'client_email'  => 'required|email',
        'website_url' => 'nullable|url|max:255',
        'industry' => 'nullable|string|max:255',
        'target_audience' => 'nullable|string|max:1000',
        'current_challenges' => 'nullable|string|max:2000',
        'main_business_goals' => 'required|string|min:10|max:2000',
        'primary_conversion_goals' => 'required|string|min:10|max:2000',
        'brand_positioning' => 'required|string|min:10|max:1000',
        'preferred_aesthetic' => 'nullable|string|max:1000',
        'must_have_elements' => 'nullable|string|max:2000',
        'things_to_avoid' => 'nullable|string|max:2000',
        'brand_guidelines_assets' => 'nullable|string|max:2000',
        'competitor_references' => 'nullable|string|max:2000',
        'selected_plan' => 'required|in:Unified Smooth Decreasing Plan',
        'unified_plan_acknowledged' => 'accepted',
    ];

    public function mount()
    {
        $this->isTestingMode = app()->environment(['local', 'testing']);
    }

    public function submit()
    {
        $this->website_url = $this->normalizeWebsiteUrl($this->website_url);
        $this->validate();
        $this->error = '';
        $this->briefResult = [];
        $this->success = true;
        $this->isReviewInProgress = true;
        $this->reviewStartedAt = time();

        try {
            $goals = $this->buildGoalsSummary();
            $transcript = $this->buildTranscriptNotes();
            $payload = [
                'business_name' => $this->business_name,
                'client_email'   => $this->client_email,
                'website_url'    => $this->website_url,
                'industry'       => $this->industry,
                'selected_plan'  => $this->selected_plan,
                'goals'          => $goals,
                'transcript'     => $transcript,
            ];

            $internalRequest = Request::create('/api/brief-webhook', 'POST', $payload);
            $response = app(BriefWebhookController::class)->__invoke($internalRequest);

            if ($response->isSuccessful()) {
                $responseBody = $response->getData(true);
                $this->briefResult = $this->extractBriefResult($responseBody);
                $this->success = true;
                $this->isReviewInProgress = false;
                $this->reviewStartedAt = null;
                $this->error = '';
            } else {
                $responseBody = $response->getData(true);
                $this->error = (string) ($responseBody['message'] ?? 'Failed to submit. Please try again.');

                if (isset($responseBody['errors']) && is_array($responseBody['errors'])) {
                    foreach ($responseBody['errors'] as $field => $messages) {
                        if (! is_array($messages)) {
                            continue;
                        }

                        foreach ($messages as $message) {
                            $this->addError((string) $field, (string) $message);
                        }
                    }
                }

                $this->briefResult = [];
                $this->success = false;
                $this->isReviewInProgress = false;
                $this->reviewStartedAt = null;
            }
        } catch (QueryException $e) {
            $this->briefResult = [];
            $this->success = false;
            $this->isReviewInProgress = false;
            $this->reviewStartedAt = null;

            $errorCode = (string) ($e->getCode() ?? '');
            $sqlState = (string) ($e->errorInfo[0] ?? '');
            $driverCode = (string) ($e->errorInfo[1] ?? '');
            $isMissingSchema = in_array($sqlState, ['42S02', '42S22'], true)
                || in_array($driverCode, ['1054', '1146'], true);

            $this->error = $isMissingSchema
                ? 'System update required. Please run database migrations, then retry.'
                : 'Database error occurred. Please try again later.';

            \Log::error('Project intake submit database exception', [
                'message' => $e->getMessage(),
                'code' => $errorCode,
                'sql_state' => $sqlState,
                'driver_code' => $driverCode,
            ]);
        } catch (\Throwable $e) {
            $this->briefResult = [];
            $this->success = false;
            $this->isReviewInProgress = false;
            $this->reviewStartedAt = null;
            $this->error = 'Connection error. Please try again later.';

            \Log::error('Project intake submit exception', [
                'message' => $e->getMessage(),
                'class' => get_class($e),
            ]);
        }
    }

    public function resetForm()
    {
        $this->reset([
            'business_name',
            'client_email',
            'website_url',
            'industry',
            'target_audience',
            'current_challenges',
            'main_business_goals',
            'primary_conversion_goals',
            'brand_positioning',
            'preferred_aesthetic',
            'must_have_elements',
            'things_to_avoid',
            'brand_guidelines_assets',
            'competitor_references',
            'selected_plan',
            'unified_plan_acknowledged',
            'currentStep',
        ]);
        $this->error = '';
        $this->briefResult = [];
        $this->isReviewInProgress = false;
        $this->reviewStartedAt = null;
    }

    public function newSubmission()
    {
        $this->success = false;
        $this->resetForm();
    }

    public function nextStep(): void
    {
        if ($this->currentStep === 1) {
            $this->validateOnly('business_name');
            $this->validateOnly('client_email');
            $this->validateOnly('selected_plan');
            $this->validateOnly('unified_plan_acknowledged');
        }

        if ($this->currentStep === 3) {
            $this->validateOnly('main_business_goals');
            $this->validateOnly('primary_conversion_goals');
            $this->validateOnly('brand_positioning');
        }

        $this->currentStep = min(5, $this->currentStep + 1);
    }

    public function previousStep(): void
    {
        $this->currentStep = max(1, $this->currentStep - 1);
    }

    public function getProgressPercentProperty(): int
    {
        return (int) round(($this->currentStep / 5) * 100);
    }

    private function buildGoalsSummary(): string
    {
        $segments = [
            'Main business goals: ' . trim($this->main_business_goals),
            'Primary conversion goals: ' . trim($this->primary_conversion_goals),
            'Brand positioning: ' . trim($this->brand_positioning),
        ];

        if (trim($this->current_challenges) !== '') {
            $segments[] = 'Current challenges: ' . trim($this->current_challenges);
        }

        return implode(' ', $segments);
    }

    private function buildTranscriptNotes(): string
    {
        $segments = [
            'Industry / niche: ' . ($this->industry !== '' ? trim($this->industry) : 'Not provided'),
            'Target audience: ' . ($this->target_audience !== '' ? trim($this->target_audience) : 'Not provided'),
            'Preferred aesthetic: ' . ($this->preferred_aesthetic !== '' ? trim($this->preferred_aesthetic) : 'Not provided'),
            'Must-have elements: ' . ($this->must_have_elements !== '' ? trim($this->must_have_elements) : 'Not provided'),
            'Things to avoid: ' . ($this->things_to_avoid !== '' ? trim($this->things_to_avoid) : 'Not provided'),
            'Brand guidelines/assets: ' . ($this->brand_guidelines_assets !== '' ? trim($this->brand_guidelines_assets) : 'Not provided'),
            'Competitor references: ' . ($this->competitor_references !== '' ? trim($this->competitor_references) : 'Not provided'),
            'Selected onboarding plan: ' . trim($this->selected_plan),
            'Unified plan acknowledgment: ' . ($this->unified_plan_acknowledged ? 'Accepted' : 'Not accepted'),
        ];

        return implode("\n", $segments);
    }

    private function extractBriefResult(mixed $responseBody): array
    {
        if (! is_array($responseBody)) {
            return [];
        }

        if (isset($responseBody['existing_website_audit']) && is_string($responseBody['existing_website_audit'])) {
            return $responseBody;
        }

        if (isset($responseBody['body']) && is_array($responseBody['body'])) {
            return $this->extractBriefResult($responseBody['body']);
        }

        if (isset($responseBody['data']) && is_array($responseBody['data'])) {
            return $this->extractBriefResult($responseBody['data']);
        }

        return $responseBody;
    }

    public function getReviewScoresProperty(): array
    {
        $auditText = trim((string) ($this->briefResult['existing_website_audit'] ?? ''));

        if ($auditText === '') {
            return [];
        }

        $categories = [
            'content_clarity' => [
                'label' => 'Content Clarity',
                'base' => 52,
                'positive' => ['clear', 'concise', 'strong messaging', 'value proposition', 'readable', 'well-structured'],
                'negative' => ['unclear', 'confusing', 'vague', 'wordy', 'inconsistent messaging', 'weak copy', 'generic messaging'],
            ],
            'ux_conversion' => [
                'label' => 'UX & Conversion',
                'base' => 48,
                'positive' => ['clear call to action', 'cta', 'conversion', 'easy navigation', 'user-friendly', 'high intent'],
                'negative' => ['poor navigation', 'friction', 'confusing flow', 'missing cta', 'drop-off', 'high bounce', 'low conversion'],
            ],
            'technical_seo' => [
                'label' => 'Technical & SEO',
                'base' => 44,
                'positive' => ['seo', 'fast', 'performance', 'mobile-friendly', 'structured data', 'core web vitals'],
                'negative' => ['slow', 'broken', 'seo issues', 'not optimized', 'technical debt', 'poor performance', 'mobile issues'],
            ],
            'trust_brand' => [
                'label' => 'Trust & Brand',
                'base' => 50,
                'positive' => ['credible', 'trust', 'testimonials', 'professional', 'consistent branding', 'authority'],
                'negative' => ['outdated', 'inconsistent brand', 'low trust', 'generic', 'weak social proof', 'dated design'],
            ],
        ];

        $scores = [];
        $normalizedAuditText = strtolower($auditText);

        foreach ($categories as $key => $category) {
            $score = $category['base'];
            $positiveMatches = $this->countKeywordMatches($normalizedAuditText, $category['positive']);
            $negativeMatches = $this->countKeywordMatches($normalizedAuditText, $category['negative']);
            $criticalSignalCount = $this->countKeywordMatches($normalizedAuditText, [
                'critical',
                'urgent',
                'major issue',
                'severe',
                'significant',
                'high risk',
            ]);

            // Conservative grading: heavier penalties than rewards to keep scores critical.
            $score += $positiveMatches * 2;
            $score -= $negativeMatches * 8;
            $score -= $criticalSignalCount * 5;
            $scores[$key] = [
                'label' => $category['label'],
                'score' => max(18, min(92, $score)),
            ];
        }

        $averageCategoryScore = array_sum(array_column($scores, 'score')) / count($scores);
        $negativeSignalsOverall = $this->countKeywordMatches($normalizedAuditText, [
            'issue',
            'problem',
            'weak',
            'missing',
            'slow',
            'outdated',
            'confusing',
            'not optimized',
            'poor',
            'inconsistent',
        ]);
        $overallScore = (int) round(max(15, min(90, $averageCategoryScore - ($negativeSignalsOverall * 1.5) - 6)));

        return [
            'overall' => $overallScore,
            'categories' => $scores,
        ];
    }

    private function countKeywordMatches(string $text, array $keywords): int
    {
        $count = 0;

        foreach ($keywords as $keyword) {
            if ($keyword !== '' && str_contains($text, strtolower($keyword))) {
                $count++;
            }
        }

        return $count;
    }

    private function normalizeWebsiteUrl(string $websiteUrl): string
    {
        $normalized = trim($websiteUrl);

        if ($normalized === '') {
            return '';
        }

        if (! preg_match('/^https?:\/\//i', $normalized)) {
            $normalized = 'https://' . $normalized;
        }

        return $normalized;
    }

    public function render()
    {
        return view('livewire.project-intake-form');
    }
}
