<nav class="bg-zinc-900 border border-zinc-800 rounded-2xl p-4">
    <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
        <div>
            <p class="text-xs uppercase tracking-wide text-zinc-500">Admin Navigation</p>
            <p class="text-sm text-zinc-300">Quick access across admin pages and tools.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a
                href="{{ route('admin.submissions.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.submissions.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Submissions
            </a>
            <a
                href="{{ route('admin.clients.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.clients.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Clients
            </a>
            <a
                href="{{ route('admin.brief-jobs.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.brief-jobs.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Brief Jobs
            </a>
            <a
                href="{{ route('admin.launch-metrics.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.launch-metrics.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Launch Metrics
            </a>
            <a
                href="{{ route('admin.website-generation-metrics.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('admin.website-generation-metrics.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Website Metrics
            </a>
            <a
                href="{{ route('tools.index') }}"
                class="inline-flex items-center rounded-xl px-3 py-2 text-sm font-semibold {{ request()->routeIs('tools.*') ? 'bg-cyan-400 text-black' : 'bg-zinc-800 hover:bg-zinc-700 text-zinc-100' }}"
            >
                Tools
            </a>
        </div>
    </div>
</nav>
