@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Admin Client Accounts</h1>
                    <p class="text-zinc-400 mt-2">High-density management view for large client portfolios.</p>
                </div>
                <p class="text-xs text-zinc-500">Showing {{ $clients->count() }} of {{ $clients->total() }} clients</p>
            </div>

            <form method="GET" action="{{ route('admin.clients.index') }}" class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4 grid gap-3 md:grid-cols-4">
                <div class="md:col-span-2">
                    <label for="q" class="block text-xs text-zinc-400 mb-1">Search</label>
                    <input id="q" name="q" type="text" value="{{ $activeFilters['q'] }}" placeholder="Name, email, business, stage" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100" />
                </div>
                <div>
                    <label for="status" class="block text-xs text-zinc-400 mb-1">Status</label>
                    <select id="status" name="status" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100">
                        @foreach (['all', 'active', 'paused', 'at_risk', 'cancelled', 'completed', 'historical'] as $statusOption)
                            <option value="{{ $statusOption }}" @selected($activeFilters['status'] === $statusOption)>{{ $statusOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="type" class="block text-xs text-zinc-400 mb-1">Type</label>
                    <select id="type" name="type" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100">
                        @foreach (['all', 'managed', 'historical'] as $typeOption)
                            <option value="{{ $typeOption }}" @selected($activeFilters['type'] === $typeOption)>{{ $typeOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4 flex gap-2">
                    <button type="submit" class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-2 rounded-xl">Apply</button>
                    <a href="{{ route('admin.clients.index') }}" class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl">Reset</a>
                </div>
            </form>

            <div class="grid gap-2 md:grid-cols-3">
                <div class="rounded-lg border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm text-zinc-200">SLA On Track: {{ $workflowSlaSummary['on_track'] }}</div>
                <div class="rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-sm text-amber-200">SLA At Risk: {{ $workflowSlaSummary['at_risk'] }}</div>
                <div class="rounded-lg border border-red-500/40 bg-red-500/10 px-3 py-2 text-sm text-red-200">SLA Overdue: {{ $workflowSlaSummary['overdue'] }}</div>
            </div>

            @if (session('status'))
                <div class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">{{ session('status') }}</div>
            @endif
            @if ($errors->has('stage_advance'))
                <div class="rounded-2xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $errors->first('stage_advance') }}</div>
            @endif
            @if ($errors->has('payment_override'))
                <div class="rounded-2xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">{{ $errors->first('payment_override') }}</div>
            @endif

            @if ($clients->isEmpty())
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-zinc-300">No client records found for these filters.</div>
            @else
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl overflow-hidden">
                    <div class="hidden md:grid grid-cols-12 gap-2 px-4 py-3 border-b border-zinc-800 text-xs uppercase tracking-wide text-zinc-500">
                        <div class="col-span-3">Client</div>
                        <div class="col-span-2">Status</div>
                        <div class="col-span-2">Stage</div>
                        <div class="col-span-2">Workflow</div>
                        <div class="col-span-2">Billing</div>
                        <div class="col-span-1 text-right">More</div>
                    </div>

                    @foreach ($clients as $client)
                        <details class="group border-t border-zinc-800" @if($loop->first) open @endif>
                            <summary class="list-none cursor-pointer px-4 py-3 md:grid md:grid-cols-12 md:gap-2 md:items-center">
                                <div class="md:col-span-3">
                                    <p class="text-sm font-semibold text-zinc-100">{{ $client['name'] }}</p>
                                    <p class="text-xs text-zinc-400">{{ $client['email'] }}</p>
                                    @if ($client['payment_override_enabled'])
                                        <p class="mt-1 inline-flex items-center rounded-md border border-amber-400/40 bg-amber-400/10 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-200">
                                            Override test mode active
                                        </p>
                                    @endif
                                </div>
                                <div class="md:col-span-2 mt-2 md:mt-0">
                                    <p class="text-xs text-zinc-200">{{ $client['account_status'] }}</p>
                                    <p class="text-xs text-zinc-500">{{ ucfirst($client['type']) }}</p>
                                </div>
                                <div class="md:col-span-2 mt-2 md:mt-0">
                                    <p class="text-xs text-zinc-200">{{ $client['service_stage_label'] }}</p>
                                    <p class="text-xs text-zinc-500">{{ $client['current_stage_month'] ? 'Month '.$client['current_stage_month'] : 'Not tracked' }}</p>
                                </div>
                                <div class="md:col-span-2 mt-2 md:mt-0">
                                    <p class="text-xs text-zinc-200">{{ $client['workflow_progression']['milestones_completed'] }}/{{ $client['workflow_progression']['milestones_total'] }} milestones</p>
                                    <p class="text-xs {{ $client['workflow_progression']['overdue_count'] > 0 ? 'text-red-300' : 'text-zinc-500' }}">Overdue {{ $client['workflow_progression']['overdue_count'] }}</p>
                                </div>
                                <div class="md:col-span-2 mt-2 md:mt-0">
                                    <p class="text-xs text-zinc-200">{{ $client['last_invoice_status'] }}</p>
                                    <p class="text-xs text-zinc-500">{{ $client['dunning_status'] }}</p>
                                </div>
                                <div class="md:col-span-1 mt-2 md:mt-0 md:text-right text-cyan-300 text-xs">Open</div>
                            </summary>

                            <div class="px-4 pb-4 space-y-4 bg-zinc-900/60">
                                @if ($client['billing_customer_id'])
                                    @if ($client['payment_override_status'] === 'pending_approval')
                                        <form method="POST" action="{{ route('admin.clients.payment-override.approve', ['billingCustomer' => $client['billing_customer_id']]) }}" class="bg-zinc-950 border border-orange-500/30 rounded-xl p-3 space-y-2">
                                            @csrf
                                            <p class="text-xs uppercase tracking-wide text-orange-300">Pending Payment Override Approval</p>
                                            <p class="text-sm text-zinc-300">{{ $client['payment_override_reason'] ?: 'No reason recorded.' }}</p>
                                            <button type="submit" class="inline-flex items-center bg-orange-400 hover:bg-orange-300 text-black text-xs font-semibold px-3 py-2 rounded-lg">Approve override</button>
                                        </form>
                                    @endif

                                    <div class="grid gap-4 lg:grid-cols-2">
                                        <form method="POST" action="{{ route('admin.clients.update', ['billingCustomer' => $client['billing_customer_id']]) }}" class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 space-y-2">
                                            @csrf
                                            <p class="text-xs uppercase tracking-wide text-cyan-300">Account</p>
                                            <div class="grid gap-2 md:grid-cols-3">
                                                <select name="account_status" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">
                                                    @foreach (['active', 'paused', 'at_risk', 'cancelled', 'completed'] as $statusOption)
                                                        <option value="{{ $statusOption }}" @selected($client['account_status'] === $statusOption)>{{ $statusOption }}</option>
                                                    @endforeach
                                                </select>
                                                <input name="current_stage_month" type="number" min="1" max="120" value="{{ $client['current_stage_month'] }}" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100" />
                                                <input name="service_stage_label" type="text" value="{{ $client['service_stage_label'] }}" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100" />
                                            </div>
                                            <textarea name="account_notes" rows="2" class="w-full rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">{{ $client['account_notes'] }}</textarea>
                                            <button type="submit" class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-xs font-semibold px-3 py-1.5 rounded">Save account</button>
                                        </form>

                                        <form method="POST" action="{{ route('admin.clients.billing-reconciliation.update', ['billingCustomer' => $client['billing_customer_id']]) }}" class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 space-y-2">
                                            @csrf
                                            <p class="text-xs uppercase tracking-wide text-emerald-300">Billing</p>
                                            <div class="grid gap-2 md:grid-cols-2">
                                                <select name="dunning_status" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">
                                                    @foreach (['clear', 'at_risk', 'paused'] as $dunningStatus)
                                                        <option value="{{ $dunningStatus }}" @selected($client['dunning_status'] === $dunningStatus)>{{ $dunningStatus }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="reconciliation_status" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">
                                                    @foreach (['clear', 'investigating', 'needs_action', 'resolved'] as $reconciliationStatus)
                                                        <option value="{{ $reconciliationStatus }}" @selected($client['last_invoice_reconciliation_status'] === $reconciliationStatus)>{{ $reconciliationStatus }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <textarea name="reconciliation_notes" rows="2" class="w-full rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">{{ $client['reconciliation_notes'] }}</textarea>
                                            <button type="submit" class="inline-flex items-center bg-emerald-400 hover:bg-emerald-300 text-black text-xs font-semibold px-3 py-1.5 rounded">Save billing</button>
                                        </form>
                                    </div>

                                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 space-y-2">
                                        <div class="flex items-center justify-between">
                                            <p class="text-xs uppercase tracking-wide text-cyan-300">Stage Gate</p>
                                            <form method="POST" action="{{ route('admin.clients.advance-stage', ['billingCustomer' => $client['billing_customer_id']]) }}">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-xs font-semibold px-3 py-1.5 rounded">Advance month</button>
                                            </form>
                                        </div>
                                        <p class="text-xs text-zinc-400">Eligibility: <span class="{{ $client['workflow_progression']['eligible'] ? 'text-emerald-300' : 'text-red-300' }}">{{ $client['workflow_progression']['eligible'] ? 'Ready' : 'Blocked' }}</span> · Milestones {{ $client['workflow_progression']['milestones_completed'] }}/{{ $client['workflow_progression']['milestones_total'] }} · Overdue {{ $client['workflow_progression']['overdue_count'] }}</p>
                                    </div>

                                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 space-y-2">
                                        <p class="text-xs uppercase tracking-wide text-purple-300">Workflow Items</p>
                                        @foreach ($client['workflow_items'] as $workflowItem)
                                            <form method="POST" action="{{ route('admin.clients.workflow-items.update', ['billingCustomer' => $client['billing_customer_id'], 'workflowItem' => $workflowItem['id']]) }}" class="grid gap-2 md:grid-cols-6 border border-zinc-800 rounded-lg p-2">
                                                @csrf
                                                <div class="md:col-span-2 text-xs text-zinc-100">{{ $workflowItem['title'] }}</div>
                                                <input name="owner_name" type="text" value="{{ $workflowItem['owner_name'] }}" placeholder="Owner" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100" />
                                                <select name="status" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">
                                                    @foreach (['pending', 'in_progress', 'blocked', 'completed'] as $statusOption)
                                                        <option value="{{ $statusOption }}" @selected($workflowItem['status'] === $statusOption)>{{ $statusOption }}</option>
                                                    @endforeach
                                                </select>
                                                <select name="sla_status" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100">
                                                    @foreach (['on_track', 'at_risk', 'overdue'] as $slaStatusOption)
                                                        <option value="{{ $slaStatusOption }}" @selected($workflowItem['sla_status'] === $slaStatusOption)>{{ $slaStatusOption }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="inline-flex items-center justify-center bg-purple-400 hover:bg-purple-300 text-black text-xs font-semibold px-2 py-1 rounded">Save</button>
                                                <input name="due_date" type="date" value="{{ $workflowItem['due_date'] ? $workflowItem['due_date']->format('Y-m-d') : '' }}" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100 md:col-span-2" />
                                                <textarea name="notes" rows="1" class="rounded border border-zinc-700 bg-zinc-900 px-2 py-1 text-xs text-zinc-100 md:col-span-4">{{ $workflowItem['notes'] }}</textarea>
                                            </form>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 text-sm text-zinc-400">Historical record only. Link this email to a billing customer to unlock controls.</div>
                                @endif
                            </div>
                        </details>
                    @endforeach
                </div>

                <div class="pt-2">
                    {{ $clients->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
