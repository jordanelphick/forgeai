@extends('layouts.app')

@section('content')
    <div class="min-h-screen bg-[#0B0D12] text-white">
        <section class="border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 py-6 flex items-center justify-between">
                <a href="/" class="text-xl tracking-tight font-heading font-bold"><span class="flux-brand-mark">Fluxora</span></a>
                <nav class="hidden md:flex items-center gap-6 text-sm text-zinc-300 font-medium">
                    <a href="{{ route('workflow') }}" class="hover:text-white">Process</a>
                    <a href="{{ route('pricing') }}" class="hover:text-white">Pricing</a>
                    <a href="{{ route('contact') }}" class="hover:text-white">Contact</a>
                    <a href="#intake" class="hover:text-white">Start Project</a>
                </nav>
            </div>
        </section>

        <section class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <div class="max-w-4xl">
                    <p class="text-flux-teal font-semibold mb-4 uppercase tracking-[0.14em] text-xs">Engineered Digital Flow</p>
                    <h1 class="text-5xl md:text-6xl font-heading font-bold leading-tight tracking-tight">
                        Precision-built websites that improve with time and cost less each month.
                    </h1>
                    <p class="text-zinc-300 text-lg mt-6 max-w-2xl">
                        Fluxora combines engineering-grade thinking with modern web execution to build high-performance digital systems
                        that stay reliable, keep evolving, and compound value over every billing cycle.
                    </p>
                    <div class="flex flex-wrap gap-4 mt-8">
                        <a href="#intake" class="bg-flux-gradient hover:opacity-90 text-black font-semibold px-6 py-3 rounded-xl">
                            Start With Fluxora
                        </a>
                        <a href="{{ route('workflow') }}" class="border border-zinc-700 hover:border-flux-teal text-zinc-100 font-semibold px-6 py-3 rounded-xl">
                            See Delivery Flow
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <section id="process" class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl md:text-4xl font-heading font-bold mb-4">How Fluxora Conducts Better Business Online</h2>
                <p class="text-zinc-300 mb-12 max-w-3xl">
                    From audit to optimization cycles, every stage is designed for measurable momentum.
                </p>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Flow 01</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Strategic Signal Mapping</h3>
                        <p class="text-zinc-300 text-sm">
                            We translate goals, constraints, and audience behavior into a clear build blueprint.
                        </p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Flow 02</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Conversion-Centered Design</h3>
                        <p class="text-zinc-300 text-sm">
                            Interfaces use clear hierarchy, trust architecture, and directional micro-interactions.
                        </p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Flow 03</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Engineered Build Quality</h3>
                        <p class="text-zinc-300 text-sm">
                            Performance, maintainability, and security are embedded from component level to deployment.
                        </p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Flow 04</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Validation and Launch</h3>
                        <p class="text-zinc-300 text-sm">
                            We test for real-world speed, accessibility, and conversion clarity before release.
                        </p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Flow 05</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Compounding Optimization</h3>
                        <p class="text-zinc-300 text-sm">
                            Monthly iterations tighten performance while your account progresses through managed lifecycle stages.
                        </p>
                    </article>
                    <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                        <p class="text-flux-teal text-sm font-semibold mb-3">Continuous</p>
                        <h3 class="text-xl font-heading font-semibold mb-3">Insight-Guided Growth</h3>
                        <p class="text-zinc-300 text-sm">
                            Each month ships clearer recommendations, stronger outcomes, and better cost-efficiency.
                        </p>
                    </article>
                </div>
            </div>
        </section>

        <section class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <h2 class="text-3xl md:text-4xl font-heading font-bold mb-4">Declining Fees. Lasting Impact.</h2>
                <p class="text-zinc-300 mb-8 max-w-3xl">
                    Fluxora plans are structured so your monthly investment gets lighter while site value keeps compounding.
                </p>
                <a href="{{ route('pricing') }}" class="inline-block bg-flux-gradient hover:opacity-90 text-black font-semibold px-6 py-3 rounded-xl">
                    View Detailed Pricing
                </a>
            </div>
        </section>

        <section id="intake" class="py-20">
            <div class="max-w-4xl mx-auto px-6">
                <h2 class="text-4xl font-heading font-bold text-center mb-6">Start with a Precision Brief</h2>
                <p class="text-zinc-400 text-center mb-12">
                    Share your goals and Fluxora will generate an engineered roadmap for your next growth-ready website.
                </p>
                <livewire:project-intake-form />
            </div>
        </section>
    </div>
@endsection
