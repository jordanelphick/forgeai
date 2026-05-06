<?php

namespace App\Http\Controllers;

use App\Models\BillingCustomer;
use App\Models\ClientWorkflowItem;
use App\Models\AdminAuditLog;
use App\Models\BriefSubmission;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminClientDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $searchTerm = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', 'all'));
        $typeFilter = trim((string) $request->query('type', 'all'));
        $perPage = 50;
        $currentPage = max(1, (int) $request->query('page', 1));

        $latestSubmissionsByEmail = BriefSubmission::query()
            ->latest()
            ->get()
            ->filter(fn (BriefSubmission $submission): bool => trim((string) $submission->client_email) !== '')
            ->unique(fn (BriefSubmission $submission): string => mb_strtolower((string) $submission->client_email))
            ->keyBy(fn (BriefSubmission $submission): string => mb_strtolower((string) $submission->client_email));

        $managedClients = BillingCustomer::query()
            ->with(['subscriptions', 'invoices', 'workflowItems'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(function (BillingCustomer $customer) use ($latestSubmissionsByEmail): array {
                $emailKey = mb_strtolower((string) $customer->email);
                $submission = $latestSubmissionsByEmail->get($emailKey);
                $latestSubscription = $customer->subscriptions->sortByDesc('updated_at')->first();
                $latestInvoice = $customer->invoices->sortByDesc('updated_at')->first();

                $derivedMonth = $this->deriveServiceMonth($customer, $latestSubscription);
                $workflowItems = $this->ensureWorkflowBaseline($customer, $derivedMonth);
                $workflowItems = $this->autoFlagOverdueWorkflowItems($customer, $workflowItems);
                $workflowProgression = $this->buildWorkflowProgressionState($workflowItems, $customer->current_stage_month ?: $derivedMonth);

                return [
                    'type' => 'managed',
                    'billing_customer_id' => $customer->id,
                    'email' => $customer->email,
                    'name' => $customer->name ?: ($submission?->business_name ?: 'Unknown client'),
                    'business_name' => $submission?->business_name ?: 'Not captured',
                    'website_url' => $submission?->website_url ?: 'Not provided',
                    'industry' => $submission?->industry ?: 'Not provided',
                    'account_status' => $customer->account_status ?: 'active',
                    'service_stage_label' => $customer->service_stage_label ?: $this->deriveStageLabel($derivedMonth),
                    'current_stage_month' => $customer->current_stage_month ?: $derivedMonth,
                    'stripe_customer_id' => $customer->stripe_customer_id,
                    'subscription_status' => (string) ($latestSubscription?->status ?? 'unknown'),
                    'subscription_price_id' => (string) ($latestSubscription?->stripe_price_id ?? 'Not linked'),
                    'last_invoice_status' => (string) ($latestInvoice?->status ?? 'none'),
                    'last_invoice_amount_paid' => $latestInvoice?->amount_paid,
                    'last_invoice_reconciliation_status' => (string) ($latestInvoice?->reconciliation_status ?? 'open'),
                    'account_notes' => $customer->account_notes ?: '',
                    'payment_override_enabled' => (bool) $customer->payment_override_enabled,
                    'payment_override_reason' => $customer->payment_override_reason ?: '',
                    'payment_override_status' => (string) ($customer->payment_override_status ?: 'not_requested'),
                    'payment_override_requested_by_user_id' => $customer->payment_override_requested_by_user_id,
                    'payment_override_requested_at' => $customer->payment_override_requested_at,
                    'payment_override_approved_by_user_id' => $customer->payment_override_approved_by_user_id,
                    'payment_override_approved_at' => $customer->payment_override_approved_at,
                    'dunning_status' => (string) ($customer->dunning_status ?: 'clear'),
                    'dunning_attempt_count' => (int) ($customer->dunning_attempt_count ?? 0),
                    'grace_period_ends_at' => $customer->grace_period_ends_at,
                    'reconciliation_notes' => $customer->reconciliation_notes ?: '',
                    'joined_at' => $customer->created_at,
                    'last_activity_at' => $latestInvoice?->updated_at ?? $customer->updated_at,
                    'latest_submission_id' => $submission?->submission_id,
                    'workflow_items' => $workflowItems,
                    'workflow_progression' => $workflowProgression,
                ];
            });

        $managedEmailKeys = $managedClients
            ->map(fn (array $client): string => mb_strtolower((string) $client['email']))
            ->flip();

        $historicalProspects = $latestSubmissionsByEmail
            ->filter(fn (BriefSubmission $submission, string $emailKey): bool => ! $managedEmailKeys->has($emailKey))
            ->map(function (BriefSubmission $submission): array {
                $intakePayload = is_array($submission->intake_payload) ? $submission->intake_payload : [];

                return [
                    'type' => 'historical',
                    'billing_customer_id' => null,
                    'email' => (string) $submission->client_email,
                    'name' => $submission->business_name ?: 'Historical lead',
                    'business_name' => $submission->business_name ?: 'Not captured',
                    'website_url' => $submission->website_url ?: 'Not provided',
                    'industry' => $submission->industry ?: 'Not provided',
                    'account_status' => 'historical',
                    'service_stage_label' => 'Not enrolled',
                    'current_stage_month' => null,
                    'stripe_customer_id' => 'Not linked',
                    'subscription_status' => 'not_linked',
                    'subscription_price_id' => (string) ($intakePayload['selected_plan'] ?? 'Not linked'),
                    'last_invoice_status' => 'none',
                    'last_invoice_amount_paid' => null,
                    'last_invoice_reconciliation_status' => 'open',
                    'account_notes' => 'Historical submission only. Link billing customer to manage lifecycle.',
                    'payment_override_enabled' => false,
                    'payment_override_reason' => '',
                    'payment_override_status' => 'not_requested',
                    'payment_override_requested_by_user_id' => null,
                    'payment_override_requested_at' => null,
                    'payment_override_approved_by_user_id' => null,
                    'payment_override_approved_at' => null,
                    'dunning_status' => 'clear',
                    'dunning_attempt_count' => 0,
                    'grace_period_ends_at' => null,
                    'reconciliation_notes' => '',
                    'joined_at' => $submission->created_at,
                    'last_activity_at' => $submission->updated_at,
                    'latest_submission_id' => $submission->submission_id,
                    'workflow_items' => collect(),
                    'workflow_progression' => [
                        'eligible' => false,
                        'blocked_reasons' => ['No managed workflow available.'],
                        'overdue_count' => 0,
                        'milestones_total' => 0,
                        'milestones_completed' => 0,
                        'current_month' => null,
                    ],
                ];
            })
            ->values();

        $clients = $this->sortClientsByActivity($managedClients->concat($historicalProspects)->values());
        $clients = $this->applyClientFilters($clients, $searchTerm, $statusFilter, $typeFilter);
        $clientsPaginator = $this->paginateClientCollection($clients, $currentPage, $perPage, $request);

        return view('admin.clients', [
            'clients' => $clientsPaginator,
            'workflowSlaSummary' => $this->buildWorkflowSlaSummary($clients),
            'recentAuditLogs' => AdminAuditLog::query()->latest()->limit(20)->get(),
            'activeFilters' => [
                'q' => $searchTerm,
                'status' => $statusFilter,
                'type' => $typeFilter,
            ],
        ]);
    }

    private function deriveServiceMonth(BillingCustomer $customer, mixed $latestSubscription): int
    {
        if (! $customer->created_at) {
            return 1;
        }

        if ($latestSubscription && $latestSubscription->created_at) {
            $months = $latestSubscription->created_at->diffInMonths(now()) + 1;
            return max(1, $months);
        }

        return max(1, $customer->created_at->diffInMonths(now()) + 1);
    }

    private function deriveStageLabel(int $month): string
    {
        return match (true) {
            $month <= 1 => 'Launch',
            $month <= 4 => 'Growth',
            $month <= 8 => 'Scale',
            default => 'Legacy',
        };
    }

    private function sortClientsByActivity(Collection $clients): Collection
    {
        return $clients->sortByDesc(function (array $client): int {
            $value = $client['last_activity_at'] ?? null;
            return $value ? $value->getTimestamp() : 0;
        })->values();
    }

    private function ensureWorkflowBaseline(BillingCustomer $customer, int $stageMonth): Collection
    {
        $existingForMonth = $customer->workflowItems
            ->where('stage_month', $stageMonth)
            ->count();

        if ($existingForMonth === 0) {
            $baseline = [
                ['title' => 'Client kickoff and priority alignment', 'is_milestone' => true],
                ['title' => 'Primary delivery task in execution', 'is_milestone' => false],
                ['title' => 'QA and client review checkpoint', 'is_milestone' => false],
                ['title' => 'Month completion and next-stage planning', 'is_milestone' => true],
            ];

            foreach ($baseline as $index => $template) {
                $customer->workflowItems()->create([
                    'title' => $template['title'],
                    'owner_name' => null,
                    'stage_month' => $stageMonth,
                    'status' => 'pending',
                    'sla_status' => 'on_track',
                    'due_date' => now()->addDays(($index + 1) * 7)->toDateString(),
                    'is_milestone' => $template['is_milestone'],
                    'notes' => null,
                ]);
            }

            $customer->load('workflowItems');
        }

        return $customer->workflowItems
            ->sortBy([
                ['is_milestone', 'desc'],
                ['due_date', 'asc'],
            ])
            ->values()
            ->map(function (ClientWorkflowItem $item): array {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'owner_name' => $item->owner_name,
                    'stage_month' => $item->stage_month,
                    'status' => $item->status,
                    'sla_status' => $item->sla_status,
                    'due_date' => $item->due_date,
                    'is_milestone' => (bool) $item->is_milestone,
                    'completed_at' => $item->completed_at,
                    'notes' => $item->notes,
                ];
            });
    }

    private function buildWorkflowProgressionState(Collection $workflowItems, int $currentMonth): array
    {
        $currentMonthItems = $workflowItems->where('stage_month', $currentMonth);
        $currentMilestones = $currentMonthItems->where('is_milestone', true);
        $completedMilestones = $currentMilestones->where('status', 'completed');

        $overdueItems = $currentMonthItems->filter(function (array $item): bool {
            if ($item['status'] === 'completed') {
                return false;
            }

            $dueDate = $item['due_date'];
            $isPastDue = $dueDate && $dueDate->isBefore(now()->startOfDay());
            return $item['sla_status'] === 'overdue' || $isPastDue;
        });

        $blockedReasons = [];
        if ($currentMilestones->count() > 0 && $completedMilestones->count() < $currentMilestones->count()) {
            $blockedReasons[] = 'Complete all current-month milestones before advancing.';
        }
        if ($overdueItems->count() > 0) {
            $blockedReasons[] = 'Resolve overdue workflow items before advancing.';
        }

        return [
            'eligible' => count($blockedReasons) === 0,
            'blocked_reasons' => $blockedReasons,
            'overdue_count' => $overdueItems->count(),
            'milestones_total' => $currentMilestones->count(),
            'milestones_completed' => $completedMilestones->count(),
            'current_month' => $currentMonth,
        ];
    }

    private function autoFlagOverdueWorkflowItems(BillingCustomer $customer, Collection $workflowItems): Collection
    {
        $overdueIds = $workflowItems
            ->filter(function (array $item): bool {
                if ($item['status'] === 'completed' || ! $item['due_date']) {
                    return false;
                }

                return $item['due_date']->isBefore(now()->startOfDay()) && $item['sla_status'] !== 'overdue';
            })
            ->pluck('id')
            ->values();

        if ($overdueIds->isNotEmpty()) {
            $customer->workflowItems()
                ->whereIn('id', $overdueIds->all())
                ->update(['sla_status' => 'overdue']);

            $customer->load('workflowItems');
            return $this->ensureWorkflowBaseline($customer, max(1, (int) ($customer->current_stage_month ?? 1)));
        }

        return $workflowItems;
    }

    private function buildWorkflowSlaSummary(Collection $clients): array
    {
        $items = $clients
            ->pluck('workflow_items')
            ->flatten(1)
            ->filter(fn ($item) => is_array($item));

        return [
            'on_track' => $items->where('sla_status', 'on_track')->count(),
            'at_risk' => $items->where('sla_status', 'at_risk')->count(),
            'overdue' => $items->where('sla_status', 'overdue')->count(),
        ];
    }

    private function applyClientFilters(Collection $clients, string $searchTerm, string $statusFilter, string $typeFilter): Collection
    {
        $filtered = $clients;

        if ($searchTerm !== '') {
            $needle = mb_strtolower($searchTerm);
            $filtered = $filtered->filter(function (array $client) use ($needle): bool {
                $haystack = mb_strtolower(implode(' ', [
                    (string) ($client['name'] ?? ''),
                    (string) ($client['email'] ?? ''),
                    (string) ($client['business_name'] ?? ''),
                    (string) ($client['service_stage_label'] ?? ''),
                    (string) ($client['account_status'] ?? ''),
                ]));

                return str_contains($haystack, $needle);
            })->values();
        }

        if ($statusFilter !== '' && $statusFilter !== 'all') {
            $filtered = $filtered
                ->filter(fn (array $client): bool => (string) ($client['account_status'] ?? '') === $statusFilter)
                ->values();
        }

        if ($typeFilter !== '' && $typeFilter !== 'all') {
            $filtered = $filtered
                ->filter(fn (array $client): bool => (string) ($client['type'] ?? '') === $typeFilter)
                ->values();
        }

        return $filtered;
    }

    private function paginateClientCollection(Collection $clients, int $currentPage, int $perPage, Request $request): LengthAwarePaginator
    {
        $total = $clients->count();
        $items = $clients->forPage($currentPage, $perPage)->values();

        return new LengthAwarePaginator(
            $items,
            $total,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }
}
