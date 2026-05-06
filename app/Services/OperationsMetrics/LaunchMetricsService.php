<?php

namespace App\Services\OperationsMetrics;

use App\Models\BillingCustomer;
use App\Models\BillingInvoice;
use App\Models\ClientWorkflowItem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LaunchMetricsService
{
    public function buildDashboardMetrics(string $windowKey): array
    {
        $windowDays = $this->resolveWindowDays($windowKey);
        $window = $this->buildDateWindow($windowDays);
        $previousWindow = $this->buildDateWindow($windowDays, $window['start']->copy()->subDay());

        $customers = BillingCustomer::query()->get();
        $invoices = BillingInvoice::query()->get();
        $workflowItems = ClientWorkflowItem::query()->get();

        $current = $this->buildMetricSet($customers, $invoices, $workflowItems, $window);
        $previous = $this->buildMetricSet($customers, $invoices, $workflowItems, $previousWindow);

        return [
            'window' => [
                'key' => $windowDays === 7 ? '7d' : '30d',
                'label' => $windowDays === 7 ? 'Last 7 days' : 'Last 30 days',
                'start' => $window['start'],
                'end' => $window['end'],
            ],
            'kpis' => [
                'active_clients' => $this->withTrend($current['active_clients'], $previous['active_clients']),
                'mrr_proxy_aud' => $this->withTrend($current['mrr_proxy_aud'], $previous['mrr_proxy_aud']),
                'at_risk_accounts' => $this->withTrend($current['at_risk_accounts'], $previous['at_risk_accounts'], invertDirection: true),
                'failed_payment_rate' => $this->withTrend($current['failed_payment_rate'], $previous['failed_payment_rate'], invertDirection: true, isPercent: true),
                'sla_compliance_rate' => $this->withTrend($current['sla_compliance_rate'], $previous['sla_compliance_rate'], isPercent: true),
                'override_volume' => $this->withTrend($current['override_volume'], $previous['override_volume'], invertDirection: true),
            ],
            'stage_distribution' => $current['stage_distribution'],
            'metric_definitions' => $this->metricDefinitions(),
        ];
    }

    private function buildMetricSet(Collection $customers, Collection $invoices, Collection $workflowItems, array $window): array
    {
        $activeClients = $customers
            ->where('account_status', 'active')
            ->count();

        $stageDistribution = [
            'month_1_2' => 0,
            'month_3_5' => 0,
            'month_6_9' => 0,
            'month_10_plus' => 0,
        ];

        foreach ($customers as $customer) {
            if ($customer->account_status === 'historical') {
                continue;
            }
            $month = max(1, (int) ($customer->current_stage_month ?? 1));
            if ($month <= 2) {
                $stageDistribution['month_1_2'] += 1;
                continue;
            }
            if ($month <= 5) {
                $stageDistribution['month_3_5'] += 1;
                continue;
            }
            if ($month <= 9) {
                $stageDistribution['month_6_9'] += 1;
                continue;
            }
            $stageDistribution['month_10_plus'] += 1;
        }

        $invoicesInWindow = $invoices->filter(fn (BillingInvoice $invoice): bool => $this->withinWindow($invoice->updated_at, $window));
        $paidInvoicesInWindow = $invoicesInWindow->where('status', 'paid');
        $paidRevenueCents = (int) $paidInvoicesInWindow->sum(fn (BillingInvoice $invoice): int => (int) ($invoice->amount_paid ?? 0));
        $mrrProxyAud = round($paidRevenueCents / 100, 2);

        $atRiskAccounts = $customers->whereIn('account_status', ['at_risk', 'paused'])->count();

        $failedPayments = $invoicesInWindow->filter(function (BillingInvoice $invoice): bool {
            return in_array((string) $invoice->status, ['open', 'past_due', 'uncollectible'], true);
        })->count();
        $invoiceCount = max(1, $invoicesInWindow->count());
        $failedPaymentRate = round(($failedPayments / $invoiceCount) * 100, 2);

        $workflowInWindow = $workflowItems->filter(fn (ClientWorkflowItem $item): bool => $this->withinWindow($item->updated_at, $window));
        $completableItems = max(1, $workflowInWindow->count());
        $compliantItems = $workflowInWindow->filter(function (ClientWorkflowItem $item): bool {
            return (string) $item->sla_status !== 'overdue';
        })->count();
        $slaComplianceRate = round(($compliantItems / $completableItems) * 100, 2);

        $overrideVolume = $customers
            ->filter(function (BillingCustomer $customer) use ($window): bool {
                return $customer->payment_override_requested_at !== null
                    && $this->withinWindow($customer->payment_override_requested_at, $window);
            })
            ->count();

        return [
            'active_clients' => $activeClients,
            'stage_distribution' => $stageDistribution,
            'mrr_proxy_aud' => $mrrProxyAud,
            'at_risk_accounts' => $atRiskAccounts,
            'failed_payment_rate' => $failedPaymentRate,
            'sla_compliance_rate' => $slaComplianceRate,
            'override_volume' => $overrideVolume,
        ];
    }

    private function withTrend(float|int $value, float|int $previousValue, bool $invertDirection = false, bool $isPercent = false): array
    {
        $delta = round((float) $value - (float) $previousValue, 2);
        $direction = $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat');

        $isPositive = $invertDirection
            ? ($direction === 'down' || $direction === 'flat')
            : ($direction === 'up' || $direction === 'flat');

        return [
            'value' => $value,
            'previous' => $previousValue,
            'delta' => $delta,
            'direction' => $direction,
            'is_positive' => $isPositive,
            'display' => $isPercent ? number_format((float) $value, 2).'%' : $value,
        ];
    }

    private function resolveWindowDays(string $windowKey): int
    {
        return $windowKey === '7d' ? 7 : 30;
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

    private function metricDefinitions(): array
    {
        return [
            'active_clients' => 'Count of billing customers with account_status = active.',
            'mrr_proxy_aud' => 'Sum of amount_paid (AUD) for paid invoices recorded in the selected window.',
            'at_risk_accounts' => 'Count of billing customers in at_risk or paused status.',
            'failed_payment_rate' => 'Failed invoice count (open/past_due/uncollectible) divided by invoices in window.',
            'sla_compliance_rate' => 'Workflow items not marked overdue divided by workflow items updated in window.',
            'override_volume' => 'Count of payment override requests raised in the selected window.',
        ];
    }
}
