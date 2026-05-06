@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Brief Crawl Queue & History</h1>
                    <p class="text-zinc-400 mt-2">Track queued, active, and completed website crawl jobs.</p>
                </div>
                <p class="text-xs text-zinc-500">Showing latest {{ $totalJobs }} jobs</p>
            </div>

            @if (session('status'))
                <div class="rounded-2xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300">
                    {{ session('status') }}
                </div>
            @endif

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-white">Queued / In Progress</h2>

                @if ($activeJobs->isEmpty())
                    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 text-zinc-300">
                        No queued or active crawl jobs right now.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($activeJobs as $job)
                            <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                                <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-white">{{ $job['business_name'] }}</h3>
                                        <p class="text-xs text-zinc-400">Job ID: {{ $job['job_id'] }}</p>
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold bg-cyan-500/20 text-cyan-300 border border-cyan-500/30">
                                        {{ strtoupper($job['status']) }}
                                    </span>
                                </div>
                                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4 text-sm">
                                    <p class="text-zinc-300"><span class="text-zinc-500">Submission:</span> {{ $job['submission_id'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Client:</span> {{ $job['client_email'] }}</p>
                                    <p class="text-zinc-300 break-all"><span class="text-zinc-500">Target URL:</span> {{ $job['target_url'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Progress:</span> {{ $job['progress_percent'] }}%</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">ETA:</span> {{ is_numeric($job['eta_seconds_remaining']) ? $job['eta_seconds_remaining'].'s' : 'N/A' }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Confidence:</span> {{ strtoupper((string) ($job['eta_confidence'] ?? 'low')) }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Found Pages:</span> {{ $job['pages_found_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Crawled Pages:</span> {{ $job['pages_crawled_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Blocked:</span> {{ $job['blocked_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Cooldown Until:</span> {{ $job['cooldown_until'] ? $job['cooldown_until']->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : 'N/A' }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Elapsed:</span> {{ $job['elapsed_label'] }}</p>
                                </div>
                                <form method="POST" action="{{ route('admin.brief-jobs.recrawl', ['jobId' => $job['job_id']]) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-xs font-semibold px-3 py-2"
                                    >
                                        Force Recrawl
                                    </button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="space-y-3">
                <h2 class="text-lg font-semibold text-white">Completed / Terminal</h2>

                @if ($completedJobs->isEmpty())
                    <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 text-zinc-300">
                        No completed crawl jobs yet.
                    </div>
                @else
                    <div class="space-y-3">
                        @foreach ($completedJobs as $job)
                            <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                                <div class="flex flex-col gap-2 md:flex-row md:items-start md:justify-between">
                                    <div>
                                        <h3 class="text-base font-semibold text-white">{{ $job['business_name'] }}</h3>
                                        <p class="text-xs text-zinc-400">Job ID: {{ $job['job_id'] }}</p>
                                    </div>
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $job['status'] === 'failed' ? 'bg-red-500/20 text-red-300 border-red-500/30' : 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30' }} border">
                                        {{ strtoupper($job['status']) }}
                                    </span>
                                </div>
                                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4 text-sm">
                                    <p class="text-zinc-300"><span class="text-zinc-500">Submission:</span> {{ $job['submission_id'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Client:</span> {{ $job['client_email'] }}</p>
                                    <p class="text-zinc-300 break-all"><span class="text-zinc-500">Target URL:</span> {{ $job['target_url'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Status Detail:</span> {{ $job['status_detail'] ?: 'N/A' }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Started:</span> {{ $job['started_at'] ? $job['started_at']->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : 'N/A' }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Finished:</span> {{ $job['finished_at'] ? $job['finished_at']->timezone(config('app.timezone'))->format('Y-m-d H:i:s') : 'N/A' }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Elapsed:</span> {{ $job['elapsed_label'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Found Pages:</span> {{ $job['pages_found_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Crawled Pages:</span> {{ $job['pages_crawled_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Blocked:</span> {{ $job['blocked_count'] }}</p>
                                    <p class="text-zinc-300"><span class="text-zinc-500">Retried:</span> {{ $job['retried_count'] }}</p>
                                </div>
                                @if ($job['last_error'])
                                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-3 text-xs text-amber-300">
                                        {{ $job['last_error'] }}
                                    </div>
                                @endif
                                <form method="POST" action="{{ route('admin.brief-jobs.recrawl', ['jobId' => $job['job_id']]) }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="inline-flex items-center rounded-xl bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-xs font-semibold px-3 py-2"
                                    >
                                        Force Recrawl
                                    </button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    @if ($activeJobs->isNotEmpty())
        <script>
            setTimeout(() => {
                window.location.reload();
            }, 5000);
        </script>
    @endif
@endsection
