@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Launch Command Center</h1>
                    <p class="text-zinc-400 mt-2">Operational KPIs sourced from persisted billing and workflow events.</p>
                </div>
                <a href="{{ route('admin.clients.index') }}" class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl">
                    Back to Clients
                </a>
            </div>

            <form method="GET" action="{{ route('admin.launch-metrics.index') }}" class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4 flex flex-wrap items-end gap-3">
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

            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                @php
                    $cards = [
                        'active_clients' => ['label' => 'Active Clients'],
                        'mrr_proxy_aud' => ['label' => 'MRR Proxy (AUD)'],
                        'at_risk_accounts' => ['label' => 'At-Risk Accounts'],
                        'failed_payment_rate' => ['label' => 'Failed Payment Rate'],
                        'sla_compliance_rate' => ['label' => 'SLA Compliance'],
                        'override_volume' => ['label' => 'Override Volume'],
                    ];
                @endphp

                @foreach ($cards as $metricKey => $card)
                    @php
                        $metric = $dashboard['kpis'][$metricKey];
                        $trendColor = $metric['is_positive'] ? 'text-emerald-300' : 'text-red-300';
                    @endphp
                    <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-2">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">{{ $card['label'] }}</p>
                        <p class="text-2xl font-semibold text-zinc-100">{{ $metric['display'] }}</p>
                        <p class="text-xs {{ $trendColor }}">
                            Trend: {{ $metric['direction'] }} · Delta {{ $metric['delta'] }} vs previous window ({{ $metric['previous'] }})
                        </p>
                    </article>
                @endforeach
            </div>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-cyan-300">Stage Distribution</h2>
                @php
                    $stage = $dashboard['stage_distribution'];
                    $max = max(1, $stage['month_1_2'], $stage['month_3_5'], $stage['month_6_9'], $stage['month_10_plus']);
                    $rows = [
                        'Months 1-2' => $stage['month_1_2'],
                        'Months 3-5' => $stage['month_3_5'],
                        'Months 6-9' => $stage['month_6_9'],
                        'Months 10+' => $stage['month_10_plus'],
                    ];
                @endphp
                @foreach ($rows as $label => $count)
                    @php
                        $width = (int) round(($count / $max) * 100);
                    @endphp
                    <div class="space-y-1">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-zinc-300">{{ $label }}</span>
                            <span class="text-zinc-500">{{ $count }}</span>
                        </div>
                        <div class="h-2 rounded bg-zinc-800 overflow-hidden">
                            <div class="h-2 bg-cyan-400" style="width: {{ $width }}%"></div>
                        </div>
                    </div>
                @endforeach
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
