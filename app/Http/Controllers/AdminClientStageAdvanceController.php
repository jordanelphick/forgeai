<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Services\AdminAuditLogger;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;

class AdminClientStageAdvanceController extends Controller
{
    public function __invoke(BillingCustomer $billingCustomer, AdminAuditLogger $auditLogger, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        $currentMonth = max(1, (int) ($billingCustomer->current_stage_month ?? 1));
        $workflowItems = $billingCustomer->workflowItems()->where('stage_month', $currentMonth)->get();

        if ($workflowItems->isEmpty()) {
            return redirect()->route('admin.clients.index')->withErrors([
                'stage_advance' => 'No workflow exists for the current month; cannot advance stage.',
            ]);
        }

        $milestones = $workflowItems->where('is_milestone', true);
        $completedMilestones = $milestones->where('status', 'completed');
        $overdueExists = $workflowItems->contains(function ($item): bool {
            if ($item->status === 'completed') {
                return false;
            }
            $dueDatePast = $item->due_date && $item->due_date->isBefore(now()->startOfDay());
            return $item->sla_status === 'overdue' || $dueDatePast;
        });

        if ($milestones->count() > 0 && $completedMilestones->count() < $milestones->count()) {
            return redirect()->route('admin.clients.index')->withErrors([
                'stage_advance' => 'All current-month milestones must be completed before stage advancement.',
            ]);
        }

        if ($overdueExists) {
            return redirect()->route('admin.clients.index')->withErrors([
                'stage_advance' => 'Overdue workflow items must be resolved before stage advancement.',
            ]);
        }

        $nextMonth = $currentMonth + 1;
        $beforeState = [
            'current_stage_month' => $billingCustomer->current_stage_month,
            'service_stage_label' => $billingCustomer->service_stage_label,
        ];

        $billingCustomer->update([
            'current_stage_month' => $nextMonth,
            'service_stage_label' => $this->deriveStageLabel($nextMonth),
        ]);

        $notifier->sendMonthlyKickoff($billingCustomer, $nextMonth);

        $auditLogger->log(
            'admin.client.stage_advanced',
            $billingCustomer,
            $beforeState,
            [
                'current_stage_month' => $billingCustomer->current_stage_month,
                'service_stage_label' => $billingCustomer->service_stage_label,
            ]
        );

        return redirect()->route('admin.clients.index')->with('status', 'Client advanced to the next stage month.');
    }

    private function deriveStageLabel(int $month): string
    {
        return match (true) {
            $month <= 2 => 'Launch',
            $month <= 5 => 'Growth',
            $month <= 9 => 'Scale',
            default => 'Legacy',
        };
    }
}
