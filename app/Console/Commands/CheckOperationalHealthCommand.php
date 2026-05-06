<?php

namespace App\Console\Commands;

use App\Models\BillingCustomer;
use App\Models\BillingWebhookEvent;
use App\Models\OperationalAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckOperationalHealthCommand extends Command
{
    protected $signature = 'ops:health-check';

    protected $description = 'Detect queue, webhook, mail, and billing operational risks.';

    public function handle(): int
    {
        $activeFingerprints = [];
        $newAlerts = 0;

        $queueLagAlert = $this->detectQueueLag();
        if ($queueLagAlert !== null) {
            $activeFingerprints[] = $queueLagAlert;
            $newAlerts += 1;
        }

        $webhookFailureAlert = $this->detectWebhookFailures();
        if ($webhookFailureAlert !== null) {
            $activeFingerprints[] = $webhookFailureAlert;
            $newAlerts += 1;
        }

        $mailFailureAlert = $this->detectMailFailures();
        if ($mailFailureAlert !== null) {
            $activeFingerprints[] = $mailFailureAlert;
            $newAlerts += 1;
        }

        $billingRiskAlert = $this->detectBillingAnomalies();
        if ($billingRiskAlert !== null) {
            $activeFingerprints[] = $billingRiskAlert;
            $newAlerts += 1;
        }

        $resolvedCount = $this->resolveRecoveredAlerts($activeFingerprints);

        $this->info("Operational health check complete. New alerts: {$newAlerts}. Resolved: {$resolvedCount}.");

        return self::SUCCESS;
    }

    private function detectQueueLag(): ?string
    {
        $thresholdMinutes = max(1, (int) config('operations.alerts.queue_lag_minutes', 15));
        $oldestAvailableAt = DB::table('jobs')->min('available_at');
        if (! is_numeric($oldestAvailableAt)) {
            return null;
        }

        $lagMinutes = (int) floor((time() - (int) $oldestAvailableAt) / 60);
        if ($lagMinutes < $thresholdMinutes) {
            return null;
        }

        return $this->upsertAlert(
            'queue_lag',
            'critical',
            'Queue lag threshold breached',
            "Oldest queued job has waited {$lagMinutes} minute(s), exceeding threshold of {$thresholdMinutes}.",
            [
                'lag_minutes' => $lagMinutes,
                'threshold_minutes' => $thresholdMinutes,
            ]
        );
    }

    private function detectWebhookFailures(): ?string
    {
        $failedCount = BillingWebhookEvent::query()
            ->whereNotNull('failed_at')
            ->where('failed_at', '>=', now()->subHours(24))
            ->count();

        if ($failedCount === 0) {
            return null;
        }

        return $this->upsertAlert(
            'webhook_failures',
            'critical',
            'Stripe webhook failures detected',
            "{$failedCount} webhook event(s) failed in the last 24 hours.",
            [
                'failed_last_24h' => $failedCount,
            ]
        );
    }

    private function detectMailFailures(): ?string
    {
        $failedMailJobs = DB::table('failed_jobs')
            ->where(function ($query): void {
                $query
                    ->where('queue', 'like', '%mail%')
                    ->orWhere('payload', 'like', '%Illuminate\\\\Mail%')
                    ->orWhere('payload', 'like', '%Mailable%');
            })
            ->where('failed_at', '>=', now()->subHours(24))
            ->count();

        if ($failedMailJobs === 0) {
            return null;
        }

        return $this->upsertAlert(
            'mail_failures',
            'warning',
            'Mail delivery failures detected',
            "{$failedMailJobs} mail-related failed job(s) detected in the last 24 hours.",
            [
                'failed_mail_jobs_last_24h' => $failedMailJobs,
            ]
        );
    }

    private function detectBillingAnomalies(): ?string
    {
        $atRiskCount = BillingCustomer::query()
            ->whereIn('account_status', ['at_risk', 'paused'])
            ->count();

        $expiredGracePeriod = BillingCustomer::query()
            ->whereNotNull('grace_period_ends_at')
            ->where('grace_period_ends_at', '<', now())
            ->whereIn('dunning_status', ['at_risk', 'paused'])
            ->count();

        $threshold = max(1, (int) config('operations.alerts.billing_at_risk_threshold', 3));
        if ($atRiskCount < $threshold && $expiredGracePeriod === 0) {
            return null;
        }

        return $this->upsertAlert(
            'billing_anomaly',
            'warning',
            'Billing risk anomaly detected',
            "At-risk or paused accounts: {$atRiskCount}; expired grace periods: {$expiredGracePeriod}.",
            [
                'at_risk_or_paused_count' => $atRiskCount,
                'expired_grace_period_count' => $expiredGracePeriod,
                'threshold' => $threshold,
            ]
        );
    }

    private function upsertAlert(
        string $alertType,
        string $severity,
        string $title,
        string $message,
        array $context
    ): string {
        $fingerprint = hash('sha256', $alertType.':'.$title);

        $alert = OperationalAlert::query()->firstOrNew(['fingerprint' => $fingerprint]);
        $alert->fill([
            'alert_type' => $alertType,
            'severity' => $severity,
            'title' => $title,
            'message' => $message,
            'context' => $context,
            'triggered_at' => now(),
            'resolved_at' => null,
        ]);
        $alert->save();

        Log::channel('operations_alerts')->warning($title, [
            'message' => $message,
            'fingerprint' => $fingerprint,
            'context' => $context,
        ]);

        return $fingerprint;
    }

    private function resolveRecoveredAlerts(array $activeFingerprints): int
    {
        $query = OperationalAlert::query()->whereNull('resolved_at');
        if ($activeFingerprints !== []) {
            $query->whereNotIn('fingerprint', $activeFingerprints);
        }

        $alerts = $query->get();
        foreach ($alerts as $alert) {
            $alert->update(['resolved_at' => now()]);
            Log::channel('operations_alerts')->info('Operational alert resolved', [
                'fingerprint' => $alert->fingerprint,
                'alert_type' => $alert->alert_type,
            ]);
        }

        return $alerts->count();
    }
}
