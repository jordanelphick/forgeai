<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $previewPayload['project_name'] ?? $submission->business_name }} - Homepage Preview</title>
    <script src="https://cdn.tailwindcss.com"></script>
    @php
        $themeTokens = is_array($previewPayload['theme_tokens'] ?? null) ? $previewPayload['theme_tokens'] : [];
        $colors = is_array($themeTokens['colors'] ?? null) ? $themeTokens['colors'] : [];
        $typography = is_array($themeTokens['typography'] ?? null) ? $themeTokens['typography'] : [];
        $effects = is_array($themeTokens['effects'] ?? null) ? $themeTokens['effects'] : [];
        $layoutVariant = data_get($previewPayload, 'design_synthesis.design_direction.layout_variant', []);
    @endphp
    <style>
        :root {
            --preview-color-primary: {{ $colors['primary'] ?? '#0EA5E9' }};
            --preview-color-secondary: {{ $colors['secondary'] ?? '#1F2937' }};
            --preview-color-background: {{ $colors['background'] ?? '#F8FAFC' }};
            --preview-color-text: {{ $colors['text'] ?? '#0F172A' }};
            --preview-color-surface: {{ $colors['surface'] ?? '#FFFFFF' }};
            --preview-heading-font: {{ $typography['heading_font'] ?? 'Inter, system-ui, sans-serif' }};
            --preview-body-font: {{ $typography['body_font'] ?? 'Inter, system-ui, sans-serif' }};
            --preview-radius: {{ $effects['radius'] ?? '16px' }};
            --preview-shadow: {{ $effects['shadow'] ?? '0 8px 30px rgba(15, 23, 42, 0.08)' }};
        }
        body {
            background: var(--preview-color-background);
            color: var(--preview-color-text);
            font-family: var(--preview-body-font);
        }
        h1, h2, h3 {
            font-family: var(--preview-heading-font);
        }
        .preview-card {
            border-radius: var(--preview-radius);
            box-shadow: var(--preview-shadow);
            background: var(--preview-color-surface);
        }
        .preview-primary {
            background: var(--preview-color-primary);
            color: #fff;
        }
    </style>
