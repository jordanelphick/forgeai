@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0A0A0A] py-12">
        <div class="max-w-5xl mx-auto px-6 space-y-6">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold">Design Prompts Tester</h1>
                    <p class="text-zinc-400 mt-2">Use this page to test Stage 2 prompt generation without n8n.</p>
                </div>
                <a href="/" class="text-cyan-400 hover:text-cyan-300 text-sm">Back to home</a>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">Enhanced Intake Wizard</h2>
                        <p class="text-sm text-zinc-400 mt-1">
                            Complete 5 steps to generate a strategic design prompt payload.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            id="resume-draft"
                            type="button"
                            class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg"
                        >
                            Resume Draft
                        </button>
                        <button
                            id="clear-draft"
                            type="button"
                            class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg"
                        >
                            Clear Draft
                        </button>
                    </div>
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-zinc-400">
                        <span id="step-label">Step 1 of 5</span>
                        <span id="step-percent">20%</span>
                    </div>
                    <div class="w-full bg-zinc-950 border border-zinc-800 rounded-full h-2">
                        <div id="step-progress" class="bg-cyan-400 h-2 rounded-full transition-all duration-200" style="width:20%"></div>
                    </div>
                </div>

                <div class="grid md:grid-cols-2 gap-4" data-step="1">
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Business Name *</span>
                        <input id="business-name" type="text" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100" placeholder="White Barn Pokolbin">
                    </label>
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Email Address *</span>
                        <input id="email-address" type="email" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100" placeholder="bookings@whitebarn.com.au">
                    </label>
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Current Website (optional)</span>
                        <input id="current-website" type="url" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100" placeholder="https://example.com">
                    </label>
                </div>

                <div class="grid md:grid-cols-2 gap-4 hidden" data-step="2">
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Industry / Niche</span>
                        <select id="industry-niche" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select an industry</option>
                            <option value="Professional Services">Professional Services</option>
                            <option value="Healthcare">Healthcare</option>
                            <option value="Ecommerce Retail">Ecommerce Retail</option>
                            <option value="Wedding & Events">Wedding & Events</option>
                            <option value="Legal Services">Legal Services</option>
                            <option value="Construction">Construction</option>
                            <option value="Hospitality & Tourism">Hospitality & Tourism</option>
                            <option value="Education">Education</option>
                            <option value="SaaS / Technology">SaaS / Technology</option>
                            <option value="Other">Other</option>
                        </select>
                    </label>
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Target Audience</span>
                        <select id="target-audience" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select target audience</option>
                            <option value="B2B decision-makers evaluating providers">B2B decision-makers evaluating providers</option>
                            <option value="High-intent local customers comparing options">High-intent local customers comparing options</option>
                            <option value="Premium buyers seeking trust and quality">Premium buyers seeking trust and quality</option>
                            <option value="Price-sensitive buyers needing clear value comparison">Price-sensitive buyers needing clear value comparison</option>
                            <option value="Returning customers needing faster repeat actions">Returning customers needing faster repeat actions</option>
                        </select>
                    </label>
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Current Challenges</span>
                        <select id="current-challenges" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select current challenge</option>
                            <option value="Low website conversion rate despite steady traffic">Low website conversion rate despite steady traffic</option>
                            <option value="Weak trust signals and credibility presentation">Weak trust signals and credibility presentation</option>
                            <option value="Unclear offer positioning and value communication">Unclear offer positioning and value communication</option>
                            <option value="Poor mobile UX causing drop-off">Poor mobile UX causing drop-off</option>
                            <option value="Confusing navigation and user journey">Confusing navigation and user journey</option>
                        </select>
                    </label>
                </div>

                <div class="grid md:grid-cols-2 gap-4 hidden" data-step="3">
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Main Business Goals</span>
                        <select id="business-goals" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select main business goal</option>
                            <option value="Increase qualified inbound leads and improve close rate">Increase qualified inbound leads and improve close rate</option>
                            <option value="Grow online bookings and appointment volume">Grow online bookings and appointment volume</option>
                            <option value="Increase online sales and average order value">Increase online sales and average order value</option>
                            <option value="Strengthen brand authority and trust in market">Strengthen brand authority and trust in market</option>
                            <option value="Reduce drop-off and improve conversion efficiency">Reduce drop-off and improve conversion efficiency</option>
                        </select>
                    </label>
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Primary Conversion Goals</span>
                        <select id="conversion-goals" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select conversion goal</option>
                            <option value="Increase contact form submissions from high-intent users">Increase contact form submissions from high-intent users</option>
                            <option value="Increase consultation or booking completions">Increase consultation or booking completions</option>
                            <option value="Increase call clicks and direct enquiries">Increase call clicks and direct enquiries</option>
                            <option value="Improve checkout completion rate">Improve checkout completion rate</option>
                            <option value="Increase qualified lead capture from key landing pages">Increase qualified lead capture from key landing pages</option>
                        </select>
                    </label>
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Brand Positioning</span>
                        <select id="brand-positioning" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select brand positioning</option>
                            <option value="Premium and high-trust market leader">Premium and high-trust market leader</option>
                            <option value="Modern and approachable expert">Modern and approachable expert</option>
                            <option value="Value-driven and practical choice">Value-driven and practical choice</option>
                            <option value="Innovative and forward-looking brand">Innovative and forward-looking brand</option>
                            <option value="Boutique and highly personalized service">Boutique and highly personalized service</option>
                        </select>
                    </label>
                </div>

                <div class="grid md:grid-cols-2 gap-4 hidden" data-step="4">
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Preferred Aesthetic</span>
                        <select id="preferred-aesthetic" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select preferred aesthetic</option>
                            <option value="Minimal and clean">Minimal and clean</option>
                            <option value="Bold and high-contrast">Bold and high-contrast</option>
                            <option value="Elegant and premium">Elegant and premium</option>
                            <option value="Warm and approachable">Warm and approachable</option>
                            <option value="Modern editorial">Modern editorial</option>
                        </select>
                    </label>
                    <label class="space-y-2">
                        <span class="block text-sm text-zinc-300">Must-Have Elements</span>
                        <select id="must-have-elements" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select must-have element set</option>
                            <option value="Hero CTA, trust badges, testimonials, FAQ, contact form">Hero CTA, trust badges, testimonials, FAQ, contact form</option>
                            <option value="Pricing table, comparison blocks, social proof, sticky CTA">Pricing table, comparison blocks, social proof, sticky CTA</option>
                            <option value="Portfolio/gallery, case studies, enquiry CTA, reviews">Portfolio/gallery, case studies, enquiry CTA, reviews</option>
                            <option value="Service cards, process timeline, objections FAQ, lead form">Service cards, process timeline, objections FAQ, lead form</option>
                        </select>
                    </label>
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Things to Avoid</span>
                        <select id="things-to-avoid" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select what to avoid</option>
                            <option value="Visual clutter and inconsistent spacing">Visual clutter and inconsistent spacing</option>
                            <option value="Generic stock-heavy design language">Generic stock-heavy design language</option>
                            <option value="Weak CTA hierarchy and unclear user flow">Weak CTA hierarchy and unclear user flow</option>
                            <option value="Overly corporate tone lacking personality">Overly corporate tone lacking personality</option>
                            <option value="Dark patterns or aggressive conversion tactics">Dark patterns or aggressive conversion tactics</option>
                        </select>
                    </label>
                </div>

                <div class="grid md:grid-cols-2 gap-4 hidden" data-step="5">
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Existing Brand Guidelines or Assets (optional)</span>
                        <select id="brand-guidelines" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select guideline availability</option>
                            <option value="Full brand guidelines and asset library available">Full brand guidelines and asset library available</option>
                            <option value="Partial guidelines available (logo/colors only)">Partial guidelines available (logo/colors only)</option>
                            <option value="No formal guidelines; need direction from scratch">No formal guidelines; need direction from scratch</option>
                        </select>
                    </label>
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Competitor Websites You Like/Dislike (optional)</span>
                        <select id="competitor-references" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100">
                            <option value="">Select competitor reference profile</option>
                            <option value="Clear examples available for both like and dislike references">Clear examples available for both like and dislike references</option>
                            <option value="Only positive references available">Only positive references available</option>
                            <option value="Only negative references available">Only negative references available</option>
                            <option value="No competitor references available">No competitor references available</option>
                        </select>
                    </label>
                    <label class="space-y-2 md:col-span-2">
                        <span class="block text-sm text-zinc-300">Project/Page ID (optional)</span>
                        <input id="project-page-id" type="text" class="w-full bg-zinc-950 border border-zinc-700 rounded-xl p-3 text-sm text-zinc-100" placeholder="1f0ee8313fea80be90ccc01f3daecf4d">
                    </label>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <p id="wizard-validation" class="text-sm text-red-300"></p>
                    <div class="flex items-center gap-2">
                        <button
                            id="prev-step"
                            type="button"
                            class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg"
                        >
                            Previous
                        </button>
                        <button
                            id="next-step"
                            type="button"
                            class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg"
                        >
                            Next
                        </button>
                    </div>
                </div>

                <details class="bg-zinc-950 border border-zinc-800 rounded-xl p-3">
                    <summary class="cursor-pointer text-sm text-zinc-300">Advanced: preview generated API payload JSON</summary>
                    <textarea id="payload-preview" readonly class="mt-3 w-full min-h-[220px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 font-mono"></textarea>
                </details>

                <div class="flex items-center gap-3">
                    <button
                        id="run-test"
                        type="button"
                        class="bg-cyan-400 hover:bg-cyan-300 text-black font-semibold px-5 py-2.5 rounded-xl"
                    >
                        Run /api/generate-design-prompts test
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
                    <h2 class="text-lg font-semibold mb-3">Expected response keys</h2>
                    <p class="text-sm text-zinc-400">
                        stage, stage_id, project_name, status, source_page_id, prompt_bundle, deliverables, next_action
                    </p>
                </div>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-3">Response body</h2>
                <pre id="response-body" class="w-full min-h-[280px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 overflow-auto">Run a test to see the response.</pre>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <h2 class="text-lg font-semibold mb-3">Notion Write-Back Verification</h2>
                <p id="notion-writeback-meta" class="text-sm text-zinc-400 mb-4">
                    Run a test to verify if values were written to Notion.
                </p>
                <pre id="notion-writeback-body" class="w-full min-h-[180px] bg-zinc-950 border border-zinc-700 rounded-xl p-4 text-sm text-zinc-100 overflow-auto">No verification run yet.</pre>
            </div>

            <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-semibold">Previous Stage 2 Records</h2>
                    <button
                        id="refresh-history"
                        type="button"
                        class="bg-zinc-800 hover:bg-zinc-700 text-zinc-200 text-sm font-semibold px-3 py-1.5 rounded-lg"
                    >
                        Refresh
                    </button>
                </div>
                <p id="history-meta" class="text-sm text-zinc-400 mb-4">Loading history...</p>
                <div class="overflow-auto border border-zinc-800 rounded-xl">
                    <table class="w-full text-sm">
                        <thead class="bg-zinc-950 text-zinc-400">
                            <tr>
                                <th class="text-left px-4 py-3">Project</th>
                                <th class="text-left px-4 py-3">Status</th>
                                <th class="text-left px-4 py-3">Version</th>
                                <th class="text-left px-4 py-3">Stage ID</th>
                                <th class="text-left px-4 py-3">Created</th>
                            </tr>
                        </thead>
                        <tbody id="history-body" class="divide-y divide-zinc-800 bg-zinc-900">
                            <tr>
                                <td colspan="5" class="px-4 py-4 text-zinc-400">Loading...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
        const runButton = document.getElementById('run-test');
        const payloadPreview = document.getElementById('payload-preview');
        const stateLabel = document.getElementById('state');
        const statusField = document.getElementById('http-status');
        const durationField = document.getElementById('http-duration');
        const responseBody = document.getElementById('response-body');
        const refreshHistoryButton = document.getElementById('refresh-history');
        const historyMeta = document.getElementById('history-meta');
        const historyBody = document.getElementById('history-body');
        const notionWritebackMeta = document.getElementById('notion-writeback-meta');
        const notionWritebackBody = document.getElementById('notion-writeback-body');
        const stepViews = Array.from(document.querySelectorAll('[data-step]'));
        const stepLabel = document.getElementById('step-label');
        const stepPercent = document.getElementById('step-percent');
        const stepProgress = document.getElementById('step-progress');
        const previousStepButton = document.getElementById('prev-step');
        const nextStepButton = document.getElementById('next-step');
        const wizardValidation = document.getElementById('wizard-validation');
        const resumeDraftButton = document.getElementById('resume-draft');
        const clearDraftButton = document.getElementById('clear-draft');

        const FORM_DRAFT_KEY = 'forgeai_design_prompts_intake_draft_v1';
        const TOTAL_STEPS = 5;
        let currentStep = 1;

        const formFields = {
            businessName: document.getElementById('business-name'),
            emailAddress: document.getElementById('email-address'),
            currentWebsite: document.getElementById('current-website'),
            industryNiche: document.getElementById('industry-niche'),
            targetAudience: document.getElementById('target-audience'),
            currentChallenges: document.getElementById('current-challenges'),
            businessGoals: document.getElementById('business-goals'),
            conversionGoals: document.getElementById('conversion-goals'),
            brandPositioning: document.getElementById('brand-positioning'),
            preferredAesthetic: document.getElementById('preferred-aesthetic'),
            mustHaveElements: document.getElementById('must-have-elements'),
            thingsToAvoid: document.getElementById('things-to-avoid'),
            brandGuidelines: document.getElementById('brand-guidelines'),
            competitorReferences: document.getElementById('competitor-references'),
            projectPageId: document.getElementById('project-page-id'),
        };

        initializeWizard();

        runButton.addEventListener('click', async () => {
            stateLabel.textContent = 'Running...';
            statusField.textContent = '-';
            durationField.textContent = '-';
            responseBody.textContent = '';

            const validationMessage = validateWizard(true);
            if (validationMessage) {
                stateLabel.textContent = 'Complete required fields';
                wizardValidation.textContent = validationMessage;
                responseBody.textContent = validationMessage;
                return;
            }

            const payload = buildPayloadFromWizard();
            const start = performance.now();

            try {
                const response = await fetch('/api/generate-design-prompts', {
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

                if (response.ok) {
                    await verifyNotionWriteback(parsed);
                    await loadHistory();
                }
            } catch (error) {
                const duration = Math.round(performance.now() - start);
                statusField.textContent = 'Network error';
                durationField.textContent = `${duration} ms`;
                responseBody.textContent = String(error);
                stateLabel.textContent = 'Request failed';
            }
        });

        previousStepButton.addEventListener('click', () => {
            wizardValidation.textContent = '';
            if (currentStep > 1) {
                currentStep -= 1;
                renderWizardStep();
            }
        });

        nextStepButton.addEventListener('click', () => {
            const validationMessage = validateWizard(false);
            wizardValidation.textContent = validationMessage;
            if (validationMessage !== '') {
                return;
            }
            if (currentStep < TOTAL_STEPS) {
                currentStep += 1;
                renderWizardStep();
            }
        });

        resumeDraftButton.addEventListener('click', () => {
            const restored = restoreDraft();
            wizardValidation.textContent = restored
                ? 'Draft restored.'
                : 'No saved draft found.';
        });

        clearDraftButton.addEventListener('click', () => {
            localStorage.removeItem(FORM_DRAFT_KEY);
            wizardValidation.textContent = 'Draft cleared.';
        });

        async function verifyNotionWriteback(parsedResponse) {
            const pageId = parsedResponse?.source_page_id;
            const writeback = parsedResponse?.notion_writeback ?? null;

            if (!pageId) {
                notionWritebackMeta.textContent = 'No source_page_id returned; cannot verify write-back.';
                notionWritebackBody.textContent = JSON.stringify({
                    notion_writeback: writeback,
                    note: 'source_page_id missing from response.',
                }, null, 2);
                return;
            }

            notionWritebackMeta.textContent = 'Checking Notion page values...';
            notionWritebackBody.textContent = '';

            try {
                const response = await fetch(`/api/notion-writeback-status?page_id=${encodeURIComponent(pageId)}`, {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    },
                });
                const data = await response.json();

                notionWritebackMeta.textContent = response.ok
                    ? 'Notion verification completed.'
                    : 'Notion verification failed.';
                notionWritebackBody.textContent = JSON.stringify({
                    endpoint_writeback_result: writeback,
                    notion_verification: data,
                }, null, 2);
            } catch (error) {
                notionWritebackMeta.textContent = 'Notion verification failed.';
                notionWritebackBody.textContent = JSON.stringify({
                    endpoint_writeback_result: writeback,
                    error: String(error),
                }, null, 2);
            }
        }

        async function loadHistory() {
            historyMeta.textContent = 'Loading history...';
            historyBody.innerHTML = `
                <tr>
                    <td colspan="5" class="px-4 py-4 text-zinc-400">Loading...</td>
                </tr>
            `;

            try {
                const response = await fetch('/api/design-prompts-history', {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                    },
                });
                const data = await response.json();

                if (!response.ok || !Array.isArray(data.records)) {
                    throw new Error('Unexpected history response');
                }

                historyMeta.textContent = `${data.count} record(s) found`;

                if (data.records.length === 0) {
                    historyBody.innerHTML = `
                        <tr>
                            <td colspan="5" class="px-4 py-4 text-zinc-400">No records yet. Run a test to create one.</td>
                        </tr>
                    `;
                    return;
                }

                historyBody.innerHTML = data.records.map((record) => `
                    <tr>
                        <td class="px-4 py-3 text-zinc-100">${escapeHtml(record.project_name ?? 'Untitled')}</td>
                        <td class="px-4 py-3 text-zinc-300">${escapeHtml(record.status ?? '-')}</td>
                        <td class="px-4 py-3 text-zinc-300">${escapeHtml(String(record.prompt_version ?? '-'))}</td>
                        <td class="px-4 py-3 text-zinc-300 font-mono text-xs">${escapeHtml(record.stage_id ?? '-')}</td>
                        <td class="px-4 py-3 text-zinc-300">${escapeHtml(formatDate(record.created_at))}</td>
                    </tr>
                `).join('');
            } catch (error) {
                historyMeta.textContent = 'Failed to load history';
                historyBody.innerHTML = `
                    <tr>
                        <td colspan="5" class="px-4 py-4 text-red-300">${escapeHtml(String(error))}</td>
                    </tr>
                `;
            }
        }

        function formatDate(value) {
            if (!value) {
                return '-';
            }
            const parsed = new Date(value);
            if (Number.isNaN(parsed.getTime())) {
                return value;
            }
            return parsed.toLocaleString();
        }

        function escapeHtml(value) {
            return String(value)
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function initializeWizard() {
            Object.values(formFields).forEach((field) => {
                const handleFieldChange = () => {
                    saveDraft();
                    refreshPayloadPreview();
                    wizardValidation.textContent = '';
                };
                field.addEventListener('input', handleFieldChange);
                field.addEventListener('change', handleFieldChange);
            });

            const restored = restoreDraft();
            if (!restored) {
                applyWizardDefaults();
            }

            renderWizardStep();
            refreshPayloadPreview();
        }

        function applyWizardDefaults() {
            formFields.businessName.value = 'White Barn Pokolbin';
            formFields.emailAddress.value = 'bookings@whitebarn.com.au';
            formFields.currentWebsite.value = '';
            formFields.industryNiche.value = 'Wedding & Events';
            formFields.targetAudience.value = 'Premium buyers seeking trust and quality';
            formFields.currentChallenges.value = 'Low website conversion rate despite steady traffic';
            formFields.businessGoals.value = 'Increase qualified inbound leads and improve close rate';
            formFields.conversionGoals.value = 'Increase consultation or booking completions';
            formFields.brandPositioning.value = 'Premium and high-trust market leader';
            formFields.preferredAesthetic.value = 'Elegant and premium';
            formFields.mustHaveElements.value = 'Hero CTA, trust badges, testimonials, FAQ, contact form';
            formFields.thingsToAvoid.value = 'Visual clutter and inconsistent spacing';
            formFields.brandGuidelines.value = '';
            formFields.competitorReferences.value = '';
            formFields.projectPageId.value = '1f0ee8313fea80be90ccc01f3daecf4d';
        }

        function renderWizardStep() {
            stepViews.forEach((stepView) => {
                const stepValue = Number(stepView.dataset.step);
                stepView.classList.toggle('hidden', stepValue !== currentStep);
            });

            const percent = Math.round((currentStep / TOTAL_STEPS) * 100);
            stepLabel.textContent = `Step ${currentStep} of ${TOTAL_STEPS}`;
            stepPercent.textContent = `${percent}%`;
            stepProgress.style.width = `${percent}%`;
            previousStepButton.disabled = currentStep === 1;
            previousStepButton.classList.toggle('opacity-50', currentStep === 1);
            nextStepButton.textContent = currentStep === TOTAL_STEPS ? 'Review Complete' : 'Next';
        }

        function validateWizard(requireAllRequired) {
            if (currentStep === 1 || requireAllRequired) {
                if (formFields.businessName.value.trim() === '') {
                    currentStep = 1;
                    renderWizardStep();
                    return 'Business Name is required.';
                }
                if (formFields.emailAddress.value.trim() === '') {
                    currentStep = 1;
                    renderWizardStep();
                    return 'Email Address is required.';
                }
            }

            const email = formFields.emailAddress.value.trim();
            if (email !== '' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                currentStep = 1;
                renderWizardStep();
                return 'Email Address must be valid.';
            }

            return '';
        }

        function saveDraft() {
            localStorage.setItem(FORM_DRAFT_KEY, JSON.stringify({
                currentStep,
                values: collectFormValues(),
            }));
        }

        function restoreDraft() {
            const raw = localStorage.getItem(FORM_DRAFT_KEY);
            if (!raw) {
                return false;
            }

            try {
                const draft = JSON.parse(raw);
                const values = draft?.values ?? {};
                Object.entries(formFields).forEach(([key, field]) => {
                    field.value = typeof values[key] === 'string' ? values[key] : '';
                });
                if (Number.isInteger(draft.currentStep) && draft.currentStep >= 1 && draft.currentStep <= TOTAL_STEPS) {
                    currentStep = draft.currentStep;
                }
                renderWizardStep();
                refreshPayloadPreview();
                return true;
            } catch (_) {
                return false;
            }
        }

        function collectFormValues() {
            return Object.fromEntries(Object.entries(formFields).map(([key, field]) => [key, field.value.trim()]));
        }

        function buildPayloadFromWizard() {
            const values = collectFormValues();
            const briefSummary = [
                `Business context: ${values.industryNiche || 'Not provided'}.`,
                `Target audience: ${values.targetAudience || 'Not provided'}.`,
                `Current challenges: ${values.currentChallenges || 'Not provided'}.`,
                `Main business goals: ${values.businessGoals || 'Not provided'}.`,
                `Primary conversion goals: ${values.conversionGoals || 'Not provided'}.`,
                `Brand positioning: ${values.brandPositioning || 'Not provided'}.`,
                `Preferred aesthetic: ${values.preferredAesthetic || 'Not provided'}.`,
                `Must-have elements: ${values.mustHaveElements || 'Not provided'}.`,
                `Things to avoid: ${values.thingsToAvoid || 'Not provided'}.`,
                `Brand guidelines/assets: ${values.brandGuidelines || 'Not provided'}.`,
                `Competitor references: ${values.competitorReferences || 'Not provided'}.`,
                values.currentWebsite ? `Current website: ${values.currentWebsite}.` : '',
            ].filter(Boolean).join(' ');

            return {
                data: {
                    id: values.projectPageId || crypto.randomUUID(),
                    properties: {
                        'Project Name': {
                            title: [{ text: { content: values.businessName } }],
                        },
                        'Status': {
                            select: { name: 'Design' },
                        },
                        'Brief': {
                            rich_text: [{ text: { content: briefSummary } }],
                        },
                        'Sitemap': {
                            rich_text: [{ text: { content: 'Home > Key Value Sections > Social Proof > Conversion CTA > FAQs > Contact' } }],
                        },
                        'Client': {
                            rich_text: [{ text: { content: values.emailAddress } }],
                        },
                    },
                },
            };
        }

        function refreshPayloadPreview() {
            payloadPreview.value = JSON.stringify(buildPayloadFromWizard(), null, 2);
        }

        refreshHistoryButton.addEventListener('click', loadHistory);
        loadHistory();
    </script>
@endsection
