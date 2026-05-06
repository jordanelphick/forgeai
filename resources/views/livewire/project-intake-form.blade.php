<div class="max-w-2xl mx-auto bg-zinc-900 p-8 rounded-3xl border border-zinc-800"
     x-data="{
        loadingStartedAt: 0,
        estimatedSeconds: 90,
        now: Math.floor(Date.now() / 1000),
        intervalId: null,
        runDurations: [],
        statusSteps: [
            { at: 0, label: 'Submission received and queued for analysis.' },
            { at: 6, label: 'Normalizing website URL and preparing retrieval request.' },
            { at: 14, label: 'Fetching website content and extracting readable text.' },
            { at: 28, label: 'Assessing UX, conversion flow, and trust signals.' },
            { at: 42, label: 'Checking technical and SEO quality indicators.' },
            { at: 58, label: 'Synthesizing audit findings and scoring categories.' },
            { at: 74, label: 'Finalizing brief response payload.' }
        ],
        get storageKey() {
            return 'fluxora:intakeReviewDurations';
        },
        startLoading() {
            this.loadingStartedAt = Math.floor(Date.now() / 1000);
            this.loadDurationHistory();
            this.estimatedSeconds = this.getAdaptiveEstimate();
            if (this.intervalId) {
                clearInterval(this.intervalId);
            }
            this.intervalId = setInterval(() => {
                this.now = Math.floor(Date.now() / 1000);
            }, 1000);
        },
        stopLoading() {
            if (this.loadingStartedAt) {
                const runSeconds = Math.max(1, this.now - this.loadingStartedAt);
                this.pushDurationHistory(runSeconds);
            }
            if (this.intervalId) {
                clearInterval(this.intervalId);
            }
            this.intervalId = null;
            this.loadingStartedAt = 0;
        },
        loadDurationHistory() {
            try {
                const raw = localStorage.getItem(this.storageKey);
                const parsed = raw ? JSON.parse(raw) : [];
                this.runDurations = Array.isArray(parsed)
                    ? parsed.filter((item) => Number.isFinite(item) && item > 0).slice(-8)
                    : [];
            } catch (_) {
                this.runDurations = [];
            }
        },
        pushDurationHistory(durationSeconds) {
            const next = [...this.runDurations, durationSeconds].slice(-8);
            this.runDurations = next;
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(next));
            } catch (_) {
                // Ignore storage failures.
            }
        },
        getAdaptiveEstimate() {
            if (!this.runDurations.length) {
                return 90;
            }
            const sorted = [...this.runDurations].sort((a, b) => a - b);
            const mid = Math.floor(sorted.length / 2);
            const median = sorted.length % 2 === 0
                ? Math.round((sorted[mid - 1] + sorted[mid]) / 2)
                : sorted[mid];
            return Math.max(45, Math.min(180, median + 8));
        },
        get elapsedSeconds() {
            if (!this.loadingStartedAt) {
                return 0;
            }
            return Math.max(0, this.now - this.loadingStartedAt);
        },
        get remainingSeconds() {
            return Math.max(0, this.estimatedSeconds - this.elapsedSeconds);
        },
        get progressPercent() {
            if (this.estimatedSeconds <= 0) {
                return 100;
            }
            return Math.min(100, Math.round((this.elapsedSeconds / this.estimatedSeconds) * 100));
        },
        get currentStatus() {
            let activeStep = this.statusSteps[0].label;
            for (const step of this.statusSteps) {
                if (this.elapsedSeconds >= step.at) {
                    activeStep = step.label;
                }
            }
            if (this.elapsedSeconds > this.estimatedSeconds) {
                return 'Final validation and response handoff in progress.';
            }
            return activeStep;
        },
        get statusTimeline() {
            return this.statusSteps.map((step) => ({
                ...step,
                done: this.elapsedSeconds >= step.at,
            }));
        }
     }"
