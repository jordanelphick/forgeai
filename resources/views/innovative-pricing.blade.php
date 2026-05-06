@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0B0D12] text-white">
        <section class="border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="/" class="text-xl tracking-tight font-heading font-bold"><span class="flux-brand-mark">Fluxora</span></a>
                <nav class="hidden md:flex items-center gap-6 text-sm text-zinc-300 font-medium">
                    <a href="/" class="hover:text-white">Home</a>
                    <a href="{{ route('workflow') }}" class="hover:text-white">Process</a>
                    <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
                    <a href="{{ route('contact') }}" class="hover:text-white">Contact</a>
                    <a href="{{ route('innovative-pricing') }}" class="text-white">Innovative Plan</a>
                </nav>
            </div>
        </section>

        <section class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <p class="text-flux-teal font-semibold mb-4 uppercase tracking-[0.14em] text-xs">Innovative Pricing Plan</p>
                <h1 class="text-5xl md:text-6xl font-heading font-bold leading-tight tracking-tight max-w-5xl">
                    Every client starts at Launch, then pays less over time.
                </h1>
                <p class="text-zinc-300 text-lg mt-6 max-w-4xl">
                    The recommended model is simple: every new client begins on the unified launch subscription at $219/month. Delivery then progresses through managed lifecycle stages with milestone tracking and account governance.
                </p>
                <div class="mt-8 bg-zinc-900/70 border border-flux-teal/40 rounded-2xl p-6 max-w-4xl">
                    <p class="text-flux-teal text-xs font-semibold uppercase tracking-[0.12em] mb-2">Recommended Model</p>
                    <p class="text-zinc-100 text-lg font-semibold">All new clients start on Launch ($219/mo).</p>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-2">Unified Plan Structure</h2>
                <p class="text-zinc-400 text-sm mb-8">All prices in AUD, ex. GST.</p>
                <div class="grid gap-6 md:grid-cols-2">
                    <article class="bg-zinc-900/75 border border-flux-teal/50 rounded-2xl p-7">
                        <h3 class="text-2xl font-heading font-semibold">Unified Launch Subscription</h3>
                        <p class="text-4xl font-bold mt-4">$219<span class="text-zinc-400 text-base font-medium">/mo</span></p>
                        <p class="text-zinc-300 text-sm mt-2">Single onboarding subscription for all new clients.</p>
                        <p class="text-zinc-400 text-xs mt-4">Starts delivery, billing, and account lifecycle management in one consistent flow.</p>
                    </article>
                    <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                        <h3 class="text-2xl font-heading font-semibold">Managed Lifecycle Progression</h3>
                        <p class="text-zinc-300 text-sm mt-4">Clients progress through workflow milestones and service months with admin and delivery governance.</p>
                        <p class="text-zinc-300 text-sm mt-2">Billing events, account health, and stage readiness are tracked in the client/admin portal system.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-8">Why Everyone Starts On Launch</h2>
                <div class="grid gap-6 md:grid-cols-2">
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Upfront Design Investment Is Significant</h3>
                        <p class="text-zinc-300">Launch covers discovery, wireframing, custom design, revision cycles, development, and launch delivery.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Quality Needs Early Collaboration</h3>
                        <p class="text-zinc-300">The first months require higher-touch execution and tighter feedback loops to produce a high-quality outcome.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Consistent Journey Protects Margins</h3>
                        <p class="text-zinc-300">A single starting phase creates consistency for clients and protects the business from margin erosion.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Single Starting Point Simplifies Delivery</h3>
                        <p class="text-zinc-300">A unified entry subscription keeps onboarding, billing, and operations aligned from day one.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-heading font-bold">Build Momentum, Reduce Cost</h2>
                <p class="text-zinc-300 mt-4">
                    This plan is designed to start strong, then get more affordable the longer we work together.
                </p>
                <a href="/#intake" class="inline-block mt-8 bg-flux-gradient hover:opacity-90 text-black px-6 py-3 rounded-xl font-semibold">
                    Start Your Project
                </a>
            </div>
        </section>
    </div>
@endsection
