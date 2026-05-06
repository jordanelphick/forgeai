@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0B0D12] text-white">
        <section class="border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="/" class="text-xl tracking-tight font-heading font-bold"><span class="flux-brand-mark">Fluxora</span></a>
                <nav class="hidden md:flex items-center gap-6 text-sm text-zinc-300 font-medium">
                    <a href="/" class="hover:text-white">Home</a>
                    <a href="{{ route('workflow') }}" class="hover:text-white">Process</a>
                    <a href="{{ route('pricing') }}" class="text-white">Pricing</a>
                    <a href="{{ route('contact') }}" class="hover:text-white">Contact</a>
                    <a href="/#intake" class="hover:text-white">Start Project</a>
                </nav>
            </div>
        </section>

        <section class="py-20 border-b border-white/10 bg-[radial-gradient(circle_at_top,_rgba(0,212,204,0.16),_transparent_56%)]">
            <div class="max-w-6xl mx-auto px-6">
                <p class="text-flux-teal font-semibold mb-4 uppercase tracking-[0.14em] text-xs">Fluxora Pricing</p>
                <h1 class="text-5xl md:text-6xl font-heading font-bold leading-tight tracking-tight max-w-5xl">
                    Design Once. Pay Less Forever.
                </h1>
                <p class="text-zinc-300 text-lg mt-6 max-w-4xl">
                    Fluxora uses a unified monthly subscription model for all new clients. Your service journey progresses through managed delivery stages while billing remains clear and predictable.
                </p>
                <p class="text-zinc-400 text-sm mt-5">
                    Billing starts on the unified launch subscription. Stage progression is managed in your client lifecycle plan.
                </p>
                <div class="mt-8 grid gap-3 md:grid-cols-3">
                    <div class="rounded-xl border border-cyan-400/30 bg-cyan-400/10 px-4 py-3">
                        <p class="text-xs uppercase tracking-wide text-cyan-300">Start Price</p>
                        <p class="text-xl font-semibold text-white">$219/mo</p>
                    </div>
                    <div class="rounded-xl border border-zinc-700 bg-zinc-900/70 px-4 py-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-400">Plan Model</p>
                        <p class="text-xl font-semibold text-white">Single Unified Plan</p>
                    </div>
                    <div class="rounded-xl border border-zinc-700 bg-zinc-900/70 px-4 py-3">
                        <p class="text-xs uppercase tracking-wide text-zinc-400">Lifecycle</p>
                        <p class="text-xl font-semibold text-white">Managed Monthly Progression</p>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-4">Core Offering (Unified Plan)</h2>
                <div class="grid gap-4 md:grid-cols-2 text-sm text-zinc-200 mt-8">
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Custom Website Design</h3>
                        <p>Fully custom, modern, conversion-focused design (Webflow or Framer). Mobile-first, fast-loading, SEO-ready. Unlimited revisions during Launch phase.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Premium Hosting</h3>
                        <p>Global CDN, SSL, daily backups, 99.99% uptime, DDoS protection.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Ongoing Maintenance</h3>
                        <p>Security updates, plugin/theme updates, and performance optimisation.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Monthly Content Updates</h3>
                        <p>Included text, image, and minor layout changes each month (volume varies by tier).</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">SEO Foundation</h3>
                        <p>On-page SEO, Google tools setup, and basic technical optimisation.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Analytics and Reporting</h3>
                        <p>Monthly performance reporting and traffic insights.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Support and Growth Tools</h3>
                        <p>Priority email/chat, quarterly strategy calls, forms, lead capture, basic A/B testing, and AI content/image assistant.</p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold text-white mb-2">Ownership</h3>
                        <p>Full source files and full website ownership from day one.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-4">Unified Monthly Plan (AUD, ex. GST)</h2>
                <p class="text-zinc-300 text-sm mt-4 max-w-3xl">
                    Every new client begins on one unified plan at $219/month. This is the active self-serve checkout plan used to start delivery.
                </p>
                <div class="grid gap-6 lg:grid-cols-[1.35fr_1fr] mt-8">
                    <article class="bg-gradient-to-b from-zinc-900 to-zinc-950 border border-flux-teal/50 rounded-2xl p-7 shadow-[0_0_0_1px_rgba(0,212,204,0.1),0_24px_60px_rgba(0,0,0,0.45)]">
                        <p class="text-flux-teal text-xs font-semibold mb-2 uppercase tracking-[0.12em]">Single Unified Plan</p>
                        <h3 class="text-2xl font-heading font-semibold">Design Once. Pay Less Forever.</h3>
                        <p class="text-4xl font-bold mt-4">$219<span class="text-zinc-400 text-base font-medium">/mo starting at Month 1</span></p>
                        <p class="text-zinc-300 text-sm mt-2">Single subscription starting point for all new clients.</p>
                        <p class="text-zinc-300 text-sm mt-1">Delivery stages and account progression are managed throughout your lifecycle plan.</p>
                        <ul class="mt-6 space-y-2 text-sm text-zinc-300">
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Full custom website design included (normally valued at $5,500-$8,500+)</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Highest support and update allowance in the early months</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Unified onboarding and delivery progression across all clients</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Managed stage advancement through workflow milestones and reviews</span></li>
                        </ul>
                        <a href="/#intake" class="inline-flex items-center mt-6 bg-flux-gradient hover:opacity-90 text-black text-sm font-semibold px-4 py-2.5 rounded-xl">
                            Start Unified Plan
                        </a>
                    </article>
                    <article class="bg-zinc-900/85 border border-zinc-800 rounded-2xl p-7">
                        <h3 class="text-xl font-heading font-semibold mb-4">Key Highlights</h3>
                        <ul class="space-y-3 text-sm text-zinc-300">
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Starting price: $219/month in Month 1</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Single active subscription path for client onboarding</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>No package switching required to begin</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Every new client starts on this plan</span></li>
                            <li class="flex gap-2"><span class="text-cyan-300">•</span><span>Stage progression is tracked through managed workflow controls</span></li>
                        </ul>
                        <div class="mt-6 rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3">
                            <p class="text-xs uppercase tracking-wide text-zinc-500">Checkout Flow</p>
                            <p class="text-sm text-zinc-200 mt-1">Self-serve Stripe subscription for unified launch onboarding.</p>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-4">Projected Price Reduction Over Time</h2>
                <p class="text-zinc-300 text-sm max-w-3xl">
                    The chart below visualizes the intended long-term reducing-price pathway for the unified model.
                    Current checkout starts at $219/month for all new clients.
                </p>
                <div class="mt-8 bg-zinc-900/70 border border-zinc-800 rounded-2xl p-5 md:p-7">
                    <svg viewBox="0 0 780 340" class="w-full h-auto" role="img" aria-labelledby="pricingTrendTitle pricingTrendDesc">
                        <title id="pricingTrendTitle">Fluxora projected pricing reduction over time</title>
                        <desc id="pricingTrendDesc">Projected long-term monthly pricing curve from 219 dollars at month 1 toward a 59 dollar floor.</desc>

                        <line x1="80" y1="40" x2="80" y2="280" stroke="#3F3F46" stroke-width="1" />
                        <line x1="80" y1="280" x2="740" y2="280" stroke="#3F3F46" stroke-width="1" />

                        <line x1="80" y1="70" x2="740" y2="70" stroke="#27272A" stroke-width="1" />
                        <line x1="80" y1="122" x2="740" y2="122" stroke="#27272A" stroke-width="1" />
                        <line x1="80" y1="174" x2="740" y2="174" stroke="#27272A" stroke-width="1" />
                        <line x1="80" y1="226" x2="740" y2="226" stroke="#27272A" stroke-width="1" />

                        <text x="42" y="74" fill="#A1A1AA" font-size="12">$219</text>
                        <text x="42" y="126" fill="#A1A1AA" font-size="12">$180</text>
                        <text x="42" y="178" fill="#A1A1AA" font-size="12">$140</text>
                        <text x="50" y="230" fill="#A1A1AA" font-size="12">$100</text>
                        <text x="50" y="282" fill="#A1A1AA" font-size="12">$59</text>

                        <polyline points="100.0,70.0 110.5,82.6 121.0,94.4 152.5,125.9 184.1,152.0 215.6,173.7 247.1,191.7 278.6,206.7 341.7,229.4 404.7,245.1 467.8,255.9 530.8,263.4 593.9,268.5 656.9,272.1 720.0,274.5" fill="none" stroke="#35E1D0" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" />

                        <circle cx="100" cy="70" r="6" fill="#35E1D0" />
                        <circle cx="215.6" cy="173.7" r="6" fill="#35E1D0" />
                        <circle cx="341.7" cy="229.4" r="6" fill="#35E1D0" />
                        <circle cx="720" cy="274.5" r="6" fill="#35E1D0" />

                        <text x="100" y="302" fill="#A1A1AA" font-size="12">Month 1</text>
                        <text x="192" y="302" fill="#A1A1AA" font-size="12">Month 12</text>
                        <text x="320" y="302" fill="#A1A1AA" font-size="12">Month 24</text>
                        <text x="602" y="302" fill="#A1A1AA" font-size="12">Month 50-60</text>
                        <text x="615" y="320" fill="#A1A1AA" font-size="12">Projected floor range</text>

                        <text x="116" y="56" fill="#E4E4E7" font-size="12">Start: $219/mo</text>
                        <text x="228" y="162" fill="#E4E4E7" font-size="12">Month 12: ~$140</text>
                        <text x="356" y="218" fill="#E4E4E7" font-size="12">Month 24: ~$98</text>
                        <text x="646" y="266" fill="#E4E4E7" font-size="12">Month 60: ~$63 (toward $59)</text>
                    </svg>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-8">Commercial Highlights</h2>
                <div class="grid gap-6 md:grid-cols-2 text-sm">
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Design Value Included From Day One</h3>
                        <p class="text-zinc-300">Full custom website design is built into the plan, normally valued at $5,500-$8,500+.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Performance Accelerator</h3>
                        <p class="text-zinc-300">Hit mutually agreed milestones (traffic, leads, conversions) and accelerate delivery outcomes through structured workflow progression.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-8">Why This Structure Works</h2>
                <div class="grid gap-6 md:grid-cols-2 text-sm">
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Design Is Included</h3>
                        <p class="text-zinc-300">Custom strategy, design, and build are included from the first month, removing high upfront project costs.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Single Plan Simplicity</h3>
                        <p class="text-zinc-300">One clear subscription path replaces rigid package switching and reduces onboarding friction.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Early Months Have Highest Support</h3>
                        <p class="text-zinc-300">New builds get the strongest support and update allowance when change velocity and guidance matter most.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Growth Is Rewarded</h3>
                        <p class="text-zinc-300">Meeting agreed growth milestones supports faster progression through your managed delivery lifecycle.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-heading font-bold">Start Unified Subscription</h2>
                <p class="text-zinc-300 mt-4">
                    Enter your business email to begin the active unified subscription checkout flow.
                </p>
                <div class="mt-8 max-w-md mx-auto text-left bg-zinc-900/85 border border-zinc-800 rounded-2xl p-5 shadow-[0_20px_50px_rgba(0,0,0,0.45)]">
                    <label for="checkout_email" class="block text-sm text-zinc-300 mb-2">Business email for billing</label>
                    <input id="checkout_email" type="email" placeholder="you@business.com" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                    <button id="start_checkout_button" type="button" class="w-full mt-3 bg-flux-gradient hover:opacity-90 text-black px-6 py-3 rounded-xl font-semibold">
                        Start Unified Subscription
                    </button>
                    <p id="checkout_error" class="text-sm text-red-300 mt-2 hidden"></p>
                    <p class="text-xs text-zinc-500 mt-3">Secure checkout is handled by Stripe.</p>
                    <a href="/#intake" class="inline-block mt-3 text-zinc-300 hover:text-white underline">Prefer speaking first? Start with intake.</a>
                </div>
            </div>
        </section>
    </div>

    <script>
        document.getElementById('start_checkout_button')?.addEventListener('click', async () => {
            const emailInput = document.getElementById('checkout_email');
            const errorNode = document.getElementById('checkout_error');

            if (!emailInput || !errorNode) {
                return;
            }

            errorNode.classList.add('hidden');
            const email = emailInput.value.trim();

            if (!email) {
                errorNode.textContent = 'Please enter your billing email.';
                errorNode.classList.remove('hidden');
                return;
            }

            const response = await fetch('{{ route('billing.checkout-session') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    email,
                    success_url: '{{ route('pricing') }}?checkout=success',
                    cancel_url: '{{ route('pricing') }}?checkout=cancelled',
                }),
            });

            const data = await response.json();
            if (!response.ok || !data.checkout_url) {
                errorNode.textContent = data.message ?? 'Unable to start checkout right now.';
                errorNode.classList.remove('hidden');
                return;
            }

            window.location.href = data.checkout_url;
        });
    </script>
@endsection
