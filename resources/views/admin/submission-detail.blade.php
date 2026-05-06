@extends('layouts.app')

@section('content')
    @php
        $createdAtLabel = $submission->created_at
            ? $submission->created_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s')
            : 'Not available';
        $previewGeneratedAtLabel = $submission->preview_generated_at
            ? $submission->preview_generated_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s')
            : 'Not generated';
        $briefStatus = (string) ($submission->brief_status ?? '');
        $pipelineSteps = [
            [
                'label' => 'Submission Received',
                'description' => 'Intake payload captured and queued.',
                'completed' => $submission->created_at !== null,
            ],
            [
                'label' => 'Crawl and Brief',
                'description' => 'Website intelligence and brief payload generation.',
                'completed' => in_array($briefStatus, ['completed', 'partial'], true),
            ],
            [
                'label' => 'Homepage Preview',
                'description' => 'Preview payload generated for concept review.',
                'completed' => is_array($submission->preview_payload) && $submission->preview_payload !== [],
            ],
            [
                'label' => 'Iteration 1',
                'description' => 'First implementation-ready design iteration.',
                'completed' => is_array($submission->iteration_payload) && $submission->iteration_payload !== [],
            ],
            [
                'label' => 'Launch Ready',
                'description' => 'Pipeline artifact set complete and ready for build/launch execution.',
                'completed' => in_array($briefStatus, ['completed', 'partial'], true)
                    && is_array($submission->preview_payload) && $submission->preview_payload !== []
                    && is_array($submission->iteration_payload) && $submission->iteration_payload !== [],
            ],
        ];
        $completedPipelineSteps = collect($pipelineSteps)->filter(fn (array $step): bool => $step['completed'] === true)->count();
        $totalPipelineSteps = count($pipelineSteps);
        $pipelinePercent = $totalPipelineSteps > 0
            ? (int) floor(($completedPipelineSteps / $totalPipelineSteps) * 100)
            : 0;
        $previewUrl = route('briefs.preview', ['submissionId' => $submission->submission_id]);
        $iterationUrl = route('briefs.iteration-1', [
            'submissionId' => $submission->submission_id,
            't' => $submission->published_token,
        ]);
        $canOpenIteration = trim((string) ($submission->published_token ?? '')) !== '';
        $websiteVersion = max(1, (int) ($submission->website_generation_version ?? 0));
        $websiteStatus = (string) ($submission->website_generation_status ?? 'not_started');
        $canOpenGeneratedWebsite = trim((string) ($submission->website_preview_url ?? '')) !== '';
        $generatedWebsiteClientUrl = route('briefs.generated-website', [
            'submissionId' => $submission->submission_id,
            'version' => $websiteVersion,
            't' => $submission->published_token,
        ]);
        $generatedWebsiteAdminUrl = route('admin.submissions.generated-website', [
            'submissionId' => $submission->submission_id,
            'version' => $websiteVersion,
        ]);
        $websiteStatusUrl = route('admin.submissions.website-generation-status', [
            'submissionId' => $submission->submission_id,
        ]);
        $pipelineTabs = [
            ['key' => 'submission_received', 'label' => 'Submission'],
            ['key' => 'crawl_brief', 'label' => 'Brief'],
            ['key' => 'homepage_preview', 'label' => 'Preview'],
            ['key' => 'iteration_1', 'label' => 'Iteration'],
            ['key' => 'launch_ready', 'label' => 'Launch'],
        ];
        $defaultPipelineTab = 'submission_received';
        if (trim((string) $submission->website_preview_url) !== '') {
            $defaultPipelineTab = 'launch_ready';
        } elseif (is_array($submission->iteration_payload) && $submission->iteration_payload !== []) {
            $defaultPipelineTab = 'iteration_1';
        } elseif (is_array($submission->preview_payload) && $submission->preview_payload !== []) {
            $defaultPipelineTab = 'homepage_preview';
        } elseif (is_array($submission->brief_payload) && $submission->brief_payload !== []) {
            $defaultPipelineTab = 'crawl_brief';
        }
    @endphp

    <div class="min-h-screen bg-[#0A0A0A] py-10">
        <div class="max-w-7xl mx-auto px-6 space-y-6">
            @include('admin.partials.navigation')

            <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-white">Submission Detail</h1>
                    <p class="text-zinc-400 mt-2">Detailed intake, brief, and preview payload data for admin review.</p>
                </div>
                <div class="flex gap-2">
                    <a
                        href="{{ route('admin.submissions.index') }}"
                        class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl"
                    >
                        Back to submissions
                    </a>
                    <a
                        href="{{ route('admin.clients.index') }}"
                        class="inline-flex items-center bg-zinc-800 hover:bg-zinc-700 text-zinc-100 text-sm font-semibold px-4 py-2 rounded-xl"
                    >
                        Open client dashboard
                    </a>
                </div>
            </div>

            @if ($errors->any())
                <div class="rounded-2xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (session('status'))
                <div class="rounded-2xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-3">
                <h2 class="text-lg font-semibold text-cyan-300">Payment Override Control</h2>
                <p class="text-sm text-zinc-400">
                    Promote this submission to a managed client account without requiring completed payment.
                </p>
                <form method="POST" action="{{ route('admin.submissions.override-client', ['submissionId' => $submission->submission_id]) }}" class="space-y-3">
                    @csrf
                    <textarea
                        name="payment_override_reason"
                        rows="3"
                        required
                        maxlength="4000"
                        placeholder="Reason for payment override and account activation"
                        class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-3 py-2 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400"
                    ></textarea>
                    <label class="inline-flex items-center gap-2 text-xs text-zinc-300">
                        <input type="checkbox" name="override_acknowledged" value="1" class="rounded border-zinc-600 bg-zinc-900 text-cyan-400 focus:ring-cyan-400" required />
                        I confirm this override is approved and compliant with internal policy.
                    </label>
                    <button type="submit" class="inline-flex items-center bg-cyan-400 hover:bg-cyan-300 text-black text-sm font-semibold px-4 py-2 rounded-xl">
                        Activate As Client (Payment Override)
                    </button>
                </form>
            </section>

            <article class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-4">
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Submission ID</p>
                        <p class="text-sm text-zinc-200 break-all">{{ $submission->submission_id }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Business Name</p>
                        <p class="text-sm text-zinc-200">{{ $submission->business_name }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Client Email</p>
                        <p class="text-sm text-zinc-200 break-all">{{ $submission->client_email }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Created At</p>
                        <p class="text-sm text-zinc-200">{{ $createdAtLabel }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Industry</p>
                        <p class="text-sm text-zinc-200">{{ $submission->industry ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Website URL</p>
                        <p class="text-sm text-zinc-200 break-all">{{ $submission->website_url ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Generation Mode</p>
                        <p class="text-sm text-zinc-200">{{ $submission->generation_mode ?: 'Not provided' }}</p>
                    </div>
                    <div>
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Preview Generated At</p>
                        <p class="text-sm text-zinc-200">{{ $previewGeneratedAtLabel }}</p>
                    </div>
                </div>
            </article>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-5 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold text-cyan-300">Pipeline Status</h2>
                        <p class="text-sm text-zinc-400">High-level progress from submission through launch readiness.</p>
                    </div>
                    <div class="text-sm text-zinc-300">
                        {{ $completedPipelineSteps }}/{{ $totalPipelineSteps }} complete ({{ $pipelinePercent }}%)
                    </div>
                </div>

                <div class="w-full h-2 rounded-full bg-zinc-800 overflow-hidden">
                    <div class="h-2 bg-cyan-400" style="width: {{ $pipelinePercent }}%;"></div>
                </div>

                <div class="grid gap-3 md:grid-cols-5">
                    @foreach ($pipelineSteps as $step)
                        @php
                            $tabKey = $pipelineTabs[$loop->index]['key'] ?? 'submission_received';
                        @endphp
                        <button
                            type="button"
                            class="pipeline-step-button rounded-xl border p-3 text-left {{ $step['completed'] ? 'border-emerald-400/40 bg-emerald-500/10' : 'border-zinc-700 bg-zinc-950' }}"
                            data-tab-key="{{ $tabKey }}"
                        >
                            <div class="flex items-center gap-2">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-xs font-semibold {{ $step['completed'] ? 'bg-emerald-400 text-black' : 'bg-zinc-700 text-zinc-200' }}">
                                    {{ $loop->iteration }}
                                </span>
                                <p class="text-sm font-semibold {{ $step['completed'] ? 'text-emerald-200' : 'text-zinc-200' }}">
                                    {{ $step['label'] }}
                                </p>
                            </div>
                            <p class="mt-2 text-xs {{ $step['completed'] ? 'text-emerald-100/80' : 'text-zinc-400' }}">
                                {{ $step['description'] }}
                            </p>
                        </button>
                    @endforeach
                </div>

                <div id="admin-preview-embed-panel" class="hidden rounded-2xl border border-zinc-800 overflow-hidden bg-zinc-950">
                    <iframe
                        src="{{ $previewUrl }}"
                        title="Submission homepage preview"
                        class="w-full h-[720px] bg-white"
                        loading="lazy"
                    ></iframe>
                </div>
            </section>

            <section class="space-y-4 pipeline-tab-panel" data-tab-panel="submission_received">
                <h2 class="text-lg font-semibold text-cyan-300">Intake Payload</h2>
                <pre class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 text-xs text-zinc-300 overflow-x-auto">{{ $intakePayloadJson ?: '{}' }}</pre>
            </section>

            <section class="space-y-4 pipeline-tab-panel" data-tab-panel="crawl_brief">
                <h2 class="text-lg font-semibold text-emerald-300">Brief Payload</h2>
                <pre class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 text-xs text-zinc-300 overflow-x-auto">{{ $briefPayloadJson ?: '{}' }}</pre>
            </section>

            <section class="space-y-4 pipeline-tab-panel" data-tab-panel="homepage_preview">
                <h2 class="text-lg font-semibold text-purple-300">Preview Payload</h2>
                <pre class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 text-xs text-zinc-300 overflow-x-auto">{{ $previewPayloadJson ?: '{}' }}</pre>
            </section>

            <section class="space-y-4 pipeline-tab-panel" data-tab-panel="iteration_1">
                <h2 class="text-lg font-semibold text-amber-300">Iteration Payload</h2>
                <pre class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 text-xs text-zinc-300 overflow-x-auto">{{ $iterationPayloadJson ?: '{}' }}</pre>
            </section>

            <section class="space-y-4 pipeline-tab-panel" data-tab-panel="launch_ready">
                <h2 class="text-lg font-semibold text-emerald-300">Launch Artifact Summary</h2>
                <div class="rounded-xl border {{ ($generationReadiness['ready'] ?? false) ? 'border-emerald-500/30 bg-emerald-500/10' : 'border-amber-500/30 bg-amber-500/10' }} p-4 text-xs space-y-2">
                    <p class="font-semibold {{ ($generationReadiness['ready'] ?? false) ? 'text-emerald-200' : 'text-amber-200' }}">
                        Generation Preflight: {{ ($generationReadiness['ready'] ?? false) ? 'READY' : 'BLOCKED' }}
                    </p>
                    @foreach (($generationReadiness['checks'] ?? []) as $check)
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <p class="text-zinc-100">{{ $check['label'] ?? 'Check' }}</p>
                            <p class="{{ ($check['passed'] ?? false) ? 'text-emerald-300' : 'text-red-300' }}">
                                {{ ($check['passed'] ?? false) ? 'PASS' : 'FAIL' }}
                            </p>
                        </div>
                        <p class="text-zinc-300">{{ $check['detail'] ?? '' }}</p>
                    @endforeach
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <form method="POST" action="{{ route('admin.submissions.website-generate', ['submissionId' => $submission->submission_id]) }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-xl bg-emerald-400 hover:bg-emerald-300 disabled:bg-zinc-700 disabled:text-zinc-300 disabled:cursor-not-allowed text-black text-xs font-semibold px-3 py-2"
                            @if (!($generationReadiness['ready'] ?? false)) disabled @endif
                        >
                            Generate Website Code
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.submissions.website-delete', ['submissionId' => $submission->submission_id]) }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex items-center rounded-xl bg-red-500 hover:bg-red-400 text-white text-xs font-semibold px-3 py-2"
                        >
                            Delete Generated Website Code
                        </button>
                    </form>
                    @if ($canOpenGeneratedWebsite)
                        <a
                            href="{{ $generatedWebsiteAdminUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center rounded-xl border border-emerald-500/60 hover:border-emerald-400 text-emerald-200 text-xs font-semibold px-3 py-2"
                        >
                            Open Generated Website (Admin)
                        </a>
                        <a
                            href="{{ $generatedWebsiteClientUrl }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center rounded-xl border border-cyan-500/60 hover:border-cyan-400 text-cyan-200 text-xs font-semibold px-3 py-2"
                        >
                            Open Generated Website (Client View)
                        </a>
                    @endif
                </div>
                <div class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4 text-xs text-zinc-300 space-y-2">
                    <p>Website Generation Status: <span id="website-generation-status-text" class="font-semibold text-zinc-100">{{ strtoupper(str_replace('_', ' ', $websiteStatus)) }}</span></p>
                    <p>Website Generation Version: <span id="website-generation-version-text" class="font-semibold text-zinc-100">v{{ $websiteVersion }}</span></p>
                    <p>Client Website URL:
                        <a id="website-generation-client-url"
                           href="{{ $generatedWebsiteClientUrl }}"
                           target="_blank"
                           rel="noopener"
                           class="font-semibold text-cyan-300 hover:text-cyan-200 underline break-all">
                            {{ $generatedWebsiteClientUrl }}
                        </a>
                    </p>
                    <p>Admin Website URL:
                        <a id="website-generation-admin-url"
                           href="{{ $generatedWebsiteAdminUrl }}"
                           target="_blank"
                           rel="noopener"
                           class="font-semibold text-emerald-300 hover:text-emerald-200 underline break-all">
                            {{ $generatedWebsiteAdminUrl }}
                        </a>
                    </p>
                    <p id="website-generation-last-error-row" class="hidden">Last Error: <span id="website-generation-last-error-text" class="font-semibold text-red-300"></span></p>
                </div>
                <div class="rounded-xl border border-zinc-800 bg-zinc-950 p-3 text-xs text-zinc-300 space-y-1">
                    <p class="font-semibold text-zinc-100">Live Generation Progress</p>
                    <p>Latest Run: <span id="website-generation-run-id" class="font-semibold text-zinc-100">n/a</span></p>
                    <p>Phase Completion: <span id="website-generation-phase-summary" class="font-semibold text-zinc-100">n/a</span></p>
                    <p id="website-generation-updated-at-row">Last Updated: <span id="website-generation-updated-at" class="font-semibold text-zinc-100">-</span></p>
                </div>
                <div class="rounded-xl border border-zinc-800 bg-zinc-950 p-3 text-xs text-zinc-300 space-y-1">
                    <p class="font-semibold text-zinc-100">Generation Guardrail Utilization</p>
                    <p>Concurrent Runs: <span class="font-semibold text-zinc-100">{{ $guardrailCapacity['running_count'] ?? 0 }}</span> / <span class="font-semibold text-zinc-100">{{ $guardrailCapacity['max_concurrent_runs'] ?? 0 }}</span></p>
                    <p>Daily Runs: <span class="font-semibold text-zinc-100">{{ $guardrailCapacity['daily_run_count'] ?? 0 }}</span> / <span class="font-semibold text-zinc-100">{{ $guardrailCapacity['daily_run_budget'] ?? 0 }}</span></p>
                    <p>Dispatch Availability:
                        <span class="font-semibold {{ ($guardrailCapacity['allowed'] ?? false) ? 'text-emerald-300' : 'text-red-300' }}">
                            {{ ($guardrailCapacity['allowed'] ?? false) ? 'AVAILABLE' : 'BLOCKED' }}
                        </span>
                    </p>
                </div>
                <h3 class="text-lg font-semibold text-amber-300">Cursor Agent Prompts (Website Code Generation)</h3>
                <div class="space-y-3">
                    @foreach (($agentPrompts ?? []) as $phasePrompt)
                        <article class="bg-zinc-950 border border-zinc-800 rounded-2xl p-4">
                            <p class="text-xs uppercase tracking-wide text-zinc-500">{{ strtoupper((string) ($phasePrompt['phase'] ?? 'phase')) }}</p>
                            <pre class="mt-2 text-xs text-zinc-300 whitespace-pre-wrap">{{ (string) ($phasePrompt['prompt'] ?? '') }}</pre>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>
    </div>
    <script>
        (function () {
            const toggleButton = document.getElementById('toggle-admin-preview-embed');
            const embedPanel = document.getElementById('admin-preview-embed-panel');
            if (toggleButton && embedPanel) {
                toggleButton.addEventListener('click', function () {
                    const isHidden = embedPanel.classList.contains('hidden');
                    if (isHidden) {
                        embedPanel.classList.remove('hidden');
                        toggleButton.textContent = 'Hide Embedded Preview';
                        return;
                    }
                    embedPanel.classList.add('hidden');
                    toggleButton.textContent = 'Show Embedded Preview';
                });
            }

            const defaultTab = @json($defaultPipelineTab);
            const websiteStatusUrl = @json($websiteStatusUrl);
            const tabButtons = Array.from(document.querySelectorAll('.pipeline-step-button'));
            const tabPanels = Array.from(document.querySelectorAll('.pipeline-tab-panel'));

            const setActiveTab = function (tabKey) {
                tabButtons.forEach(function (button) {
                    const isActive = button.getAttribute('data-tab-key') === tabKey;
                    button.classList.toggle('ring-2', isActive);
                    button.classList.toggle('ring-cyan-400', isActive);
                    button.classList.toggle('ring-offset-0', isActive);
                });

                tabPanels.forEach(function (panel) {
                    const shouldShow = panel.getAttribute('data-tab-panel') === tabKey;
                    panel.classList.toggle('hidden', !shouldShow);
                });
            };

            tabButtons.forEach(function (button) {
                button.addEventListener('click', function () {
                    setActiveTab(button.getAttribute('data-tab-key'));
                });
            });

            setActiveTab(defaultTab);

            const statusText = document.getElementById('website-generation-status-text');
            const versionText = document.getElementById('website-generation-version-text');
            const runIdText = document.getElementById('website-generation-run-id');
            const phaseSummaryText = document.getElementById('website-generation-phase-summary');
            const updatedAtText = document.getElementById('website-generation-updated-at');
            const errorRow = document.getElementById('website-generation-last-error-row');
            const errorText = document.getElementById('website-generation-last-error-text');
            const clientUrlLink = document.getElementById('website-generation-client-url');
            const adminUrlLink = document.getElementById('website-generation-admin-url');

            const updateWebsiteGenerationStatus = function () {
                fetch(websiteStatusUrl, { headers: { 'Accept': 'application/json' } })
                    .then(function (response) {
                        if (!response.ok) {
                            throw new Error('Status request failed');
                        }
                        return response.json();
                    })
                    .then(function (payload) {
                        const status = String(payload.website_generation_status || 'not_started').toUpperCase().replaceAll('_', ' ');
                        const version = Number(payload.website_generation_version || 0);
                        const latestRun = payload.latest_run || null;

                        statusText.textContent = status;
                        versionText.textContent = version > 0 ? ('v' + version) : 'v0';
                        runIdText.textContent = latestRun && latestRun.run_id ? latestRun.run_id : 'n/a';
                        if (version > 0 && clientUrlLink && adminUrlLink) {
                            const submissionId = String(payload.submission_id || '');
                            const tokenMatch = clientUrlLink.href.match(/[?&]t=([^&]+)/);
                            const token = tokenMatch ? tokenMatch[1] : '';
                            const clientUrl = '/briefs/' + submissionId + '/generated-website/' + version + (token !== '' ? ('?t=' + token) : '');
                            const adminUrl = '/admin/submissions/' + submissionId + '/generated-website/' + version;

                            clientUrlLink.href = clientUrl;
                            clientUrlLink.textContent = window.location.origin + clientUrl;
                            adminUrlLink.href = adminUrl;
                            adminUrlLink.textContent = window.location.origin + adminUrl;
                        }

                        if (latestRun && latestRun.phase_counts) {
                            const phaseCounts = latestRun.phase_counts;
                            phaseSummaryText.textContent = 'Completed ' + (phaseCounts.completed || 0)
                                + ', Running ' + (phaseCounts.running || 0)
                                + ', Failed ' + (phaseCounts.failed || 0)
                                + ', Pending ' + (phaseCounts.pending || 0);
                        } else {
                            phaseSummaryText.textContent = 'n/a';
                        }

                        const error = String(payload.website_generation_last_error || latestRun?.error_message || '').trim();
                        if (error !== '') {
                            errorRow.classList.remove('hidden');
                            errorText.textContent = error;
                        } else {
                            errorRow.classList.add('hidden');
                            errorText.textContent = '';
                        }

                        updatedAtText.textContent = new Date().toLocaleTimeString();
                    })
                    .catch(function () {
                        updatedAtText.textContent = 'update failed';
                    });
            };

            updateWebsiteGenerationStatus();
            setInterval(updateWebsiteGenerationStatus, 5000);
        })();
    </script>
@endsection
