@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            <div class="flex flex-col gap-2 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Client Portal</h1>
                    <p class="text-zinc-400 mt-2">Unified monthly plan account status, delivery context, and support history.</p>
                </div>
                <p class="text-xs text-zinc-500">{{ $user->email }}</p>
            </div>

            @if (session('status'))
                <div class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            @if (request()->query('billing_override') === 'active')
                <div class="rounded-2xl border border-amber-400/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-200">
                    Billing override mode is active for this client. Billing portal actions are running in test-safe mode.
                </div>
            @endif

            <div class="grid gap-4 lg:grid-cols-3">
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-2">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Current Stage</p>
                    <p class="text-lg text-zinc-100 font-semibold">{{ $billingCustomer?->service_stage_label ?? 'Not enrolled' }}</p>
                    <p class="text-sm text-zinc-400">
                        {{ $billingCustomer?->current_stage_month ? 'Month '.$billingCustomer->current_stage_month : 'Month not assigned' }}
                    </p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-2">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Account Status</p>
                    <p class="text-lg text-zinc-100 font-semibold">{{ $billingCustomer?->account_status ?? 'pending' }}</p>
                    <p class="text-sm text-zinc-400">Subscription: {{ $latestSubscription?->status ?? 'not linked' }}</p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-2">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Latest Invoice</p>
                    <p class="text-lg text-zinc-100 font-semibold">{{ $latestInvoice?->status ?? 'none' }}</p>
                    <p class="text-sm text-zinc-400">
                        @if(!is_null($latestInvoice?->amount_paid))
                            {{ number_format($latestInvoice->amount_paid / 100, 2) }} {{ $latestInvoice->currency }}
                        @else
                            No payment events yet
                        @endif
                    </p>
                </article>
            </div>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-2">
                <h2 class="text-lg font-semibold text-cyan-300">Workflow Health</h2>
                @php
                    $overdueWorkflowCount = $workflowItems->filter(function ($item) {
                        if ($item->status === 'completed') {
                            return false;
                        }
                        $dueDatePast = $item->due_date && $item->due_date->isBefore(now()->startOfDay());
                        return $item->sla_status === 'overdue' || $dueDatePast;
                    })->count();
                    $milestones = $workflowItems->where('is_milestone', true);
                    $completedMilestones = $milestones->where('status', 'completed');
                @endphp
                <p class="text-sm text-zinc-300">
                    Milestones completed: {{ $completedMilestones->count() }}/{{ $milestones->count() }}
                    · Overdue workflow items: {{ $overdueWorkflowCount }}
                </p>
                <p class="text-sm {{ $overdueWorkflowCount === 0 ? 'text-emerald-300' : 'text-red-300' }}">
                    {{ $overdueWorkflowCount === 0 ? 'Workflow is on track for stage progression.' : 'Workflow is blocked by overdue items. Please coordinate with your delivery lead.' }}
                </p>
                <div class="grid gap-2 md:grid-cols-3 pt-1">
                    <div class="rounded-lg border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-200">On Track: {{ $workflowSlaSummary['on_track'] }}</div>
                    <div class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">At Risk: {{ $workflowSlaSummary['at_risk'] }}</div>
                    <div class="rounded-lg border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-200">Overdue: {{ $workflowSlaSummary['overdue'] }}</div>
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-4">
                <h2 class="text-lg font-semibold text-cyan-300">Profile Controls</h2>
                <form method="POST" action="{{ route('client.portal.profile.update') }}" class="grid gap-3 md:grid-cols-3">
                    @csrf
                    <div class="md:col-span-2">
                        <label for="client_name" class="block text-xs text-zinc-400 mb-1">Display Name</label>
                        <input id="client_name" name="name" type="text" maxlength="120" required value="{{ old('name', $user->name) }}" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full inline-flex items-center justify-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-2 rounded-xl">
                            Save Profile
                        </button>
                    </div>
                </form>

                <div class="pt-2">
                    <button id="open_billing_portal" type="button" class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl">
                        Open Billing Portal
                    </button>
                    <p id="billing_portal_error" class="text-sm text-red-300 mt-2 hidden"></p>
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-4">
                <h2 class="text-lg font-semibold text-blue-300">Notification Preferences</h2>
                <form method="POST" action="{{ route('client.portal.notifications.update') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="preferred_channel" value="email" />
                    <label class="flex items-center gap-2 text-sm text-zinc-200">
                        <input type="checkbox" name="email_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('email_enabled', $notificationPreference?->email_enabled ? '1' : '') ? 'checked' : '' }}>
                        Enable all lifecycle email notifications
                    </label>
                    <div class="grid gap-2 md:grid-cols-2">
                        <label class="flex items-center gap-2 text-xs text-zinc-300">
                            <input type="checkbox" name="onboarding_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('onboarding_enabled', $notificationPreference?->onboarding_enabled ? '1' : '') ? 'checked' : '' }}>
                            Onboarding
                        </label>
                        <label class="flex items-center gap-2 text-xs text-zinc-300">
                            <input type="checkbox" name="monthly_kickoff_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('monthly_kickoff_enabled', $notificationPreference?->monthly_kickoff_enabled ? '1' : '') ? 'checked' : '' }}>
                            Monthly kickoff
                        </label>
                        <label class="flex items-center gap-2 text-xs text-zinc-300">
                            <input type="checkbox" name="milestone_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('milestone_enabled', $notificationPreference?->milestone_enabled ? '1' : '') ? 'checked' : '' }}>
                            Milestone completion
                        </label>
                        <label class="flex items-center gap-2 text-xs text-zinc-300">
                            <input type="checkbox" name="payment_risk_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('payment_risk_enabled', $notificationPreference?->payment_risk_enabled ? '1' : '') ? 'checked' : '' }}>
                            Payment risk alerts
                        </label>
                        <label class="flex items-center gap-2 text-xs text-zinc-300 md:col-span-2">
                            <input type="checkbox" name="closure_enabled" value="1" class="rounded border-zinc-600 bg-zinc-950" {{ old('closure_enabled', $notificationPreference?->closure_enabled ? '1' : '') ? 'checked' : '' }}>
                            Closure confirmation
                        </label>
                    </div>
                    <button type="submit" class="inline-flex items-center justify-center bg-blue-400 hover:bg-blue-300 text-black text-sm font-semibold px-4 py-2 rounded-xl">
                        Save Notification Preferences
                    </button>
                </form>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-cyan-300">Current Workflow Checklist</h2>
                @if ($workflowItems->isEmpty())
                    <p class="text-sm text-zinc-400">No workflow milestones assigned yet.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($workflowItems as $workflowItem)
                            <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3">
                                <div class="flex items-start justify-between gap-2">
                                    <p class="text-sm text-zinc-100 font-medium">{{ $workflowItem->title }}</p>
                                    <p class="text-xs text-zinc-400">{{ $workflowItem->stage_month ? 'Month '.$workflowItem->stage_month : 'Unassigned' }}</p>
                                </div>
                                <p class="text-xs text-zinc-400 mt-1">
                                    Status: {{ $workflowItem->status }} · SLA: {{ $workflowItem->sla_status }}
                                    @if ($workflowItem->due_date)
                                        · Due {{ $workflowItem->due_date->format('Y-m-d') }}
                                    @endif
                                </p>
                                @if ($workflowItem->owner_name)
                                    <p class="text-xs text-zinc-500 mt-1">Owner: {{ $workflowItem->owner_name }}</p>
                                @endif
                                @if ($workflowItem->notes)
                                    <p class="text-sm text-zinc-300 mt-2">{{ $workflowItem->notes }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-amber-300">Billing Timeline</h2>
                @if ($billingTimeline->isEmpty())
                    <p class="text-sm text-zinc-400">No billing events recorded yet.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($billingTimeline as $billingEvent)
                            <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 space-y-1">
                                <p class="text-sm text-zinc-100 font-medium">
                                    Invoice {{ $billingEvent['invoice_id'] }} · {{ $billingEvent['invoice_status'] }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                    Reconciliation: {{ $billingEvent['reconciliation_status'] }} ·
                                    @if(!is_null($billingEvent['amount_due']))
                                        Due {{ number_format($billingEvent['amount_due'] / 100, 2) }} {{ $billingEvent['currency'] }}
                                    @else
                                        Amount not available
                                    @endif
                                    @if(!is_null($billingEvent['amount_paid']))
                                        · Paid {{ number_format($billingEvent['amount_paid'] / 100, 2) }} {{ $billingEvent['currency'] }}
                                    @endif
                                </p>
                                <p class="text-xs text-zinc-500">
                                    {{ optional($billingEvent['recorded_at'])->format('Y-m-d H:i') }}
                                </p>
                                <p class="text-sm text-amber-200">{{ $billingEvent['account_impact'] }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-emerald-300">Recent Deliverables</h2>
                @if ($submissions->isEmpty())
                    <p class="text-sm text-zinc-400">No deliverables linked to this account yet.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($submissions as $submission)
                            <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3">
                                <p class="text-sm text-zinc-100 font-medium">{{ $submission->business_name ?: 'Project Submission' }}</p>
                                <p class="text-xs text-zinc-400">Submission {{ $submission->submission_id }} · {{ optional($submission->created_at)->format('Y-m-d') }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-purple-300">Support History</h2>
                @if ($supportRequests->isEmpty())
                    <p class="text-sm text-zinc-400">No support requests recorded yet.</p>
                @else
                    <div class="space-y-2">
                        @foreach ($supportRequests as $supportRequest)
                            <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3">
                                <p class="text-sm text-zinc-100 font-medium">{{ $supportRequest->subject }}</p>
                                <p class="text-xs text-zinc-400">Status: {{ $supportRequest->status }} · {{ optional($supportRequest->created_at)->format('Y-m-d') }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    <script>
        document.getElementById('open_billing_portal')?.addEventListener('click', async () => {
            const errorNode = document.getElementById('billing_portal_error');
            if (!errorNode) {
                return;
            }

            errorNode.classList.add('hidden');

            const response = await fetch('{{ route('billing.portal-session') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    return_url: '{{ route('client.portal.index') }}',
                }),
            });

            const data = await response.json();
            if (!response.ok || !data.portal_url) {
                errorNode.textContent = data.message ?? 'Unable to open billing portal.';
                errorNode.classList.remove('hidden');
                return;
            }

            window.location.href = data.portal_url;
        });
    </script>
@endsection
