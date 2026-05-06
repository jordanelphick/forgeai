@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-12">
        <div class="max-w-5xl mx-auto px-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold">Brief Webhook Tester</h1>
                    <p class="text-zinc-400 mt-2">Use this page to test Laravel brief generation without n8n.</p>
                </div>
                <a href="/" class="text-cyan-400 hover:text-cyan-300 text-sm">Back to intake page</a>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <label for="payload" class="block text-sm font-medium text-zinc-300">
                    Request payload (JSON)
                </label>
                <textarea
                    id="payload"
                    class="w-full min-h-[280px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 font-mono"
                >{
  "business_name": "White Barn Pokolbin",
  "client_email": "bookings@whitebarn.com.au",
  "website_url": "https://whitebarn.com.au",
  "industry": "Wedding Venue",
  "goals": "Provide the best value-for-money all-inclusive wedding venue in the Hunter Valley and attract new destination wedding customers, especially from Sydney.",
  "transcript": "Wedding venue based in the Hunter Valley. Looking to provide best value for money all-inclusive wedding venue in the Hunter Valley. Aims to attract new customers particularly from Sydney to use the venue as a destination wedding."
}</textarea>

                <div class="flex items-center gap-3">
                    <button
                        id="run-test"
                        type="button"
                        class="bg-cyan-400 hover:bg-cyan-300 text-black font-semibold px-5 py-2.5 rounded-xl"
                    >
                        Run /api/brief-webhook test
                    </button>
                    <label class="inline-flex items-center gap-2 text-sm text-zinc-300">
                        <input id="push-to-notion" type="checkbox" class="rounded border-zinc-700 bg-zinc-950 text-cyan-400 focus:ring-cyan-400" />
                        Push successful response to Notion
                    </label>
                    <button
                        id="publish-report"
                        type="button"
                        class="bg-emerald-400 hover:bg-emerald-300 text-black font-semibold px-5 py-2.5 rounded-xl disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled
                    >
                        Publish Client Page
                    </button>
                    <span id="state" class="text-sm text-zinc-400"></span>
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-6">
                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">HTTP details</h2>
                    <dl class="space-y-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-zinc-400">Status</dt>
                            <dd id="http-status" class="text-zinc-200">-</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-zinc-400">Duration</dt>
                            <dd id="http-duration" class="text-zinc-200">-</dd>
                        </div>
                    </dl>
                </div>

                <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-lg font-semibold mb-3">Expected schema keys</h2>
                    <p class="text-sm text-zinc-400">
                        project_name, business_overview, primary_goals, target_audience, key_pages, sitemap_mermaid,
                        branding_notes, technical_requirements, suggested_package, timeline_estimate,
                        ai_features_recommended
                    </p>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-3">Response body</h2>
                <pre id="response-body" class="w-full min-h-[280px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 overflow-auto">Run a test to see the response.</pre>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">AI Web Development Prompt</h2>
                        <p class="text-sm text-zinc-400 mt-1">
                            Single prompt for one-shot website builds in tools like Cursor AI.
                        </p>
                    </div>
                    <button
                        id="copy-web-dev-prompt"
                        type="button"
                        class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed"
                        disabled
                    >
                        Copy prompt
                    </button>
                </div>
                <textarea
                    id="web-dev-prompt"
                    readonly
                    class="w-full min-h-[360px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 font-mono"
                >Run a test to generate a web development prompt.</textarea>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold">BriefAgent Findings Feedback</h2>
                <p id="findings-meta" class="text-sm text-zinc-400">
                    Run a test to analyze findings quality, risk signals, and action readiness.
                </p>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <p class="text-xs uppercase tracking-wide text-zinc-400 mb-2">Overall Finding Score</p>
                        <p id="finding-score" class="text-3xl font-bold text-cyan-300">-</p>
                        <p id="finding-score-label" class="text-sm text-zinc-400 mt-1">No response analyzed yet.</p>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <p class="text-xs uppercase tracking-wide text-zinc-400 mb-2">Generation Diagnostics</p>
                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-400">Mode</dt>
                                <dd id="generation-mode" class="text-zinc-200">-</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-400">Note</dt>
                                <dd id="generation-note" class="text-zinc-200 text-right max-w-[70%]">-</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-3">Positive Signals</h3>
                        <ul id="positive-signals" class="text-sm text-zinc-200 space-y-2">
                            <li class="text-zinc-500">No analysis yet.</li>
                        </ul>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-3">Risk Signals</h3>
                        <ul id="risk-signals" class="text-sm text-zinc-200 space-y-2">
                            <li class="text-zinc-500">No analysis yet.</li>
                        </ul>
                    </div>
                </div>

                <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                    <h3 class="text-sm font-semibold mb-3">Recommended Follow-Up Prompts</h3>
                    <ul id="follow-up-prompts" class="text-sm text-zinc-200 space-y-2">
                        <li class="text-zinc-500">No analysis yet.</li>
                    </ul>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <h2 class="text-lg font-semibold">Website Intelligence Runtime Feedback</h2>
                <p id="web-intel-meta" class="text-sm text-zinc-400">
                    Run a test to inspect crawl status and Laravel database storage diagnostics.
                </p>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-400">Ingestion</dt>
                                <dd id="web-intel-ingestion" class="text-zinc-200">-</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-400">Stored in Laravel DB</dt>
                                <dd id="web-intel-stored" class="text-zinc-200">-</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-zinc-400">Profile ID</dt>
                                <dd id="web-intel-profile-id" class="text-zinc-200 text-right max-w-[70%]">-</dd>
                            </div>
                        </dl>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Discovered Counts</h3>
                        <pre id="web-intel-discovered" class="text-xs text-zinc-200 whitespace-pre-wrap">No data yet.</pre>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Database Record Counts</h3>
                        <pre id="web-intel-records" class="text-xs text-zinc-200 whitespace-pre-wrap">No data yet.</pre>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Section Coverage</h3>
                        <pre id="web-intel-coverage" class="text-xs text-zinc-200 whitespace-pre-wrap">No data yet.</pre>
                    </div>
                </div>

                <div class="grid md:grid-cols-1 gap-4">
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Readiness Score</h3>
                        <p id="web-intel-readiness-score" class="text-3xl font-bold text-cyan-300">-</p>
                        <p id="web-intel-readiness-label" class="text-sm text-zinc-400 mt-1">Waiting for runtime coverage.</p>
                    </div>
                    <div class="bg-zinc-950 border border-zinc-800 rounded-xl p-4">
                        <h3 class="text-sm font-semibold mb-2">Crawl Errors</h3>
                        <ul id="web-intel-errors" class="text-sm text-zinc-200 space-y-2">
                            <li class="text-zinc-500">No crawl feedback yet.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-3">Notion Create Project Page</h2>
                <p id="notion-meta" class="text-sm text-zinc-400 mb-4">
                    Enable "Push successful response to Notion" to create a new ForgeAI Projects database page.
                </p>
                <pre id="notion-body" class="w-full min-h-[180px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 overflow-auto">No Notion action run yet.</pre>
            </div>
        </div>
    </div>

    <script>
        const runButton = document.getElementById('run-test');
        const publishButton = document.getElementById('publish-report');
        const payloadInput = document.getElementById('payload');
        const stateLabel = document.getElementById('state');
        const statusField = document.getElementById('http-status');
        const durationField = document.getElementById('http-duration');
        const responseBody = document.getElementById('response-body');
        const pushToNotionInput = document.getElementById('push-to-notion');
        const notionMeta = document.getElementById('notion-meta');
        const notionBody = document.getElementById('notion-body');
        const findingsMeta = document.getElementById('findings-meta');
        const findingScore = document.getElementById('finding-score');
        const findingScoreLabel = document.getElementById('finding-score-label');
        const generationMode = document.getElementById('generation-mode');
        const generationNote = document.getElementById('generation-note');
        const positiveSignals = document.getElementById('positive-signals');
        const riskSignals = document.getElementById('risk-signals');
        const followUpPrompts = document.getElementById('follow-up-prompts');
        const webIntelMeta = document.getElementById('web-intel-meta');
        const webIntelIngestion = document.getElementById('web-intel-ingestion');
        const webIntelStored = document.getElementById('web-intel-stored');
        const webIntelProfileId = document.getElementById('web-intel-profile-id');
        const webIntelDiscovered = document.getElementById('web-intel-discovered');
        const webIntelRecords = document.getElementById('web-intel-records');
        const webIntelCoverage = document.getElementById('web-intel-coverage');
        const webIntelReadinessScore = document.getElementById('web-intel-readiness-score');
        const webIntelReadinessLabel = document.getElementById('web-intel-readiness-label');
        const webIntelErrors = document.getElementById('web-intel-errors');
        const webDevPromptOutput = document.getElementById('web-dev-prompt');
        const copyWebDevPromptButton = document.getElementById('copy-web-dev-prompt');
        let latestPublishedSubmissionId = null;

        runButton.addEventListener('click', async () => {
            stateLabel.textContent = 'Running...';
            latestPublishedSubmissionId = null;
            publishButton.disabled = true;
            statusField.textContent = '-';
            durationField.textContent = '-';
            responseBody.textContent = '';
            notionMeta.textContent = 'Notion sync not run in this request.';
            notionBody.textContent = 'No Notion action run yet.';
            resetFindingsPanel();
            resetWebIntelligencePanel();
            resetWebDevPromptPanel();

            let payload;

            try {
                payload = JSON.parse(payloadInput.value);
            } catch (error) {
                stateLabel.textContent = 'Invalid JSON payload';
                responseBody.textContent = String(error);
                return;
            }

            const start = performance.now();

            try {
                const response = await fetch('/api/brief-webhook', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });

                const duration = Math.round(performance.now() - start);
                const responseText = await response.text();
                let parsed = responseText;

                try {
                    parsed = JSON.parse(responseText);
                } catch (_) {
                    // Keep raw text if not JSON.
                }

                statusField.textContent = `${response.status} ${response.statusText}`;
                durationField.textContent = `${duration} ms`;
                responseBody.textContent = typeof parsed === 'string'
                    ? parsed
                    : JSON.stringify(parsed, null, 2);
                stateLabel.textContent = response.ok ? 'Success' : 'Request failed';
                if (typeof parsed === 'object' && parsed !== null) {
                    renderFindings(parsed);
                    renderWebIntelligenceFeedback(parsed);
                    webDevPromptOutput.value = buildWebDevelopmentPrompt(payload, parsed);
                    copyWebDevPromptButton.disabled = false;
                    const submissionId = typeof parsed.submission_id === 'string'
                        ? parsed.submission_id.trim()
                        : '';

                    if (response.ok && submissionId !== '') {
                        latestPublishedSubmissionId = submissionId;
                        publishButton.disabled = false;
                    }
                }

                if (response.ok && pushToNotionInput.checked && typeof parsed === 'object' && parsed !== null) {
                    await pushBriefToNotion(parsed);
                } else if (response.ok && pushToNotionInput.checked) {
                    notionMeta.textContent = 'Notion sync skipped: response was not valid JSON object.';
                    notionBody.textContent = responseBody.textContent;
                } else if (response.ok) {
                    notionMeta.textContent = 'Notion sync skipped by option.';
                }
            } catch (error) {
                const duration = Math.round(performance.now() - start);
                statusField.textContent = 'Network error';
                durationField.textContent = `${duration} ms`;
                responseBody.textContent = String(error);
                stateLabel.textContent = 'Request failed';
                resetWebDevPromptPanel();
            }
        });

        copyWebDevPromptButton.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(webDevPromptOutput.value);
                stateLabel.textContent = 'Web development prompt copied.';
            } catch (_) {
                stateLabel.textContent = 'Unable to copy prompt automatically.';
            }
        });

        publishButton.addEventListener('click', () => {
            if (!latestPublishedSubmissionId) {
                stateLabel.textContent = 'Run a successful test before publishing.';
                return;
            }

            const publishUrl = `/briefs/${encodeURIComponent(latestPublishedSubmissionId)}/published`;
            window.open(publishUrl, '_blank', 'noopener');
        });

        function resetFindingsPanel() {
            findingsMeta.textContent = 'Analyzing latest response...';
            findingScore.textContent = '-';
            findingScoreLabel.textContent = 'Waiting for response.';
            generationMode.textContent = '-';
            generationNote.textContent = '-';
            positiveSignals.innerHTML = '<li class="text-zinc-500">No analysis yet.</li>';
            riskSignals.innerHTML = '<li class="text-zinc-500">No analysis yet.</li>';
            followUpPrompts.innerHTML = '<li class="text-zinc-500">No analysis yet.</li>';
        }

        function resetWebIntelligencePanel() {
            webIntelMeta.textContent = 'Analyzing latest website intelligence run...';
            webIntelIngestion.textContent = '-';
            webIntelStored.textContent = '-';
            webIntelProfileId.textContent = '-';
            webIntelDiscovered.textContent = 'No data yet.';
            webIntelRecords.textContent = 'No data yet.';
            webIntelCoverage.textContent = 'No data yet.';
            webIntelReadinessScore.textContent = '-';
            webIntelReadinessLabel.textContent = 'Waiting for runtime coverage.';
            webIntelErrors.innerHTML = '<li class="text-zinc-500">No crawl feedback yet.</li>';
        }

        function resetWebDevPromptPanel() {
            webDevPromptOutput.value = 'Run a test to generate a web development prompt.';
            copyWebDevPromptButton.disabled = true;
        }

        function renderFindings(payload) {
            const auditText = String(payload.existing_website_audit ?? '').trim();
            const mode = String(payload.generation_mode ?? 'ai');
            const note = String(payload.generation_note ?? 'No diagnostic note returned.');
            const analysis = analyzeAuditText(auditText);
            const score = calculateFindingScore(analysis);

            findingsMeta.textContent = auditText === ''
                ? 'Response received, but no website audit findings were returned.'
                : `Analyzed ${analysis.sentenceCount} finding sentence(s) with ${analysis.positive.length} positive and ${analysis.risk.length} risk signal(s).`;
            findingScore.textContent = `${score}/100`;
            findingScoreLabel.textContent = score >= 75
                ? 'Strong actionability and usable insight depth.'
                : score >= 55
                    ? 'Moderate quality; tighten specifics before client delivery.'
                    : 'Low signal; needs deeper evidence and clearer prioritization.';
            generationMode.textContent = mode;
            generationNote.textContent = note;

            renderList(positiveSignals, analysis.positive, 'No positive signals detected.');
            renderList(riskSignals, analysis.risk, 'No explicit risk signals detected.');
            renderList(followUpPrompts, buildFollowUpPrompts(payload, analysis), 'No follow-up prompts generated.');
        }

        function renderWebIntelligenceFeedback(payload) {
            const feedback = (typeof payload.website_intelligence_feedback === 'object' && payload.website_intelligence_feedback !== null)
                ? payload.website_intelligence_feedback
                : null;

            if (!feedback) {
                webIntelMeta.textContent = 'No website intelligence feedback returned in this response.';
                return;
            }

            const crawlErrors = Array.isArray(feedback.crawl_errors) ? feedback.crawl_errors : [];
            const discoveredCounts = (typeof feedback.discovered_counts === 'object' && feedback.discovered_counts !== null)
                ? feedback.discovered_counts
                : {};
            const recordCounts = (typeof feedback.database_record_counts === 'object' && feedback.database_record_counts !== null)
                ? feedback.database_record_counts
                : {};
            const coverage = (typeof feedback.section_coverage === 'object' && feedback.section_coverage !== null)
                ? feedback.section_coverage
                : {};

            webIntelIngestion.textContent = feedback.ingestion_attempted ? 'Attempted' : 'Not attempted';
            webIntelStored.textContent = feedback.stored_in_database ? 'Yes' : 'No';
            webIntelProfileId.textContent = feedback.profile_id ? String(feedback.profile_id) : '-';
            webIntelDiscovered.textContent = JSON.stringify(discoveredCounts, null, 2);
            webIntelRecords.textContent = JSON.stringify(recordCounts, null, 2);
            webIntelCoverage.textContent = JSON.stringify(coverage, null, 2);
            webIntelMeta.textContent = String(feedback.note ?? 'Website intelligence run completed.');
            const readiness = calculateCoverageReadiness(coverage);
            webIntelReadinessScore.textContent = `${readiness}/100`;
            webIntelReadinessLabel.textContent = readiness >= 70
                ? 'High readiness for rebuild payload generation.'
                : readiness >= 45
                    ? 'Moderate readiness. More coverage recommended.'
                    : 'Low readiness. Missing critical sections.';
            renderList(webIntelErrors, crawlErrors, 'No crawl errors reported.');
        }

        function calculateCoverageReadiness(coverage) {
            const values = Object.values(coverage ?? {});
            if (!Array.isArray(values) || values.length === 0) {
                return 0;
            }

            const scoreMap = {
                complete: 100,
                partial: 60,
                missing: 0,
            };
            const scores = values.map((status) => scoreMap[String(status)] ?? 0);
            return Math.round(scores.reduce((sum, value) => sum + value, 0) / scores.length);
        }

        function analyzeAuditText(auditText) {
            const normalized = auditText.toLowerCase();
            const sentences = auditText
                .split(/[\.\n]+/)
                .map((item) => item.trim())
                .filter((item) => item !== '');
            const positiveKeywords = ['clear', 'strong', 'trust', 'credible', 'improved', 'optimized', 'effective', 'consistent', 'readable', 'conversion'];
            const riskKeywords = ['weak', 'missing', 'poor', 'confusing', 'slow', 'outdated', 'issue', 'risk', 'problem', 'drop-off', 'friction'];

            const positive = sentences.filter((sentence) => positiveKeywords.some((keyword) => sentence.toLowerCase().includes(keyword))).slice(0, 4);
            const risk = sentences.filter((sentence) => riskKeywords.some((keyword) => sentence.toLowerCase().includes(keyword))).slice(0, 4);

            return {
                sentenceCount: sentences.length,
                positive,
                risk,
                keywordHits: {
                    positive: positiveKeywords.filter((keyword) => normalized.includes(keyword)).length,
                    risk: riskKeywords.filter((keyword) => normalized.includes(keyword)).length,
                },
            };
        }

        function calculateFindingScore(analysis) {
            const base = 40;
            const depthBonus = Math.min(25, analysis.sentenceCount * 3);
            const positiveBonus = Math.min(20, analysis.keywordHits.positive * 4);
            const riskPenalty = Math.min(20, analysis.keywordHits.risk * 2);

            return Math.max(20, Math.min(95, base + depthBonus + positiveBonus - riskPenalty));
        }

        function buildFollowUpPrompts(payload, analysis) {
            const prompts = [];
            const projectName = String(payload.project_name ?? payload.business_name ?? 'this project');

            if (analysis.risk.length > 0) {
                prompts.push(`Prioritize the top 3 conversion risks for ${projectName} and provide section-level fixes with expected impact.`);
            }
            if (Array.isArray(payload.key_pages) && payload.key_pages.length > 0) {
                prompts.push(`Map findings to each key page and specify the highest-leverage UX change for each page.`);
            }
            prompts.push(`Rewrite the audit findings for ${projectName} into a client-facing action plan with quick wins (7 days) and strategic fixes (30 days).`);
            prompts.push('Propose A/B test ideas for CTA hierarchy, trust placement, and objection-handling copy based on the audit.');

            return prompts.slice(0, 4);
        }

        function renderList(container, values, emptyMessage) {
            if (!Array.isArray(values) || values.length === 0) {
                container.innerHTML = `<li class="text-zinc-500">${escapeHtml(emptyMessage)}</li>`;
                return;
            }

            container.innerHTML = values
                .map((value) => `<li class="leading-relaxed">- ${escapeHtml(value)}</li>`)
                .join('');
        }

        function escapeHtml(value) {
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function buildWebDevelopmentPrompt(sourcePayload, briefPayload) {
            const nowIso = new Date().toISOString();
            const projectName = String(
                briefPayload.project_name
                ?? sourcePayload.business_name
                ?? 'Client Website Project'
            ).trim();
            const keyPages = Array.isArray(briefPayload.key_pages)
                ? briefPayload.key_pages
                : [];
            const aiFeatures = Array.isArray(briefPayload.ai_features_recommended)
                ? briefPayload.ai_features_recommended
                : [];

            const serializedSourcePayload = JSON.stringify(sourcePayload, null, 2);
            const serializedBriefPayload = JSON.stringify(briefPayload, null, 2);

            return [
                'You are a senior full-stack web design and development team executing a single-pass production build.',
                '',
                `Project: ${projectName}`,
                `Prompt generated at: ${nowIso}`,
                '',
                'Objective:',
                'Create a complete, modern, conversion-focused client website in one pass using the full context below.',
                'The output should be implementation-ready and should not require follow-up clarifications.',
                '',
                'Build requirements:',
                '- Design and build all required pages, sections, reusable components, and responsive layouts.',
                '- Produce persuasive conversion-focused copy using provided business context and goals.',
                '- Define visual direction: typography, spacing scale, color system, iconography, and UI component states.',
                '- Include accessibility-first UX (semantic structure, keyboard support, aria labels, color contrast, alt text).',
                '- Include SEO fundamentals (titles, meta descriptions, Open Graph tags, structured headings, clean internal linking).',
                '- Include technical quality foundations (form validation, error states, loading states, and analytics event hooks).',
                '- Use placeholders only where real data/assets are missing, and clearly label every placeholder.',
                '- Preserve brand tone, avoid generic filler copy, and prioritize clarity and trust signals.',
                '',
                'Deliverables expected in your response:',
                '1) Site architecture and navigation map.',
                '2) Page-by-page wireframe-level content outline.',
                '3) Complete page copy drafts (hero, benefits, proof, FAQs, CTAs, contact flows).',
                '4) Design system specification (colors, type styles, spacing, buttons, cards, forms, badges).',
                '5) Component inventory and reuse plan.',
                '6) Asset plan (logos, photography style, icons, illustrations, testimonial assets, trust badges).',
                '7) Technical implementation plan with concrete stack/file structure assumptions.',
                '8) QA checklist for responsiveness, accessibility, and conversion readiness.',
                '',
                'Execution notes:',
                '- If key information is missing, infer from business context and state assumptions inline.',
                '- Ensure each key page has a primary conversion goal and at least one supporting CTA.',
                '- Include objection-handling copy and trust-building elements throughout the journey.',
                '- Keep messaging consistent from hero to final CTA.',
                '',
                'Primary business context (raw intake payload):',
                serializedSourcePayload,
                '',
                'Generated brief data (authoritative strategy context):',
                serializedBriefPayload,
                '',
                'Important extracted references:',
                `- Project name: ${projectName || 'Not provided'}`,
                `- Primary goals: ${String(briefPayload.primary_goals ?? 'Not provided')}`,
                `- Target audience: ${String(briefPayload.target_audience ?? 'Not provided')}`,
                `- Suggested package: ${String(briefPayload.suggested_package ?? 'Not provided')}`,
                `- Timeline estimate: ${String(briefPayload.timeline_estimate ?? 'Not provided')}`,
                `- Branding notes: ${String(briefPayload.branding_notes ?? 'Not provided')}`,
                `- Technical requirements: ${String(briefPayload.technical_requirements ?? 'Not provided')}`,
                `- Existing website audit: ${String(briefPayload.existing_website_audit ?? 'Not provided')}`,
                `- Key pages: ${keyPages.length > 0 ? keyPages.join(' | ') : 'Not provided'}`,
                `- AI features recommended: ${aiFeatures.length > 0 ? aiFeatures.join(' | ') : 'Not provided'}`,
                '',
                'Now deliver the complete one-shot build specification and implementation-ready website output.',
            ].join('\n');
        }

        async function pushBriefToNotion(briefPayload) {
            notionMeta.textContent = 'Creating Notion project page...';
            notionBody.textContent = '';

            try {
                const response = await fetch('/api/notion-create-project-page', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({
                        brief_payload: briefPayload,
                    }),
                });

                const bodyText = await response.text();
                let parsed = bodyText;

                try {
                    parsed = JSON.parse(bodyText);
                } catch (_) {
                    // Keep raw text if not JSON.
                }

                notionMeta.textContent = response.ok
                    ? 'Notion page created.'
                    : `Notion create failed (${response.status} ${response.statusText}).`;
                notionBody.textContent = typeof parsed === 'string'
                    ? parsed
                    : JSON.stringify(parsed, null, 2);
            } catch (error) {
                notionMeta.textContent = 'Notion create failed due to network error.';
                notionBody.textContent = String(error);
            }
        }
    </script>
@endsection
