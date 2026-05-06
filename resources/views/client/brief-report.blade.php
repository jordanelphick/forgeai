@extends('layouts.app')

@section('content')
    @php
        $rawSitemapMermaid = trim((string) ($briefPayload['sitemap_mermaid'] ?? ''));
        $sitemapEdges = [];
        $sitemapNodeLabels = [];
        $suggestedPackage = (string) ($briefPayload['suggested_package'] ?? 'Unified Smooth Decreasing Plan');
        $packagePricingMap = [
            'Unified Smooth Decreasing Plan' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Custom' => 'Custom quote',
            'Starter AI Launch' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Growth AI Package' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Launch' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Growth' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Scale' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
            'Legacy' => 'Price(month) = 59 + 160 x (0.94)^(month-1)',
        ];
        $suggestedPackagePrice = $packagePricingMap[$suggestedPackage] ?? $packagePricingMap['Unified Smooth Decreasing Plan'];

        if ($rawSitemapMermaid !== '') {
            $sitemapLines = preg_split('/\r\n|\r|\n/', $rawSitemapMermaid) ?: [];

            foreach ($sitemapLines as $sitemapLine) {
                $normalizedLine = trim($sitemapLine);

                if ($normalizedLine === '') {
                    continue;
                }

                $lineWithoutFlowchartKeyword = preg_replace('/^flowchart\s+[A-Za-z0-9_]+\s*;?/i', '', $normalizedLine);
                $segments = preg_split('/\s*;\s*/', trim((string) $lineWithoutFlowchartKeyword)) ?: [];

                foreach ($segments as $segment) {
                    $normalizedSegment = trim($segment);

                    if ($normalizedSegment === '') {
                        continue;
                    }

                    preg_match_all('/([A-Za-z0-9_]+)\[(.*?)\]/', $normalizedSegment, $nodeMatches, PREG_SET_ORDER);

                    foreach ($nodeMatches as $nodeMatch) {
                        $nodeId = trim((string) ($nodeMatch[1] ?? ''));
                        $nodeLabel = trim((string) ($nodeMatch[2] ?? ''));

                        if ($nodeId !== '' && $nodeLabel !== '') {
                            $sitemapNodeLabels[$nodeId] = $nodeLabel;
                        }
                    }

                    if (str_contains($normalizedSegment, '-->')) {
                        $edgeParts = array_values(array_filter(array_map(
                            static fn (string $part): string => trim($part),
                            preg_split('/-->/u', $normalizedSegment) ?: []
                        )));

                        if (count($edgeParts) >= 2) {
                            for ($edgeIndex = 0; $edgeIndex < count($edgeParts) - 1; $edgeIndex++) {
                                $fromPart = $edgeParts[$edgeIndex];
                                $toPart = $edgeParts[$edgeIndex + 1];
                                $fromId = '';
                                $toId = '';
                                $fromLabel = '';
                                $toLabel = '';

                                if (preg_match('/^([A-Za-z0-9_]+)\[(.*?)\]$/', $fromPart, $fromNode) === 1) {
                                    $fromId = trim((string) ($fromNode[1] ?? ''));
                                    $fromLabel = trim((string) ($fromNode[2] ?? ''));
                                } else {
                                    $fromId = trim((string) preg_replace('/[^A-Za-z0-9_]/', '', $fromPart));
                                }

                                if (preg_match('/^([A-Za-z0-9_]+)\[(.*?)\]$/', $toPart, $toNode) === 1) {
                                    $toId = trim((string) ($toNode[1] ?? ''));
                                    $toLabel = trim((string) ($toNode[2] ?? ''));
                                } else {
                                    $toId = trim((string) preg_replace('/[^A-Za-z0-9_]/', '', $toPart));
                                }

                                if ($fromId !== '' && $fromLabel !== '') {
                                    $sitemapNodeLabels[$fromId] = $fromLabel;
                                }

                                if ($toId !== '' && $toLabel !== '') {
                                    $sitemapNodeLabels[$toId] = $toLabel;
                                }

                                $resolvedFromLabel = $fromId !== ''
                                    ? ($sitemapNodeLabels[$fromId] ?? $fromLabel ?: $fromId)
                                    : '';
                                $resolvedToLabel = $toId !== ''
                                    ? ($sitemapNodeLabels[$toId] ?? $toLabel ?: $toId)
                                    : '';

                                if ($resolvedFromLabel !== '' && $resolvedToLabel !== '') {
                                    $sitemapEdges[] = [
                                        'from' => $resolvedFromLabel,
                                        'to' => $resolvedToLabel,
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }
    @endphp

    <div class="min-h-screen bg-[#0B0D12] py-12">
        <div class="max-w-6xl mx-auto px-6 space-y-6">
            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-xs uppercase tracking-[0.2em] text-flux-teal">Brief Agent Status</p>
                        <h2 id="brief-status-label" class="text-xl font-semibold mt-2">{{ strtoupper($briefStatus) }}</h2>
                        <p id="brief-status-detail" class="text-sm text-zinc-400 mt-1">
                            {{ $briefStatusDetail !== '' ? $briefStatusDetail : 'Waiting for next update.' }}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-xs uppercase tracking-wide text-zinc-500">Progress</p>
                        <p id="brief-progress-text" class="text-2xl font-bold text-flux-teal">{{ $briefProgressPercent }}%</p>
                        <p id="brief-eta-text" class="text-xs text-zinc-400 mt-1">
                            {{ is_numeric($briefEtaSecondsRemaining) ? 'Approx. '.max(0, (int) ceil($briefEtaSecondsRemaining / 60)).' min remaining (confidence: '.strtoupper((string) ($briefEtaConfidence ?? 'low')).')' : 'Estimating time remaining...' }}
                        </p>
                    </div>
                </div>
                <div class="mt-4 h-2 w-full bg-zinc-800 rounded-full overflow-hidden">
                    <div id="brief-progress-bar" class="h-full bg-flux-gradient" style="width: {{ max(0, min(100, $briefProgressPercent)) }}%;"></div>
                </div>
                @if ($isProcessing)
                    <p class="text-xs text-zinc-500 mt-3">
                        This page updates automatically while crawl and analysis run in the background.
                    </p>
                @elseif ($briefLastError)
                    <p class="text-xs text-amber-300 mt-3">{{ $briefLastError }}</p>
                @endif
            </section>

            <div class="flex flex-wrap justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-[0.2em] text-flux-teal">Fluxora Client Brief</p>
                    <h1 class="text-3xl font-bold mt-2">{{ $briefPayload['project_name'] ?? $submission->business_name }}</h1>
                    <p class="text-zinc-400 mt-2">Prepared for {{ $submission->business_name }} ({{ $submission->client_email }})</p>
                </div>
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl px-5 py-4 text-right">
                    <p class="text-xs uppercase tracking-wide text-zinc-400">Finding Score</p>
                    <p class="text-3xl font-bold text-flux-teal">{{ $findingScore }}/100</p>
                    <p class="text-xs text-zinc-400 mt-1">{{ $findingScoreLabel }}</p>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">Key Findings</h2>
                    <p class="text-sm text-zinc-300 leading-relaxed whitespace-pre-line">{{ $briefPayload['existing_website_audit'] ?? 'No audit findings were returned.' }}</p>
                </section>

                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">Project Snapshot</h2>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-zinc-400">Suggested Pricing Model</dt>
                            <dd class="text-zinc-200 text-right">{{ $suggestedPackage }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-zinc-400">Timeline Estimate</dt>
                            <dd class="text-zinc-200 text-right">{{ $briefPayload['timeline_estimate'] ?? '10-14 days' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-zinc-400">Target Audience</dt>
                            <dd class="text-zinc-200 text-right max-w-[68%]">{{ $briefPayload['target_audience'] ?? 'Not provided' }}</dd>
                        </div>
                    </dl>
                </section>
            </div>

            <div class="grid md:grid-cols-3 gap-6">
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wide text-zinc-300">Positive Signals</h3>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @foreach ($positiveSignals as $signal)
                            <li>- {{ $signal }}</li>
                        @endforeach
                    </ul>
                </section>
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wide text-zinc-300">Risk Signals</h3>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @foreach ($riskSignals as $signal)
                            <li>- {{ $signal }}</li>
                        @endforeach
                    </ul>
                </section>
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h3 class="text-sm font-semibold mb-3 uppercase tracking-wide text-zinc-300">Recommendations</h3>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @foreach ($recommendations as $recommendation)
                            <li>- {{ $recommendation }}</li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">Primary Goals</h2>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @foreach (($briefPayload['primary_goals'] ?? []) as $goal)
                            <li>- {{ $goal }}</li>
                        @endforeach
                    </ul>
                </section>
                <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">AI Features Recommended</h2>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @foreach (($briefPayload['ai_features_recommended'] ?? []) as $feature)
                            <li>- {{ $feature }}</li>
                        @endforeach
                    </ul>
                </section>
            </div>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-semibold">Proposed Sitemap</h2>
                    <p class="text-sm text-zinc-400 mt-1">
                        Recommended structure for the new website, designed to support conversion, clarity, and the core business goals.
                    </p>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Page Flow</h3>
                        @if ($sitemapEdges !== [])
                            <div class="space-y-2">
                                @foreach ($sitemapEdges as $edge)
                                    <div class="flex items-center gap-2 text-sm text-zinc-200 bg-zinc-900 border border-zinc-800 rounded-lg px-3 py-2">
                                        <span class="font-medium">{{ $edge['from'] }}</span>
                                        <span class="text-flux-teal">→</span>
                                        <span>{{ $edge['to'] }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-zinc-400 mb-3">No structured sitemap flow was generated, showing raw output below.</p>
                            <pre class="text-xs text-zinc-200 whitespace-pre-wrap">{{ $rawSitemapMermaid !== '' ? $rawSitemapMermaid : 'No sitemap diagram was generated.' }}</pre>
                        @endif
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Proposed Core Pages</h3>
                        <ul class="space-y-2 text-sm text-zinc-200">
                            @forelse (($briefPayload['key_pages'] ?? []) as $page)
                                <li>- {{ $page }}</li>
                            @empty
                                <li>- No key pages were generated.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                    <h3 class="text-sm font-semibold mb-2">How This Sitemap Supports Business Goals</h3>
                    <ul class="space-y-2 text-sm text-zinc-200">
                        @forelse (($briefPayload['primary_goals'] ?? []) as $goal)
                            <li>- {{ $goal }}: The proposed page flow is structured to make this outcome easier for visitors to achieve.</li>
                        @empty
                            <li>- Business goals were not provided in this brief payload.</li>
                        @endforelse
                    </ul>
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-semibold">Project Investment</h2>
                    <p class="text-sm text-zinc-400 mt-1">
                        Fluxora unified smooth decreasing pricing (AUD, ex. GST), aligned with the public pricing page and formula-driven monthly reduction.
                    </p>
                </div>

                <div class="grid md:grid-cols-3 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <p class="text-xs uppercase tracking-wide text-zinc-400">Recommended Pricing Model</p>
                        <p class="text-xl font-semibold text-zinc-100 mt-2">{{ $suggestedPackage }}</p>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <p class="text-xs uppercase tracking-wide text-zinc-400">Pricing formula</p>
                        <p class="text-2xl font-bold text-flux-teal mt-2">{{ $suggestedPackagePrice }}</p>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <p class="text-xs uppercase tracking-wide text-zinc-400">Estimated Timeline</p>
                        <p class="text-xl font-semibold text-zinc-100 mt-2">{{ $briefPayload['timeline_estimate'] ?? '10-14 days' }}</p>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">What This Investment Covers</h3>
                        <ul class="space-y-2 text-sm text-zinc-200">
                            @forelse (($briefPayload['technical_requirements'] ?? []) as $requirement)
                                <li>- {{ $requirement }}</li>
                            @empty
                                <li>- Responsive, conversion-focused website implementation.</li>
                                <li>- Core analytics and lead-capture setup.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Recommended Next Steps</h3>
                        <ul class="space-y-2 text-sm text-zinc-200">
                            <li>- Confirm pricing model and timeline alignment with your business goals.</li>
                            <li>- Approve sitemap and key conversion priorities for the build phase.</li>
                            <li>- Provide any required brand assets and technical access for kickoff.</li>
                        </ul>
                    </div>
                </div>
            </section>

            <section class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">Proposed Final Homepage Preview</h2>
                        <p class="text-sm text-zinc-400 mt-1">
                            A proposed final-form homepage draft generated from the brief, existing site intelligence, and business goals.
                        </p>
                    </div>
                    <a
                        href="{{ $previewUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center rounded-xl bg-flux-gradient hover:opacity-90 text-black font-semibold text-sm px-4 py-2"
                    >
                        Open Full Preview
                    </a>
                    <a
                        href="{{ $iterationUrl }}"
                        target="_blank"
                        rel="noopener"
                        class="inline-flex items-center rounded-xl border border-zinc-700 hover:border-zinc-500 text-zinc-100 font-semibold text-sm px-4 py-2"
                    >
                        Open Iteration 1
                    </a>
                </div>

                <p class="text-xs text-zinc-500">
                    Generated {{ $previewGeneratedAt ? $previewGeneratedAt->diffForHumans() : 'just now' }}.
                    This draft is synthesized to represent the client-facing final homepage direction prior to implementation.
                </p>

                <div class="grid lg:grid-cols-3 gap-4">
                    <div class="lg:col-span-2 bg-zinc-950 border border-zinc-800 rounded-xl overflow-hidden">
                        <iframe
                            id="homepage-preview-frame"
                            title="Homepage concept preview"
                            src="{{ $previewUrl }}"
                            class="w-full h-[760px] bg-white"
                            loading="lazy"
                        ></iframe>
                    </div>

                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4 flex flex-col gap-3">
                        <h3 class="text-sm font-semibold">Preview Edit Chat</h3>
                        <p class="text-xs text-zinc-400">Request updates and the preview re-renders automatically.</p>
                        <div id="preview-chat-log" class="flex-1 min-h-[220px] max-h-[520px] overflow-auto space-y-2 text-xs text-zinc-200 bg-zinc-900 border border-zinc-800 rounded-lg p-3">
                            <p class="text-zinc-500">Try: <span class="text-zinc-300">headline: Premium destination wedding experiences</span></p>
                            <p class="text-zinc-500">Try: <span class="text-zinc-300">primary color: #0f766e</span></p>
                            <p class="text-zinc-500">Try: <span class="text-zinc-300">more professional tone</span></p>
                        </div>
                        <textarea
                            id="preview-chat-input"
                            class="w-full min-h-[88px] bg-zinc-900 border border-zinc-700 rounded-lg p-3 text-sm text-zinc-100"
                            placeholder="Ask for a specific change to content, CTAs, or colors..."
                        ></textarea>
                        <button
                            id="preview-chat-send"
                            type="button"
                            class="bg-flux-gradient hover:opacity-90 text-black font-semibold px-4 py-2 rounded-lg"
                        >
                            Apply to Preview
                        </button>
                        <p id="preview-chat-state" class="text-xs text-zinc-400"></p>
                    </div>
                </div>
            </section>
        </div>
    </div>

    <script>
        const previewFrame = document.getElementById('homepage-preview-frame');
        const previewChatLog = document.getElementById('preview-chat-log');
        const previewChatInput = document.getElementById('preview-chat-input');
        const previewChatSend = document.getElementById('preview-chat-send');
        const previewChatState = document.getElementById('preview-chat-state');
        const previewSubmissionId = @json($submission->submission_id);
        const briefStatusUrl = @json($statusUrl);
        const terminalStatuses = new Set(['completed', 'partial', 'failed']);

        function appendPreviewChatMessage(role, message) {
            const line = document.createElement('p');
            line.className = role === 'user' ? 'text-flux-teal' : 'text-emerald-300';
            line.textContent = `${role === 'user' ? 'You' : 'Fluxora'}: ${message}`;
            previewChatLog.appendChild(line);
            previewChatLog.scrollTop = previewChatLog.scrollHeight;
        }

        previewChatSend.addEventListener('click', async () => {
            const message = previewChatInput.value.trim();
            if (message.length < 3) {
                previewChatState.textContent = 'Please enter a more specific request.';
                return;
            }

            previewChatState.textContent = 'Applying changes...';
            previewChatSend.disabled = true;
            appendPreviewChatMessage('user', message);

            try {
                const response = await fetch('/api/brief-preview-chat-update', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        submission_id: previewSubmissionId,
                        message,
                    }),
                });

                const payload = await response.json();
                if (!response.ok) {
                    appendPreviewChatMessage('assistant', payload.message ?? 'Unable to apply requested change.');
                    previewChatState.textContent = 'Change failed.';
                    return;
                }

                const refreshedUrl = `${payload.preview_url}?v=${encodeURIComponent(payload.preview_generated_at ?? Date.now())}`;
                previewFrame.src = refreshedUrl;
                previewChatInput.value = '';
                appendPreviewChatMessage('assistant', 'Applied. Preview refreshed.');
                previewChatState.textContent = 'Preview updated.';
            } catch (error) {
                appendPreviewChatMessage('assistant', String(error));
                previewChatState.textContent = 'Network error while applying change.';
            } finally {
                previewChatSend.disabled = false;
            }
        });

        function formatEtaText(seconds, confidence, status) {
            if (typeof seconds !== 'number' || Number.isNaN(seconds)) {
                return 'Estimating time remaining...';
            }

            const clampedSeconds = Math.max(0, Math.floor(seconds));
            const minutes = Math.ceil(clampedSeconds / 60);
            const normalizedConfidence = typeof confidence === 'string' && confidence !== ''
                ? confidence.toUpperCase()
                : 'LOW';
            if (String(status || '').toLowerCase() === 'cooldown') {
                return `Cooldown active: ~${minutes} min remaining (confidence: ${normalizedConfidence})`;
            }
            return `Approx. ${minutes} min remaining (confidence: ${normalizedConfidence})`;
        }

        async function refreshBriefStatus() {
            try {
                const response = await fetch(briefStatusUrl, {
                    method: 'GET',
                    headers: { 'Accept': 'application/json' },
                });

                if (!response.ok) {
                    return;
                }

                const payload = await response.json();
                const statusLabel = document.getElementById('brief-status-label');
                const statusDetail = document.getElementById('brief-status-detail');
                const progressText = document.getElementById('brief-progress-text');
                const progressBar = document.getElementById('brief-progress-bar');
                const etaText = document.getElementById('brief-eta-text');
                const progressPercent = Math.max(0, Math.min(100, Number(payload.progress_percent ?? 0)));

                statusLabel.textContent = String(payload.status ?? 'queued').toUpperCase();
                statusDetail.textContent = String(payload.status_detail ?? 'Waiting for next update.');
                progressText.textContent = `${Math.round(progressPercent)}%`;
                progressBar.style.width = `${progressPercent}%`;
                etaText.textContent = formatEtaText(payload.eta_seconds_remaining, payload.eta_confidence, payload.status);

                if (terminalStatuses.has(String(payload.status ?? ''))) {
                    window.location.reload();
                }
            } catch (error) {
                console.error(error);
            }
        }

        setInterval(refreshBriefStatus, 5000);
    </script>
@endsection
