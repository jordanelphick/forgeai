@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Admin Intake Submissions</h1>
                    <p class="text-zinc-400 mt-2">Latest intake submissions with key brief details for review.</p>
                    <p class="mt-2">
                        <a href="{{ route('admin.clients.index') }}" class="text-sm text-cyan-400 hover:text-cyan-300 underline underline-offset-4">
                            Open client accounts dashboard
                        </a>
                    </p>
                </div>
                <p class="text-xs text-zinc-500">Showing latest {{ $submissions->count() }} submissions</p>
            </div>

            @if (session('status'))
                <div class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-emerald-300">Website Generation Metrics (Last 30 days)</h2>
                        <p class="text-xs text-zinc-500">Moved here for direct submission workflow visibility.</p>
                    </div>
                    <a href="{{ route('admin.website-generation-metrics.index') }}" class="text-xs text-cyan-300 hover:text-cyan-200 underline underline-offset-4">
                        Open full metrics page
                    </a>
                </div>
                <div class="grid gap-3 md:grid-cols-5">
                    <article class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Total Runs</p>
                        <p class="text-xl font-semibold text-zinc-100 mt-1">{{ $websiteMetrics['kpis']['total_runs'] ?? 0 }}</p>
                    </article>
                    <article class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Proposal Ready</p>
                        <p class="text-xl font-semibold text-emerald-300 mt-1">{{ $websiteMetrics['kpis']['proposal_ready_runs'] ?? 0 }}</p>
                    </article>
                    <article class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Failed</p>
                        <p class="text-xl font-semibold text-red-300 mt-1">{{ $websiteMetrics['kpis']['failed_runs'] ?? 0 }}</p>
                    </article>
                    <article class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Failure Rate</p>
                        <p class="text-xl font-semibold text-zinc-100 mt-1">{{ number_format((float) ($websiteMetrics['kpis']['failure_rate'] ?? 0), 2) }}%</p>
                    </article>
                    <article class="rounded-xl border border-zinc-800 bg-zinc-950 p-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Avg Duration</p>
                        <p class="text-xl font-semibold text-zinc-100 mt-1">{{ $websiteMetrics['kpis']['average_duration_seconds'] ?? 0 }}s</p>
                    </article>
                </div>
            </section>

            @if ($submissions->isEmpty())
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 text-zinc-300">
                    No submissions have been captured yet.
                </div>
            @else
                <div class="space-y-4">
                    @foreach ($submissions as $submission)
                        <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-4">
                            <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                                <div class="space-y-1">
                                    <h2 class="text-lg font-semibold text-white">{{ $submission['business_name'] }}</h2>
                                    <p class="text-sm text-zinc-400">
                                        Submission ID: <span class="text-zinc-300">{{ $submission['submission_id'] }}</span>
                                    </p>
                                </div>
                                <p class="text-xs text-zinc-500">
                                    {{ optional($submission['created_at'])->timezone(config('app.timezone'))->format('Y-m-d H:i:s') }}
                                </p>
                            </div>

                            <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-zinc-500">Client Email</p>
                                    <p class="text-sm text-zinc-200 break-all">{{ $submission['client_email'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-zinc-500">Industry</p>
                                    <p class="text-sm text-zinc-200">{{ $submission['industry'] ?: 'Not provided' }}</p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-zinc-500">Selected Pricing Model</p>
                                    <p class="text-sm text-zinc-200">{{ $submission['selected_plan'] }}</p>
                                </div>
                                <div>
                                    <p class="text-xs uppercase tracking-wide text-zinc-500">Suggested Pricing Model</p>
                                    <p class="text-sm text-zinc-200">{{ $submission['suggested_package'] }}</p>
                                </div>
                            </div>

                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4 space-y-2">
                                    <p class="text-xs uppercase tracking-wide text-cyan-300">Intake Summary</p>
                                    <p class="text-sm text-zinc-300"><span class="text-zinc-500">Goals:</span> {{ $submission['goals'] }}</p>
                                    <p class="text-sm text-zinc-300"><span class="text-zinc-500">Briefing Notes:</span> {{ $submission['transcript'] }}</p>
                                </div>
                                <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4 space-y-2">
                                    <p class="text-xs uppercase tracking-wide text-emerald-300">Brief Snapshot</p>
                                    <p class="text-sm text-zinc-300"><span class="text-zinc-500">Project Name:</span> {{ $submission['project_name'] }}</p>
                                    <p class="text-sm text-zinc-300"><span class="text-zinc-500">Target Audience:</span> {{ $submission['target_audience'] }}</p>
                                    <p class="text-sm text-zinc-300"><span class="text-zinc-500">Timeline:</span> {{ $submission['timeline_estimate'] }}</p>
                                </div>
                            </div>

                            <div>
                                <p class="text-xs uppercase tracking-wide text-zinc-500">Website</p>
                                <p class="text-sm text-zinc-300 break-all">{{ $submission['website_url'] ?: 'Not provided' }}</p>
                            </div>

                            <div class="pt-1">
                                <a
                                    href="{{ $submission['detail_url'] }}"
                                    class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl"
                                >
                                    Open details
                                </a>
                            </div>

                            <div class="border-t border-zinc-800 pt-4 space-y-2">
                                <p class="text-xs uppercase tracking-wide text-zinc-500">Manual Pipeline Controls</p>
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="rollback_to_submission">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-red-600 hover:bg-red-500 text-white text-xs font-semibold px-3 py-2">Reset to Submission</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="rollback_to_brief">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-red-700 hover:bg-red-600 text-white text-xs font-semibold px-3 py-2">Rollback to Brief</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="rollback_to_preview">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-red-800 hover:bg-red-700 text-white text-xs font-semibold px-3 py-2">Rollback to Preview</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="promote_to_brief">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-cyan-700 hover:bg-cyan-600 text-white text-xs font-semibold px-3 py-2">Promote to Brief</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="promote_to_preview">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-cyan-600 hover:bg-cyan-500 text-black text-xs font-semibold px-3 py-2">Promote to Preview</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="promote_to_iteration">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-700 hover:bg-emerald-600 text-white text-xs font-semibold px-3 py-2">Promote to Iteration</button>
                                    </form>
                                    <form method="POST" action="{{ $submission['progress_action_url'] }}">
                                        @csrf
                                        <input type="hidden" name="action" value="promote_to_launch_ready">
                                        <button type="submit" class="inline-flex items-center rounded-xl bg-emerald-500 hover:bg-emerald-400 text-black text-xs font-semibold px-3 py-2">Promote to Launch Ready</button>
                                    </form>
                                </div>
                                <p class="text-xs text-zinc-500">
                                    Current stage:
                                    @if ($submission['launch_ready'])
                                        <span class="text-emerald-300">Launch Ready</span>
                                    @elseif ($submission['iteration_payload_exists'])
                                        <span class="text-emerald-300">Iteration</span>
                                    @elseif ($submission['preview_payload_exists'])
                                        <span class="text-cyan-300">Preview</span>
                                    @elseif ($submission['brief_payload_exists'])
                                        <span class="text-cyan-300">Brief</span>
                                    @else
                                        <span class="text-zinc-300">Submission</span>
                                    @endif
                                </p>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pt-2">
                <a href="/login" class="text-sm text-cyan-400 hover:text-cyan-300 underline underline-offset-4">
                    Admin login page
                </a>
            </div>
        </div>
    </div>
@endsection
