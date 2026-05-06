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
                    <a href="{{ route('contact') }}" class="text-white">Contact</a>
                </nav>
            </div>
        </section>

        <section class="py-20 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6">
                <p class="text-flux-teal font-semibold mb-4 uppercase tracking-[0.14em] text-xs">Contact Fluxora</p>
                <h1 class="text-5xl md:text-6xl font-heading font-bold leading-tight tracking-tight max-w-5xl">
                    Let’s plan your next high-performance website.
                </h1>
                <p class="text-zinc-300 text-lg mt-6 max-w-3xl">
                    Share your goals and current website context. We will map the fastest path to measurable growth with a clear delivery plan.
                </p>
            </div>
        </section>

        <section class="py-16 border-b border-white/10">
            <div class="max-w-6xl mx-auto px-6 grid gap-6 lg:grid-cols-2">
                <div class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-2xl font-heading font-semibold mb-2">Send a message</h2>
                    <p class="text-zinc-300 text-sm mb-6">
                        Send your timeline, goals, and current blockers. We reply with a concrete next-step plan.
                    </p>

                    @if (session('status'))
                        <div class="mb-4 rounded-xl border border-emerald-400/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-200">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-4 rounded-xl border border-red-400/30 bg-red-500/10 px-4 py-3 text-sm text-red-200">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form method="POST" action="{{ route('contact.submit') }}" class="space-y-4">
                        @csrf
                        <div class="grid gap-4 md:grid-cols-2">
                            <input name="name" type="text" value="{{ old('name') }}" placeholder="Full name" required class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                            <input name="email" type="email" value="{{ old('email') }}" placeholder="Email address" required class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                        </div>
                        <input name="company" type="text" value="{{ old('company') }}" placeholder="Company (optional)" class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                        <input name="subject" type="text" value="{{ old('subject') }}" placeholder="Subject" required class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400" />
                        <textarea name="message" rows="5" placeholder="Describe your project goals and timeline" required class="w-full rounded-xl border border-zinc-700 bg-zinc-950 px-4 py-3 text-sm text-zinc-100 focus:outline-none focus:ring-2 focus:ring-cyan-400">{{ old('message') }}</textarea>
                        <button type="submit" class="inline-flex items-center justify-center bg-flux-gradient hover:opacity-90 text-black font-semibold px-5 py-3 rounded-xl">
                            Submit
                        </button>
                    </form>
                </div>

                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-1">
                <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-heading font-semibold mb-3">Email</h2>
                    <p class="text-zinc-300 text-sm mb-4">Send your project goals and timeline directly.</p>
                    <a href="mailto:hello@fluxora.au" class="text-flux-teal font-semibold hover:underline">hello@fluxora.au</a>
                </article>
                <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-heading font-semibold mb-3">Best Next Step</h2>
                    <p class="text-zinc-300 text-sm mb-4">Use the precision intake to receive a structured roadmap.</p>
                    <a href="/#intake" class="inline-block bg-flux-gradient hover:opacity-90 text-black font-semibold px-4 py-2 rounded-lg">
                        Start Precision Brief
                    </a>
                </article>
                <article class="bg-zinc-900/70 border border-zinc-800 rounded-2xl p-6">
                    <h2 class="text-xl font-heading font-semibold mb-3">Response Time</h2>
                    <p class="text-zinc-300 text-sm">
                        Typical response within one business day with recommendations on scope, timeline, and best phase entry.
                    </p>
                </article>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="max-w-4xl mx-auto px-6 text-center">
                <h2 class="text-3xl md:text-4xl font-heading font-bold">Ready to start?</h2>
                <p class="text-zinc-300 mt-4">
                    Start with your brief and we will follow up with a clear, engineered plan.
                </p>
                <a href="/#intake" class="inline-block mt-8 bg-flux-gradient hover:opacity-90 text-black px-6 py-3 rounded-xl font-semibold">
                    Start Your Project
                </a>
            </div>
        </section>
    </div>
@endsection
