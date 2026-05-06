<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $iterationPayload['project_name'] ?? $submission->business_name }} - Iteration 1</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $proposedWebsite = is_array($iterationPayload['proposed_website'] ?? null) ? $iterationPayload['proposed_website'] : [];
        $navigationMenu = is_array($proposedWebsite['navigation_menu'] ?? null) ? $proposedWebsite['navigation_menu'] : [];
        $brandTheme = is_array($proposedWebsite['brand_theme'] ?? null) ? $proposedWebsite['brand_theme'] : [];
        $brandColors = is_array($brandTheme['colors'] ?? null) ? $brandTheme['colors'] : [];
        $typography = is_array($brandTheme['typography'] ?? null) ? $brandTheme['typography'] : [];
        $effects = is_array($brandTheme['effects'] ?? null) ? $brandTheme['effects'] : [];
        $heroSection = is_array($proposedWebsite['hero_section'] ?? null) ? $proposedWebsite['hero_section'] : [];
        $homepageSections = is_array($proposedWebsite['homepage_sections'] ?? null) ? $proposedWebsite['homepage_sections'] : [];
        $valuePropositions = is_array($homepageSections['value_propositions'] ?? null) ? $homepageSections['value_propositions'] : [];
        $services = is_array($homepageSections['services'] ?? null) ? $homepageSections['services'] : [];
        $packages = is_array($homepageSections['packages'] ?? null) ? $homepageSections['packages'] : [];
        $featureHighlights = is_array($homepageSections['feature_highlights'] ?? null) ? $homepageSections['feature_highlights'] : [];
        $primaryColor = (string) ($brandColors['primary'] ?? '#0EA5E9');
        $secondaryColor = (string) ($brandColors['secondary'] ?? '#1F2937');
        $backgroundColor = (string) ($brandColors['background'] ?? '#F8FAFC');
        $textColor = (string) ($brandColors['text'] ?? '#0F172A');
        $surfaceColor = (string) ($brandColors['surface'] ?? '#FFFFFF');
    @endphp
    <style>
        :root {
            --iter-primary: {{ $primaryColor }};
            --iter-secondary: {{ $secondaryColor }};
            --iter-bg: {{ $backgroundColor }};
            --iter-text: {{ $textColor }};
            --iter-surface: {{ $surfaceColor }};
            --iter-heading-font: {{ $typography['heading_font'] ?? 'Inter, system-ui, sans-serif' }};
            --iter-body-font: {{ $typography['body_font'] ?? 'Inter, system-ui, sans-serif' }};
            --iter-radius: {{ $effects['radius'] ?? '16px' }};
            --iter-shadow: {{ $effects['shadow'] ?? '0 8px 30px rgba(15,23,42,0.08)' }};
        }
        body {
            background: var(--iter-bg);
            color: var(--iter-text);
            font-family: var(--iter-body-font);
        }
        h1, h2, h3 {
            font-family: var(--iter-heading-font);
        }
        .iter-card {
            background: var(--iter-surface);
            border-radius: var(--iter-radius);
            box-shadow: var(--iter-shadow);
        }
        .iter-primary {
            background: var(--iter-primary);
            color: #ffffff;
        }
    </style>
