@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0B0D12] text-white">
        <section class="border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="/" class="text-xl tracking-tight font-heading font-bold"><span class="flux-brand-mark">Fluxora</span></a>
                <nav class="hidden md:flex items-center gap-6 text-sm text-zinc-300 font-medium">
                    <a href="/" class="hover:text-white">Home</a>
                    <a href="{{ route('workflow') }}" class="text-white">Process</a>
                    <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
                    <a href="{{ route('contact') }}" class="hover:text-white">Contact</a>
                    <a href="/#intake" class="hover:text-white">Start Project</a>
                </nav>
            </div>
        </section>

        <section class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <p class="text-flux-teal font-semibold mb-4 uppercase tracking-[0.14em] text-xs">Engineered Delivery Process</p>
                <h1 class="text-5xl md:text-6xl font-heading font-bold leading-tight tracking-tight max-w-5xl">
                    From signal audit to compounding growth, every Fluxora phase is engineered for flow.
                </h1>
                <p class="text-zinc-300 text-lg mt-6 max-w-4xl">
                    This process keeps momentum high and risk low by combining technical precision, transparent checkpoints,
                    and measurable optimization cycles.
                </p>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 grid gap-6 md:grid-cols-2">
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">FLOW 1</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Website Intelligence Mapping</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        We gather business context, market intent, technical signals, and conversion friction from your current digital environment.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        Outputs include a structured strategy brief, priority matrix, and proposed architecture direction.
                    </p>
                    <p class="text-zinc-400 text-xs">Typical timeline: same day to 1 day</p>
                </article>
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">FLOW 2</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Direction and Prototype Design</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        We produce conversion-focused directions with visual hierarchy, trust cues, and flow-aware interaction design.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        Each concept is tested against clarity, feasibility, and your growth objectives before build handoff.
                    </p>
                    <p class="text-zinc-400 text-xs">Typical timeline: 1-3 days</p>
                </article>
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">FLOW 3</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Engineering and Integration</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        Approved direction is implemented into a production-grade stack with modular components and hardened patterns.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        Automation, tracking, and integration layers are added only where they improve reliability and outcomes.
                    </p>
                    <p class="text-zinc-400 text-xs">Typical timeline: 5-10 days</p>
                </article>
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">FLOW 4</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Validation and Launch</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        We run functional, performance, and accessibility checks to remove friction before launch.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        Deployment includes clear handover artifacts so your team can operate with confidence from day one.
                    </p>
                    <p class="text-zinc-400 text-xs">Typical timeline: 1-2 days</p>
                </article>
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">FLOW 5</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Managed Optimization Cycles</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        Fluxora keeps your platform secure, stable, and improving through recurring iteration cycles.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        Measured performance and conversion gains compound while account progression is managed through workflow milestones.
                    </p>
                    <p class="text-zinc-400 text-xs">Timeline: ongoing monthly</p>
                </article>
                <article class="bg-zinc-900/75 border border-zinc-800 rounded-2xl p-7">
                    <p class="text-flux-teal text-xs font-semibold mb-2">CONTINUOUS</p>
                    <h2 class="text-2xl font-heading font-semibold mb-4">Outcome Intelligence Loop</h2>
                    <p class="text-zinc-300 text-sm mb-4">
                        Delivery and performance insights become a strategic dataset for future optimization decisions.
                    </p>
                    <p class="text-zinc-300 text-sm mb-4">
                        That loop increases confidence, reduces waste, and sharpens every monthly release.
                    </p>
                    <p class="text-zinc-400 text-xs">Timeline: ongoing enhancement</p>
                </article>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl font-heading font-bold mb-8">Deliverables by Flow Phase</h2>
                <div class="grid gap-6 md:grid-cols-3 text-sm">
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Signal Outputs</h3>
                        <p class="text-zinc-300">Intelligence profile, business constraints map, and conversion priority model.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Design Outputs</h3>
                        <p class="text-zinc-300">Prototype system, interface language, and flow-driven content architecture.</p>
                    </article>
                    <article class="bg-zinc-900/60 border border-zinc-800 rounded-xl p-5">
                        <h3 class="font-semibold mb-2">Engineering Outputs</h3>
                        <p class="text-zinc-300">Production deployment, QA evidence, observability setup, and iteration roadmap.</p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-heading font-bold">Ready to begin Flow 1?</h2>
                <p class="text-zinc-300 mt-4">
                    Start with a precision brief and Fluxora will map the fastest path to measurable digital momentum.
                </p>
                <a href="/#intake" class="inline-block mt-8 bg-flux-gradient hover:opacity-90 text-black px-6 py-3 rounded-xl font-semibold">
                    Start Your Precision Brief
                </a>
            </div>
        </section>
    </div>
@endsection
