<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Models\ClientWorkflowItem;
use App\Services\AdminAuditLogger;
use App\Services\ClientLifecycleNotifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminClientWorkflowItemUpdateController extends Controller
{
    public function __invoke(Request $request, BillingCustomer $billingCustomer, ClientWorkflowItem $workflowItem, AdminAuditLogger $auditLogger, ClientLifecycleNotifier $notifier): RedirectResponse
    {
        if ((int) $workflowItem->billing_customer_id !== (int) $billingCustomer->id) {
            abort(404);
        }

        $payload = $request->validate([
            'owner_name' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(['pending', 'in_progress', 'blocked', 'completed'])],
            'sla_status' => ['required', Rule::in(['on_track', 'at_risk', 'overdue'])],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:4000'],
        ]);

        $wasCompleted = $workflowItem->status === 'completed';
        $isCompleted = $payload['status'] === 'completed';
        $beforeState = [
            'owner_name' => $workflowItem->owner_name,
            'status' => $workflowItem->status,
            'sla_status' => $workflowItem->sla_status,
            'due_date' => $workflowItem->due_date,
            'notes' => $workflowItem->notes,
            'completed_at' => $workflowItem->completed_at,
        ];

        $workflowItem->update([
            'owner_name' => $this->normalizeNullableString($payload['owner_name'] ?? null),
            'status' => $payload['status'],
            'sla_status' => $payload['sla_status'],
            'due_date' => $payload['due_date'] ?? null,
            'notes' => $this->normalizeNullableString($payload['notes'] ?? null),
            'completed_at' => $isCompleted ? now() : null,
        ]);

        if (! $wasCompleted && $isCompleted && (bool) $workflowItem->is_milestone) {
            $notifier->sendMilestoneCompleted($billingCustomer, (string) $workflowItem->title);
        }

        $auditLogger->log(
            'admin.client.workflow_item.updated',
            $workflowItem,
            $beforeState,
            [
                'owner_name' => $workflowItem->owner_name,
                'status' => $workflowItem->status,
                'sla_status' => $workflowItem->sla_status,
                'due_date' => $workflowItem->due_date,
                'notes' => $workflowItem->notes,
                'completed_at' => $workflowItem->completed_at,
            ],
            ['billing_customer_id' => $billingCustomer->id]
        );

        return redirect()
            ->route('admin.clients.index')
            ->with('status', 'Workflow item updated.');
    }

    private function normalizeNullableString(?string $value): ?string
    {
        $normalized = trim((string) $value);
        return $normalized === '' ? null : $normalized;
    }
}