</head>
<body>
    <div class="max-w-7xl mx-auto px-6 py-8">
        <div class="iter-card border border-zinc-200 overflow-hidden">
            <header class="px-6 py-4 border-b border-zinc-200 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="text-xs uppercase tracking-[0.2em] opacity-70">{{ $iterationPayload['iteration_name'] ?? 'Iteration 1' }}</p>
                    <p class="text-sm opacity-70">{{ $iterationPayload['project_name'] ?? ($submission->business_name . ' Proposed Homepage') }}</p>
                </div>
                <nav class="flex flex-wrap gap-2 text-sm">
                    @foreach ($navigationMenu as $menuItem)
                        <span class="px-3 py-1 rounded-full bg-zinc-100 border border-zinc-200">{{ $menuItem }}</span>
                    @endforeach
                </nav>
            </header>

            <main>
                <section class="px-6 py-12 md:py-16 border-b border-zinc-200">
                    <div class="grid md:grid-cols-2 gap-8 items-center">
                        <div>
                            <h1 class="text-4xl md:text-5xl font-bold leading-tight">
                                {{ $heroSection['headline'] ?? 'Homepage headline' }}
                            </h1>
                            <p class="mt-4 text-lg opacity-80">
                                {{ $heroSection['subheadline'] ?? '' }}
                            </p>
                            @if (!empty($heroSection['proof_line']))
                                <p class="mt-3 text-sm opacity-70">{{ $heroSection['proof_line'] }}</p>
                            @endif
                            <div class="mt-6 flex flex-wrap gap-3">
                                <button type="button" class="iter-primary px-5 py-3 rounded-xl font-semibold">
                                    {{ $heroSection['primary_cta'] ?? 'Primary CTA' }}
                                </button>
                                <button type="button" class="px-5 py-3 rounded-xl border border-zinc-300 font-semibold">
                                    {{ $heroSection['secondary_cta'] ?? 'Secondary CTA' }}
                                </button>
                            </div>
                        </div>
                        <div>
                            @if (!empty($heroSection['hero_image_asset_url']))
                                <img src="{{ $heroSection['hero_image_asset_url'] }}" alt="Hero visual" class="w-full h-80 object-cover rounded-2xl border border-zinc-200">
                            @else
                                <div class="w-full h-80 rounded-2xl border border-zinc-200 flex items-center justify-center text-sm opacity-60">
                                    Hero visual placeholder
                                </div>
                            @endif
                        </div>
                    </div>
                </section>

                @if ($valuePropositions !== [])
                    <section class="px-6 py-10 border-b border-zinc-200">
                        <h2 class="text-2xl font-semibold">Why choose us</h2>
                        <div class="mt-5 grid md:grid-cols-3 gap-4">
                            @foreach ($valuePropositions as $valueProp)
                                <article class="iter-card border border-zinc-200 p-5">
                                    <h3 class="text-lg font-semibold">{{ $valueProp['title'] ?? 'Value proposition' }}</h3>
                                    <p class="mt-2 text-sm opacity-80">{{ $valueProp['description'] ?? '' }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($services !== [])
                    <section class="px-6 py-10 border-b border-zinc-200">
                        <h2 class="text-2xl font-semibold">Services</h2>
                        <div class="mt-5 grid md:grid-cols-3 gap-4">
                            @foreach ($services as $service)
                                <article class="iter-card border border-zinc-200 p-5">
                                    <h3 class="text-lg font-semibold">{{ $service['title'] ?? 'Service' }}</h3>
                                    <p class="mt-2 text-sm opacity-80">{{ $service['description'] ?? '' }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($packages !== [])
                    <section class="px-6 py-10 border-b border-zinc-200">
                        <h2 class="text-2xl font-semibold">Packages</h2>
                        <div class="mt-5 grid md:grid-cols-3 gap-4">
                            @foreach ($packages as $package)
                                <article class="iter-card border border-zinc-200 p-5">
                                    <h3 class="text-lg font-semibold">{{ $package['title'] ?? 'Package' }}</h3>
                                    @if (!empty($package['price']))
                                        <p class="mt-2 text-base font-bold" style="color: var(--iter-primary);">{{ $package['price'] }}</p>
                                    @endif
                                    <p class="mt-2 text-sm opacity-80">{{ $package['description'] ?? '' }}</p>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endif

                @if ($featureHighlights !== [])
                    <section class="px-6 py-10 border-b border-zinc-200">
                        <h2 class="text-2xl font-semibold">Feature Highlights</h2>
                        <ul class="mt-4 grid md:grid-cols-2 gap-3 text-sm">
                            @foreach ($featureHighlights as $feature)
                                <li class="iter-card border border-zinc-200 p-4">{{ $feature }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                <section class="px-6 py-10">
                    <div class="iter-card border border-zinc-200 p-8 text-center">
                        <h2 class="text-3xl font-bold">Ready to start your project?</h2>
                        <p class="mt-3 opacity-80">This proposed homepage is rendered from your client-specific brief and website intelligence payloads.</p>
                        <button type="button" class="iter-primary mt-6 px-6 py-3 rounded-xl font-semibold">
                            {{ $heroSection['primary_cta'] ?? 'Get Started' }}
                        </button>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