>
    <h2 class="text-4xl font-heading font-bold text-white mb-2">Start Your Fluxora Project</h2>
    <p class="text-zinc-400 mb-8">Tell us about your goals and Fluxora will generate a precise, engineered project brief.</p>

    @if ($success)
        <div class="bg-emerald-900 border border-emerald-500 text-emerald-300 p-6 rounded-2xl mb-8">
            @if ($isReviewInProgress)
                <div
                    x-data="{
                        startedAt: {{ (int) ($reviewStartedAt ?? time()) }},
                        estimatedSeconds: {{ (int) $estimatedReviewSeconds }},
                        now: Math.floor(Date.now() / 1000),
                        intervalId: null,
                        get elapsedSeconds() {
                            return Math.max(0, this.now - this.startedAt);
                        },
                        get remainingSeconds() {
                            return Math.max(0, this.estimatedSeconds - this.elapsedSeconds);
                        },
                        get progressPercent() {
                            if (this.estimatedSeconds <= 0) {
                                return 100;
                            }

                            return Math.min(100, Math.round((this.elapsedSeconds / this.estimatedSeconds) * 100));
                        },
                        init() {
                            this.intervalId = setInterval(() => {
                                this.now = Math.floor(Date.now() / 1000);
                            }, 1000);
                        }
                    }"
                    x-init="init()"
                    x-on:livewire:navigating.window="clearInterval(intervalId)"
                >
                    <strong>Thank you!</strong><br>
                    Your request has been submitted. BriefAgent is now reviewing your website.<br><br>

                    <div class="text-sm text-emerald-100 mb-2">
                        Approximate time remaining:
                        <span class="font-semibold" x-text="`${remainingSeconds}s`"></span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-emerald-950/70 overflow-hidden mb-2">
                        <div class="h-full bg-emerald-400 transition-all duration-700"
                             :style="`width: ${progressPercent}%`"></div>
                    </div>
                    <div class="text-xs text-emerald-200/80">
                        We will display the audit findings automatically when ready.
                    </div>
                </div>
            @else
                <strong>Thank you!</strong><br>
                Your project brief has been generated successfully.<br><br>

                @if (!empty($briefResult['existing_website_audit']))
                    <div class="mt-4 rounded-xl border border-emerald-700 bg-emerald-950/40 p-4 text-sm text-emerald-200">
                        <div class="font-semibold text-emerald-100 mb-4">BriefAgent Website Review Report</div>

                        @if (!empty($this->reviewScores))
                            <div class="rounded-lg border border-emerald-800 bg-emerald-950/50 p-3 mb-4">
                                <div class="text-xs uppercase tracking-wide text-emerald-300/80 mb-1">Overall Score</div>
                                <div class="text-3xl font-bold text-emerald-100">{{ $this->reviewScores['overall'] }}/100</div>
                            </div>

                            <div class="space-y-3 mb-4">
                                @foreach($this->reviewScores['categories'] as $category)
                                    <div>
                                        <div class="flex items-center justify-between text-xs text-emerald-200 mb-1">
                                            <span>{{ $category['label'] }}</span>
                                            <span class="font-semibold">{{ $category['score'] }}/100</span>
                                        </div>
                                        <div class="w-full h-2 rounded-full bg-emerald-950/80 overflow-hidden">
                                            <div class="h-full bg-emerald-400 transition-all duration-500"
                                                 style="width: {{ $category['score'] }}%;"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="text-xs uppercase tracking-wide text-emerald-300/80 mb-2">Findings</div>
                        <p class="whitespace-pre-line leading-relaxed">{{ $briefResult['existing_website_audit'] }}</p>
                    </div>
                @endif
            @endif

            <button wire:click="newSubmission"
                    class="text-emerald-400 hover:text-emerald-300 underline font-medium">
                → Submit Another Project
            </button>
        </div>
    @endif

    @if ($error)
        <div class="bg-red-900 border border-red-500 text-red-300 p-4 rounded-2xl mb-8">
            {{ $error }}
        </div>
    @endif

    <div wire:loading wire:target="submit"
         x-data="{
            startedAt: Math.floor(Date.now() / 1000),
            now: Math.floor(Date.now() / 1000),
            estimatedSeconds: 90,
            intervalId: null,
            statusSteps: [
                'Submission received and queued for analysis.',
                'Normalizing website URL and preparing retrieval request.',
                'Fetching website content and extracting readable text.',
                'Assessing UX, conversion flow, and trust signals.',
                'Checking technical and SEO quality indicators.',
                'Synthesizing audit findings and scoring categories.',
                'Finalizing brief response payload.'
            ],
            init() {
                try {
                        const raw = localStorage.getItem('fluxora:intakeReviewDurations');
                    const parsed = raw ? JSON.parse(raw) : [];
                    if (Array.isArray(parsed) && parsed.length > 0) {
                        const sorted = [...parsed].filter((item) => Number.isFinite(item) && item > 0).sort((a, b) => a - b);
                        if (sorted.length > 0) {
                            const mid = Math.floor(sorted.length / 2);
                            const median = sorted.length % 2 === 0
                                ? Math.round((sorted[mid - 1] + sorted[mid]) / 2)
                                : sorted[mid];
                            this.estimatedSeconds = Math.max(45, Math.min(180, median + 8));
                        }
                    }
                } catch (_) {
                    this.estimatedSeconds = 90;
                }

                this.intervalId = setInterval(() => {
                    this.now = Math.floor(Date.now() / 1000);
                }, 1000);
            },
            get elapsedSeconds() {
                return Math.max(0, this.now - this.startedAt);
            },
            get remainingSeconds() {
                return Math.max(0, this.estimatedSeconds - this.elapsedSeconds);
            },
            get progressPercent() {
                if (this.estimatedSeconds <= 0) {
                    return 100;
                }
                return Math.min(100, Math.round((this.elapsedSeconds / this.estimatedSeconds) * 100));
            },
            get currentStatus() {
                const stepIndex = Math.min(
                    this.statusSteps.length - 1,
                    Math.floor(this.elapsedSeconds / 10)
                );
                if (this.elapsedSeconds > this.estimatedSeconds) {
                    return 'Final validation and response handoff in progress.';
                }
                return this.statusSteps[stepIndex];
            }
         }"
         x-init="init()"
         x-on:livewire:navigating.window="if (intervalId) { clearInterval(intervalId) }"
         class="bg-emerald-900 border border-emerald-500 text-emerald-300 p-6 rounded-2xl mb-8">
        <strong>Thank you!</strong><br>
        Your request has been submitted. BriefAgent is reviewing your website now.<br><br>

        <div class="text-sm text-emerald-100 mb-2">
            Approximate time remaining:
            <span class="font-semibold" x-text="`${remainingSeconds}s`"></span>
        </div>
        <div class="w-full h-2 rounded-full bg-emerald-950/70 overflow-hidden mb-2">
            <div class="h-full bg-emerald-400 transition-all duration-700"
                 :style="`width: ${progressPercent}%`"></div>
        </div>
        <div class="text-xs text-emerald-200/80 mb-3">
            Audit findings will display automatically when ready.
        </div>

        <div class="rounded-lg border border-emerald-800 bg-emerald-950/50 p-3">
            <style>
                @keyframes agentShimmer {
                    0% { background-position: 200% 0; }
                    100% { background-position: -200% 0; }
                }
                .agent-shimmer-text {
                    background: linear-gradient(110deg, rgba(167, 243, 208, 0.55) 18%, rgba(236, 253, 245, 0.85) 50%, rgba(167, 243, 208, 0.55) 82%);
                    background-size: 180% 100%;
                    -webkit-background-clip: text;
                    background-clip: text;
                    color: transparent;
                    animation: agentShimmer 3.2s ease-in-out infinite;
                }
            </style>
            <div class="text-xs uppercase tracking-wide text-emerald-300/80 mb-2">Current Agent Activity</div>
            <div class="text-sm font-medium leading-relaxed agent-shimmer-text" x-text="currentStatus"></div>
        </div>
    </div>

    <form wire:submit="submit" x-on:submit="startLoading()" class="space-y-6">
        <div class="space-y-2">
            <div class="flex items-center justify-between text-xs text-zinc-400">
                <span>Step {{ $currentStep }} of 5</span>
                <span>{{ $this->progressPercent }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-zinc-800 overflow-hidden">
                <div class="h-full bg-flux-gradient transition-all duration-300" style="width: {{ $this->progressPercent }}%"></div>
            </div>
        </div>

        @if ($currentStep === 1)
            <div class="bg-zinc-800/70 border border-flux-teal/40 rounded-xl p-5">
                <p class="text-xs uppercase tracking-[0.12em] text-flux-teal font-semibold mb-2">Required Pricing Model</p>
                <p class="text-sm text-zinc-200">All new clients start on the unified smooth monthly decreasing plan (Price(month) = 59 + 160 x (0.94)^(month-1)).</p>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-zinc-300 mb-2">Selected Pricing Model</label>
                    <input type="text" wire:model="selected_plan" value="Unified Smooth Decreasing Plan" readonly class="w-full bg-zinc-900 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    @error('selected_plan') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-start gap-3 mt-4 text-sm text-zinc-300">
                    <input type="checkbox" wire:model="unified_plan_acknowledged" class="mt-1 rounded border-zinc-600 bg-zinc-900 text-flux-teal focus:ring-flux-teal">
                    <span>I understand all new clients start on the unified smooth decreasing plan, with a minimum 6-month commitment and then cancel anytime with 30 days notice.</span>
                </label>
                @error('unified_plan_acknowledged') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Business Name <span class="text-red-500">*</span></label>
                <input type="text" wire:model="business_name" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white" required>
                @error('business_name') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Email Address <span class="text-red-500">*</span></label>
                <input type="email" wire:model="client_email" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white" required>
                @error('client_email') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Current Website (optional)</label>
                <input type="text" wire:model="website_url" inputmode="url" autocomplete="url" placeholder="example.com" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                @error('website_url') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>
        @endif

        @if ($currentStep === 2)
            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Industry / Niche</label>
                <select wire:model="industry" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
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
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Target Audience</label>
                <select wire:model="target_audience" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select target audience</option>
                    <option value="B2B decision-makers evaluating providers">B2B decision-makers evaluating providers</option>
                    <option value="High-intent local customers comparing options">High-intent local customers comparing options</option>
                    <option value="Premium buyers seeking trust and quality">Premium buyers seeking trust and quality</option>
                    <option value="Price-sensitive buyers needing clear value comparison">Price-sensitive buyers needing clear value comparison</option>
                    <option value="Returning customers needing faster repeat actions">Returning customers needing faster repeat actions</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Current Challenges</label>
                <select wire:model="current_challenges" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select current challenge</option>
                    <option value="Low website conversion rate despite steady traffic">Low website conversion rate despite steady traffic</option>
                    <option value="Weak trust signals and credibility presentation">Weak trust signals and credibility presentation</option>
                    <option value="Unclear offer positioning and value communication">Unclear offer positioning and value communication</option>
                    <option value="Poor mobile UX causing drop-off">Poor mobile UX causing drop-off</option>
                    <option value="Confusing navigation and user journey">Confusing navigation and user journey</option>
                </select>
            </div>
        @endif

        @if ($currentStep === 3)
            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Main Business Goals <span class="text-red-500">*</span></label>
                <select wire:model="main_business_goals" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select main business goal</option>
                    <option value="Increase qualified inbound leads and improve close rate">Increase qualified inbound leads and improve close rate</option>
                    <option value="Grow online bookings and appointment volume">Grow online bookings and appointment volume</option>
                    <option value="Increase online sales and average order value">Increase online sales and average order value</option>
                    <option value="Strengthen brand authority and trust in market">Strengthen brand authority and trust in market</option>
                    <option value="Reduce drop-off and improve conversion efficiency">Reduce drop-off and improve conversion efficiency</option>
                </select>
                @error('main_business_goals') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Primary Conversion Goals <span class="text-red-500">*</span></label>
                <select wire:model="primary_conversion_goals" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select conversion goal</option>
                    <option value="Increase contact form submissions from high-intent users">Increase contact form submissions from high-intent users</option>
                    <option value="Increase consultation or booking completions">Increase consultation or booking completions</option>
                    <option value="Increase call clicks and direct enquiries">Increase call clicks and direct enquiries</option>
                    <option value="Improve checkout completion rate">Improve checkout completion rate</option>
                    <option value="Increase qualified lead capture from key landing pages">Increase qualified lead capture from key landing pages</option>
                </select>
                @error('primary_conversion_goals') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Brand Positioning <span class="text-red-500">*</span></label>
                <select wire:model="brand_positioning" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select brand positioning</option>
                    <option value="Premium and high-trust market leader">Premium and high-trust market leader</option>
                    <option value="Modern and approachable expert">Modern and approachable expert</option>
                    <option value="Value-driven and practical choice">Value-driven and practical choice</option>
                    <option value="Innovative and forward-looking brand">Innovative and forward-looking brand</option>
                    <option value="Boutique and highly personalized service">Boutique and highly personalized service</option>
                </select>
                @error('brand_positioning') <p class="text-red-400 text-sm mt-2">{{ $message }}</p> @enderror
            </div>
        @endif

        @if ($currentStep === 4)
            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Preferred Aesthetic</label>
                <select wire:model="preferred_aesthetic" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select preferred aesthetic</option>
                    <option value="Minimal and clean">Minimal and clean</option>
                    <option value="Bold and high-contrast">Bold and high-contrast</option>
                    <option value="Elegant and premium">Elegant and premium</option>
                    <option value="Warm and approachable">Warm and approachable</option>
                    <option value="Modern editorial">Modern editorial</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Must-Have Elements</label>
                <select wire:model="must_have_elements" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select must-have element set</option>
                    <option value="Hero CTA, trust badges, testimonials, FAQ, contact form">Hero CTA, trust badges, testimonials, FAQ, contact form</option>
                    <option value="Pricing table, comparison blocks, social proof, sticky CTA">Pricing table, comparison blocks, social proof, sticky CTA</option>
                    <option value="Portfolio/gallery, case studies, enquiry CTA, reviews">Portfolio/gallery, case studies, enquiry CTA, reviews</option>
                    <option value="Service cards, process timeline, objections FAQ, lead form">Service cards, process timeline, objections FAQ, lead form</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Things to Avoid</label>
                <select wire:model="things_to_avoid" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select what to avoid</option>
                    <option value="Visual clutter and inconsistent spacing">Visual clutter and inconsistent spacing</option>
                    <option value="Generic stock-heavy design language">Generic stock-heavy design language</option>
                    <option value="Weak CTA hierarchy and unclear user flow">Weak CTA hierarchy and unclear user flow</option>
                    <option value="Overly corporate tone lacking personality">Overly corporate tone lacking personality</option>
                    <option value="Dark patterns or aggressive conversion tactics">Dark patterns or aggressive conversion tactics</option>
                </select>
            </div>
        @endif

        @if ($currentStep === 5)
            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Existing Brand Guidelines or Assets (optional)</label>
                <select wire:model="brand_guidelines_assets" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select guideline availability</option>
                    <option value="Full brand guidelines and asset library available">Full brand guidelines and asset library available</option>
                    <option value="Partial guidelines available (logo/colors only)">Partial guidelines available (logo/colors only)</option>
                    <option value="No formal guidelines; need direction from scratch">No formal guidelines; need direction from scratch</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium text-zinc-400 mb-2">Competitor Websites You Like/Dislike (optional)</label>
                <select wire:model="competitor_references" class="w-full bg-zinc-800 border border-zinc-700 rounded-xl px-5 py-4 text-white">
                    <option value="">Select competitor reference profile</option>
                    <option value="Clear examples available for both like and dislike references">Clear examples available for both like and dislike references</option>
                    <option value="Only positive references available">Only positive references available</option>
                    <option value="Only negative references available">Only negative references available</option>
                    <option value="No competitor references available">No competitor references available</option>
                </select>
            </div>
        @endif

        <div class="flex items-center gap-3">
            @if ($currentStep > 1)
                <button type="button" wire:click="previousStep"
                        class="w-1/2 bg-zinc-800 hover:bg-zinc-700 text-zinc-200 font-semibold py-4 rounded-2xl transition">
                    ← Previous
                </button>
            @endif

            @if ($currentStep < 5)
                <button type="button" wire:click="nextStep"
                        class="{{ $currentStep > 1 ? 'w-1/2' : 'w-full' }} bg-flux-gradient hover:opacity-90 text-black font-semibold py-4 rounded-2xl transition">
                    Next →
                </button>
            @else
                <button type="submit"
                        class="{{ $currentStep > 1 ? 'w-1/2' : 'w-full' }} bg-flux-gradient hover:opacity-90 text-black font-semibold py-4 rounded-2xl transition">
                    Generate My Project Brief →
                </button>
            @endif
        </div>
    </form>
</div>
