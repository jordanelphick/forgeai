@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Website Generation Metrics</h1>
                    <p class="text-zinc-400 mt-2">Reliability, throughput, and verification performance for generated websites.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('admin.website-generation-metrics.index') }}" class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4 flex flex-wrap items-end gap-3">
                <div>
                    <label for="window" class="block text-xs text-zinc-400 mb-1">Time Window</label>
                    <select id="window" name="window" class="rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100">
                        <option value="7d" @selected($dashboard['window']['key'] === '7d')>Last 7 days</option>
                        <option value="30d" @selected($dashboard['window']['key'] === '30d')>Last 30 days</option>
                    </select>
                </div>
                <button type="submit" class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-2 rounded-xl">
                    Apply
                </button>
                <p class="text-xs text-zinc-500">{{ $dashboard['window']['label'] }} · {{ $dashboard['window']['start']->format('Y-m-d') }} to {{ $dashboard['window']['end']->format('Y-m-d') }}</p>
            </form>

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Total Runs</p>
                    <p class="text-2xl font-semibold text-zinc-100 mt-2">{{ $dashboard['kpis']['total_runs'] }}</p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Proposal Ready</p>
                    <p class="text-2xl font-semibold text-emerald-300 mt-2">{{ $dashboard['kpis']['proposal_ready_runs'] }}</p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Failed Runs</p>
                    <p class="text-2xl font-semibold text-red-300 mt-2">{{ $dashboard['kpis']['failed_runs'] }}</p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Failure Rate</p>
                    <p class="text-2xl font-semibold text-zinc-100 mt-2">{{ number_format((float) $dashboard['kpis']['failure_rate'], 2) }}%</p>
                </article>
                <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5">
                    <p class="text-xs uppercase tracking-wide text-zinc-500">Avg Duration</p>
                    <p class="text-2xl font-semibold text-zinc-100 mt-2">{{ $dashboard['kpis']['average_duration_seconds'] }}s</p>
                </article>
            </div>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-emerald-300">Guardrail Utilization</h2>
                <div class="grid gap-3 md:grid-cols-3 text-sm">
                    <div class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Concurrent Runs</p>
                        <p class="mt-2 text-xl font-semibold text-zinc-100">{{ $guardrailCapacity['running_count'] ?? 0 }} / {{ $guardrailCapacity['max_concurrent_runs'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Daily Runs</p>
                        <p class="mt-2 text-xl font-semibold text-zinc-100">{{ $guardrailCapacity['daily_run_count'] ?? 0 }} / {{ $guardrailCapacity['daily_run_budget'] ?? 0 }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Dispatch Availability</p>
                        <p class="mt-2 text-xl font-semibold {{ ($guardrailCapacity['allowed'] ?? false) ? 'text-emerald-300' : 'text-red-300' }}">
                            {{ ($guardrailCapacity['allowed'] ?? false) ? 'AVAILABLE' : 'BLOCKED' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-cyan-300">Recent Runs</h2>
                <div class="space-y-2">
                    @forelse ($dashboard['recent_runs'] as $run)
                        <div class="rounded-xl border border-zinc-800 bg-zinc-950 px-3 py-2 text-xs text-zinc-300 flex flex-wrap items-center justify-between gap-2">
                            <span>{{ $run['run_id'] }}</span>
                            <span>Submission: {{ $run['submission_id'] }}</span>
                            <span>v{{ $run['version'] }}</span>
                            <span class="font-semibold">{{ strtoupper($run['status']) }}</span>
                        </div>
                    @empty
                        <p class="text-sm text-zinc-500">No website generation runs found in this window.</p>
                    @endforelse
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-purple-300">Metric Definitions</h2>
                <div class="space-y-2 text-sm text-zinc-300">
                    @foreach ($dashboard['metric_definitions'] as $label => $definition)
                        <p><span class="text-zinc-100 font-semibold">{{ $label }}:</span> {{ $definition }}</p>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
@endsection