</head>
<body>
    <div class="max-w-6xl mx-auto px-6 py-8 space-y-8">
        <header class="border-b border-zinc-200 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs uppercase tracking-[0.2em] text-cyan-700">{{ $previewPayload['hero']['eyebrow'] ?? 'Homepage Concept Preview' }}</p>
                <p class="text-xs text-zinc-500">Generated {{ $previewPayload['generated_at'] ?? now()->toIso8601String() }}</p>
            </div>
            <p class="text-xs text-zinc-500 mt-2">
                Custom layout variant: {{ $layoutVariant['name'] ?? 'custom conversion narrative' }}
                ({{ $layoutVariant['hero_style'] ?? 'value-journey' }})
            </p>
            <nav class="mt-4 flex flex-wrap gap-2 text-sm">
                @foreach (($previewPayload['navigation']['items'] ?? []) as $item)
                    <span class="px-3 py-1 rounded-full bg-zinc-100 border border-zinc-200">{{ $item }}</span>
                @endforeach
            </nav>
        </header>

        <section class="preview-card border border-zinc-200 p-8">
            @if (!empty($previewPayload['hero']['logo_asset_url']))
                <div class="mb-5">
                    <img
                        src="{{ $previewPayload['hero']['logo_asset_url'] }}"
                        alt="Existing brand logo"
                        class="h-10 w-auto object-contain"
                    >
                </div>
            @endif
            <h1 class="text-3xl md:text-4xl font-bold leading-tight">{{ $previewPayload['hero']['headline'] ?? 'A conversion-focused homepage' }}</h1>
            <p class="mt-3 text-zinc-700 max-w-3xl">{{ $previewPayload['hero']['subheadline'] ?? '' }}</p>
            @if (!empty($previewPayload['hero']['proof_line']))
                <p class="mt-2 text-sm text-zinc-600">{{ $previewPayload['hero']['proof_line'] }}</p>
            @endif
            <div class="mt-6 flex flex-wrap gap-3">
                <button type="button" class="px-5 py-3 rounded-xl preview-primary font-semibold">
                    {{ $previewPayload['hero']['primary_cta'] ?? 'Get Started' }}
                </button>
                <button type="button" class="px-5 py-3 rounded-xl border border-zinc-300 text-zinc-700 font-semibold">
                    {{ $previewPayload['hero']['secondary_cta'] ?? 'Learn More' }}
                </button>
            </div>
            @if (!empty($previewPayload['hero']['hero_image_asset_url']))
                <div class="mt-6">
                    <img
                        src="{{ $previewPayload['hero']['hero_image_asset_url'] }}"
                        alt="Proposed hero visual using existing asset"
                        class="w-full h-64 object-cover rounded-xl border border-zinc-200"
                    >
                </div>
            @endif
            @if (!empty($previewPayload['hero']['hero_video_url']))
                <div class="mt-6">
                    <video controls class="w-full h-64 object-cover rounded-xl border border-zinc-200">
                        <source src="{{ $previewPayload['hero']['hero_video_url'] }}">
                        Your browser does not support the video tag.
                    </video>
                </div>
            @endif
        </section>

        @if (!empty($previewPayload['design_synthesis']['section_plan']))
            <section class="preview-card border border-zinc-200 p-6">
                <h2 class="text-lg font-semibold">Redesign Rationale by Section</h2>
                <p class="mt-2 text-sm text-zinc-600">
                    Each section below is intentionally redesigned to address findings and align with business goals.
                </p>
                <div class="mt-4 grid md:grid-cols-2 gap-3">
                    @foreach (($previewPayload['design_synthesis']['section_plan'] ?? []) as $sectionPlan)
                        <article class="rounded-xl border border-zinc-200 p-4 bg-zinc-50">
                            <h3 class="text-sm font-semibold">{{ $sectionPlan['section_label'] ?? 'Section' }}</h3>
                            <p class="text-xs text-zinc-600 mt-1">{{ $sectionPlan['visible_rationale'] ?? '' }}</p>
                            <p class="text-xs text-zinc-500 mt-2">Goal target: {{ $sectionPlan['improvement_intent']['goal_target'] ?? 'Primary conversion goal' }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="grid md:grid-cols-2 gap-4">
            <div class="preview-card border border-zinc-200 p-6">
                <h2 class="text-lg font-semibold">{{ $previewPayload['goal_strip']['title'] ?? 'Core goals' }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-zinc-700">
                    @foreach (($previewPayload['goal_strip']['items'] ?? []) as $goal)
                        <li>- {{ $goal }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="preview-card border border-zinc-200 p-6">
                <h2 class="text-lg font-semibold">{{ $previewPayload['improvement_focus']['title'] ?? 'Improvement focus' }}</h2>
                <ul class="mt-3 space-y-2 text-sm text-zinc-700">
                    @foreach (($previewPayload['improvement_focus']['items'] ?? []) as $item)
                        <li>- {{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </section>

        <section class="grid md:grid-cols-3 gap-4">
            @foreach (($previewPayload['value_propositions'] ?? []) as $valueProp)
                <article class="preview-card border border-zinc-200 p-6">
                    <h3 class="font-semibold">{{ $valueProp['title'] ?? 'Value proposition' }}</h3>
                    <p class="text-sm text-zinc-700 mt-2">{{ $valueProp['description'] ?? '' }}</p>
                </article>
            @endforeach
        </section>

        <section class="preview-card border border-zinc-200 p-6">
            <h2 class="text-lg font-semibold">{{ $previewPayload['feature_highlights']['title'] ?? 'Feature highlights' }}</h2>
            <ul class="mt-3 grid md:grid-cols-2 gap-2 text-sm text-zinc-700">
                @foreach (($previewPayload['feature_highlights']['items'] ?? []) as $feature)
                    <li>- {{ $feature }}</li>
                @endforeach
            </ul>
        </section>

        @if (!empty($previewPayload['services_showcase']['items']))
            <section class="rounded-2xl border border-zinc-200 p-6">
                <h2 class="text-lg font-semibold">{{ $previewPayload['services_showcase']['title'] ?? 'Services' }}</h2>
                <div class="mt-3 grid md:grid-cols-3 gap-3">
                    @foreach (($previewPayload['services_showcase']['items'] ?? []) as $service)
                        <article class="preview-card border border-zinc-200 p-4 bg-zinc-50">
                            <h3 class="font-semibold text-sm">{{ $service['title'] ?? 'Service' }}</h3>
                            <p class="text-xs text-zinc-600 mt-2">{{ $service['description'] ?? 'Service description from existing website content.' }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if (!empty($previewPayload['packages_showcase']['items']))
            <section class="rounded-2xl border border-zinc-200 p-6">
                <h2 class="text-lg font-semibold">{{ $previewPayload['packages_showcase']['title'] ?? 'Packages' }}</h2>
                <div class="mt-3 grid md:grid-cols-3 gap-3">
                    @foreach (($previewPayload['packages_showcase']['items'] ?? []) as $package)
                        <article class="preview-card border border-zinc-200 p-4">
                            <p class="text-sm font-semibold">{{ $package['title'] ?? 'Package' }}</p>
                            @if (!empty($package['price']))
                                <p class="text-cyan-700 font-bold mt-1">{{ $package['price'] }}</p>
                            @endif
                            <p class="text-xs text-zinc-600 mt-2">{{ $package['description'] ?? '' }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="preview-card border border-zinc-200 p-6">
            <h2 class="text-lg font-semibold">Existing Website Content and Design Inputs</h2>
            <div class="mt-4 grid md:grid-cols-2 gap-4">
                <div>
                    <h3 class="text-sm font-semibold text-zinc-700">Content snippets reused</h3>
                    <ul class="mt-2 space-y-2 text-sm text-zinc-700">
                        @forelse (($previewPayload['existing_website_context']['content_snippets'] ?? []) as $snippet)
                            <li>
                                <span class="font-medium">{{ $snippet['page'] ?? 'Page' }}:</span>
                                {{ $snippet['text'] ?? '' }}
                            </li>
                        @empty
                            <li>No structured content snippets were available from the current site crawl.</li>
                        @endforelse
                    </ul>
                </div>
                <div>
                    <h3 class="text-sm font-semibold text-zinc-700">Design and brand elements carried forward</h3>
                    <ul class="mt-2 space-y-2 text-sm text-zinc-700">
                        @foreach (($previewPayload['existing_website_context']['design_elements'] ?? []) as $designElement)
                            <li>- {{ $designElement }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
            @if (!empty($previewPayload['existing_website_context']['assets']))
                <div class="mt-4">
                    <h3 class="text-sm font-semibold text-zinc-700">Sample existing assets referenced</h3>
                    <div class="mt-2 grid md:grid-cols-4 gap-3">
                        @foreach (array_slice(($previewPayload['existing_website_context']['assets'] ?? []), 0, 8) as $asset)
                            <div class="rounded-lg border border-zinc-200 p-3 bg-zinc-50">
                                <p class="text-xs font-medium capitalize">{{ $asset['type'] ?? 'asset' }}</p>
                                <p class="text-xs text-zinc-500 mt-1 truncate">{{ $asset['purpose'] ?? 'Visual reference' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </section>

        <section class="preview-card border border-zinc-200 bg-zinc-50 p-6">
            <h2 class="text-lg font-semibold">Delivery Summary</h2>
            <div class="mt-3 grid md:grid-cols-3 gap-4 text-sm">
                <div>
                    <p class="text-zinc-500">Package</p>
                    <p class="font-medium">{{ $previewPayload['delivery_summary']['package'] ?? 'Launch' }}</p>
                </div>
                <div>
                    <p class="text-zinc-500">Timeline</p>
                    <p class="font-medium">{{ $previewPayload['delivery_summary']['timeline'] ?? '10-14 days' }}</p>
                </div>
                <div>
                    <p class="text-zinc-500">Scope focus</p>
                    <ul class="mt-1 space-y-1">
                        @foreach (($previewPayload['delivery_summary']['scope_points'] ?? []) as $scopePoint)
                            <li>- {{ $scopePoint }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>

        <footer class="text-xs text-zinc-500 border-t border-zinc-200 pt-4">
            {{ $previewPayload['disclaimer'] ?? 'Proposed final-form homepage draft.' }}
        </footer>
        <script type="application/json" id="preview-improvement-intents">
{{ json_encode($previewPayload['design_synthesis']['section_plan'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}
        </script>
    </div>
</body>
</html>
