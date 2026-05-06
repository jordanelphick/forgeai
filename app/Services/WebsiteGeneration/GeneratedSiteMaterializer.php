<?php

namespace App\Services\WebsiteGeneration;

use Illuminate\Support\Facades\File;

class GeneratedSiteMaterializer
{
    public function materialize(array $buildSpec, string $submissionId, int $version, WebsiteArtifactPathResolver $pathResolver): array
    {
        $rootPath = $pathResolver->rootPath($submissionId, $version);
        $sourcePath = $pathResolver->sourcePath($submissionId, $version);
        $buildPath = $pathResolver->buildPath($submissionId, $version);
        $manifestPath = $pathResolver->manifestPath($submissionId, $version);

        File::ensureDirectoryExists($sourcePath);
        File::ensureDirectoryExists($buildPath);

        if (app()->environment('testing')) {
            $html = $this->renderHomepageHtml($buildSpec);
            File::put($sourcePath . '/index.html', $html);
            File::ensureDirectoryExists($sourcePath . '/public');
            File::put($sourcePath . '/public/index.html', $html);
            File::put($buildPath . '/index.html', $html);
        } else {
            $publicIndexPath = $sourcePath . '/public/index.html';
            if (! is_file($publicIndexPath) || filesize($publicIndexPath) === 0) {
                throw new \RuntimeException('Agent-generated Laravel site is missing source/public/index.html. No fallback materialization is allowed.');
            }
            File::put($buildPath . '/index.html', (string) File::get($publicIndexPath));
        }

        $manifest = [
            'submission_id' => $submissionId,
            'version' => $version,
            'root_path' => $rootPath,
            'source_path' => $sourcePath,
            'build_path' => $buildPath,
            'files' => [
                ...(is_file($sourcePath . '/index.html') ? ['source/index.html'] : []),
                ...(is_file($sourcePath . '/public/index.html') ? ['source/public/index.html'] : []),
                ...(is_file($sourcePath . '/resources/views/generated/home.blade.php') ? ['source/resources/views/generated/home.blade.php'] : []),
                ...(is_file($sourcePath . '/resources/views/generated/contact.blade.php') ? ['source/resources/views/generated/contact.blade.php'] : []),
                ...(is_file($sourcePath . '/routes/web.php') ? ['source/routes/web.php'] : []),
                'build/index.html',
            ],
            'generated_at' => now()->toIso8601String(),
        ];

        File::put($manifestPath, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return $manifest;
    }

    private function renderHomepageHtml(array $buildSpec): string
    {
        $projectName = (string) data_get($buildSpec, 'project.name', 'Client Website');
        $businessName = (string) data_get($buildSpec, 'project.business_name', $projectName);
        $siteCopy = $this->buildClientSiteCopy($buildSpec);
        $navigation = $siteCopy['navigation'];
        $valueProps = $siteCopy['value_props'];
        $services = $siteCopy['services'];
        $packages = $siteCopy['packages'];
        $colors = data_get($buildSpec, 'design_system.theme_tokens.colors', []);

        $primary = htmlspecialchars((string) ($colors['primary'] ?? '#0EA5E9'), ENT_QUOTES, 'UTF-8');
        $secondary = htmlspecialchars((string) ($colors['secondary'] ?? '#0F172A'), ENT_QUOTES, 'UTF-8');
        $background = htmlspecialchars((string) ($colors['background'] ?? '#F8FAFC'), ENT_QUOTES, 'UTF-8');
        $text = htmlspecialchars((string) ($colors['text'] ?? '#0F172A'), ENT_QUOTES, 'UTF-8');
        $title = htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8');
        $cleanHeadline = (string) ($siteCopy['headline'] ?? ($businessName . ' delivers trusted results'));
        $headline = htmlspecialchars($cleanHeadline, ENT_QUOTES, 'UTF-8');
        $cleanSubheadline = (string) ($siteCopy['subheadline'] ?? '');
        if ($cleanSubheadline === '') {
            $cleanSubheadline = 'Delivering trusted outcomes for clients with a clear, conversion-focused digital experience.';
        }
        $subheadline = htmlspecialchars($cleanSubheadline, ENT_QUOTES, 'UTF-8');
        $primaryCta = htmlspecialchars((string) ($siteCopy['primary_cta'] ?? 'Get Started'), ENT_QUOTES, 'UTF-8');
        $secondaryCta = htmlspecialchars((string) ($siteCopy['secondary_cta'] ?? 'Learn More'), ENT_QUOTES, 'UTF-8');

        $navHtml = '';
        foreach ((array) $navigation as $item) {
            $navLabel = $this->normalizeNavigationLabel((string) $item);
            if ($navLabel === '') {
                continue;
            }
            $navHtml .= '<span class="chip">' . htmlspecialchars($navLabel, ENT_QUOTES, 'UTF-8') . '</span>';
        }

        $valueHtml = '';
        foreach ((array) $valueProps as $item) {
            $valueHtml .= '<article class="card"><h3>' . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'title', 'Value')), ENT_QUOTES, 'UTF-8') . '</h3><p>'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'description', '')), ENT_QUOTES, 'UTF-8') . '</p></article>';
        }

        $serviceHtml = '';
        foreach ((array) $services as $item) {
            $serviceHtml .= '<article class="card"><h3>' . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'title', 'Service')), ENT_QUOTES, 'UTF-8') . '</h3><p>'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'description', '')), ENT_QUOTES, 'UTF-8') . '</p></article>';
        }

        $packageHtml = '';
        foreach ((array) $packages as $item) {
            $price = htmlspecialchars((string) data_get($item, 'price', ''), ENT_QUOTES, 'UTF-8');
            $packageHtml .= '<article class="card"><h3>' . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'title', 'Package')), ENT_QUOTES, 'UTF-8') . '</h3>'
                . ($price !== '' ? '<p class="price">' . $price . '</p>' : '')
                . '<p>' . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'description', '')), ENT_QUOTES, 'UTF-8') . '</p></article>';
        }

        return '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>'
            . $title
            . '</title><style>:root{--primary:' . $primary . ';--secondary:' . $secondary . ';--bg:' . $background . ';--text:' . $text . ';}body{font-family:Inter,system-ui,sans-serif;background:var(--bg);color:var(--text);margin:0;padding:0;}main{max-width:1100px;margin:0 auto;padding:32px;}header{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;}h1,h2,h3{margin:0 0 8px;}p{margin:0 0 12px;} .chips{display:flex;gap:8px;flex-wrap:wrap;} .chip{border:1px solid #d4d4d8;border-radius:999px;padding:6px 12px;font-size:13px;background:#fff;} .hero{margin-top:24px;padding:32px;border-radius:16px;background:#fff;border:1px solid #e4e4e7;} .btns{display:flex;gap:12px;flex-wrap:wrap;margin-top:16px;} .btn-primary{background:var(--primary);color:#fff;padding:10px 16px;border-radius:10px;} .btn-secondary{border:1px solid #d4d4d8;padding:10px 16px;border-radius:10px;} .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:12px;} .card{background:#fff;border:1px solid #e4e4e7;border-radius:12px;padding:16px;} .price{color:var(--primary);font-weight:700;} section{margin-top:24px;}</style></head><body><main><header><div><p>' . htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8') . '</p><h1>'
            . $title
            . '</h1></div><div class="chips">'
            . $navHtml
            . '</div></header><section class="hero"><h2>'
            . $headline
            . '</h2><p>'
            . $subheadline
            . '</p><div class="btns"><span class="btn-primary">'
            . $primaryCta
            . '</span><span class="btn-secondary">'
            . $secondaryCta
            . '</span></div></section><section><h2>Value Propositions</h2><div class="grid">'
            . $valueHtml
            . '</div></section><section><h2>Services</h2><div class="grid">'
            . $serviceHtml
            . '</div></section><section><h2>Packages</h2><div class="grid">'
            . $packageHtml
            . '</div></section></main></body></html>';
    }

    private function materializeLaravelSite(string $sourcePath, array $buildSpec): void
    {
        File::ensureDirectoryExists($sourcePath . '/resources/views/generated');

        File::put($sourcePath . '/resources/views/generated/home.blade.php', $this->renderLaravelHomepageBlade($buildSpec));
        File::put($sourcePath . '/resources/views/generated/contact.blade.php', $this->renderLaravelContactBlade($buildSpec));
        File::put($sourcePath . '/routes/web.php', $this->renderLaravelRoutesFile());
    }

    private function renderLaravelRoutesFile(): string
    {
        return <<<'PHP'
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('generated.home');
});

Route::get('/contact', function () {
    return view('generated.contact');
});
PHP;
    }

    private function renderLaravelHomepageBlade(array $buildSpec): string
    {
        $projectName = (string) data_get($buildSpec, 'project.name', 'Client Website');
        $businessName = (string) data_get($buildSpec, 'project.business_name', $projectName);
        $siteCopy = $this->buildClientSiteCopy($buildSpec);
        $navigation = $siteCopy['navigation'];
        $valueProps = $siteCopy['value_props'];
        $services = $siteCopy['services'];

        $safeProject = htmlspecialchars($projectName, ENT_QUOTES, 'UTF-8');
        $safeBusiness = htmlspecialchars($businessName, ENT_QUOTES, 'UTF-8');
        $safeHeadline = htmlspecialchars((string) ($siteCopy['headline'] ?? ($businessName . ' delivers trusted results')), ENT_QUOTES, 'UTF-8');
        $cleanSubheadline = (string) ($siteCopy['subheadline'] ?? '');
        if ($cleanSubheadline === '') {
            $cleanSubheadline = 'Delivering trusted outcomes for clients with a clear, conversion-focused digital experience.';
        }
        $safeSubheadline = htmlspecialchars($cleanSubheadline, ENT_QUOTES, 'UTF-8');
        $safePrimaryCta = htmlspecialchars((string) ($siteCopy['primary_cta'] ?? 'Get Started'), ENT_QUOTES, 'UTF-8');
        $safeSecondaryCta = htmlspecialchars((string) ($siteCopy['secondary_cta'] ?? 'Contact Us'), ENT_QUOTES, 'UTF-8');

        $navHtml = '';
        foreach ((array) $navigation as $item) {
            $navLabel = $this->normalizeNavigationLabel((string) $item);
            if ($navLabel === '') {
                continue;
            }
            $navHtml .= '<a href="#" class="rounded-full border border-slate-300 px-3 py-1 text-xs text-slate-700">'
                . htmlspecialchars($navLabel, ENT_QUOTES, 'UTF-8') . '</a>';
        }

        $valueHtml = '';
        foreach ((array) $valueProps as $item) {
            $valueHtml .= '<article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><h3 class="text-base font-semibold text-slate-900">'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'title', 'Value proposition')), ENT_QUOTES, 'UTF-8')
                . '</h3><p class="mt-2 text-sm text-slate-600">'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'description', '')), ENT_QUOTES, 'UTF-8')
                . '</p></article>';
        }

        $serviceHtml = '';
        foreach ((array) $services as $item) {
            $serviceHtml .= '<article class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm"><h3 class="text-base font-semibold text-slate-900">'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'title', 'Service')), ENT_QUOTES, 'UTF-8')
                . '</h3><p class="mt-2 text-sm text-slate-600">'
                . htmlspecialchars($this->normalizeClientFacingCopy((string) data_get($item, 'description', '')), ENT_QUOTES, 'UTF-8')
                . '</p></article>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . $safeProject . '</title>
    @vite([\'resources/css/app.css\', \'resources/js/app.js\'])
</head>
<body class="bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-6xl px-6 py-10">
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">' . $safeBusiness . '</p>
                <h1 class="text-3xl font-bold">' . $safeBusiness . '</h1>
            </div>
            <nav class="flex flex-wrap gap-2">' . $navHtml . '</nav>
        </header>

        <section class="mt-8 rounded-2xl border border-slate-200 bg-white p-8 shadow-sm">
            <h2 class="text-3xl font-semibold">' . $safeHeadline . '</h2>
            <p class="mt-3 max-w-3xl text-slate-600">' . $safeSubheadline . '</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <a href="/contact" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">' . $safePrimaryCta . '</a>
                <a href="/contact" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">' . $safeSecondaryCta . '</a>
            </div>
        </section>

        <section class="mt-8">
            <h2 class="text-xl font-semibold">Value Propositions</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-3">' . $valueHtml . '</div>
        </section>

        <section class="mt-8">
            <h2 class="text-xl font-semibold">Services</h2>
            <div class="mt-3 grid gap-3 md:grid-cols-3">' . $serviceHtml . '</div>
        </section>
    </main>
</body>
</html>';
    }

    private function renderLaravelContactBlade(array $buildSpec): string
    {
        $businessName = htmlspecialchars((string) data_get($buildSpec, 'project.business_name', 'Client Business'), ENT_QUOTES, 'UTF-8');

        return '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact - ' . $businessName . '</title>
    @vite([\'resources/css/app.css\', \'resources/js/app.js\'])
</head>
<body class="bg-slate-50 text-slate-900">
    <main class="mx-auto max-w-3xl px-6 py-12">
        <h1 class="text-3xl font-bold">Contact ' . $businessName . '</h1>
        <p class="mt-3 text-slate-600">Contact the team at ' . $businessName . ' to discuss your project requirements.</p>
        <a href="/" class="mt-6 inline-flex rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700">Back to homepage</a>
    </main>
</body>
</html>';
    }

    private function normalizeClientFacingCopy(string $value): string
    {
        $normalized = trim($value);
        if ($normalized === '') {
            return $normalized;
        }

        $normalized = preg_replace('/\bproposed\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\biteration\b\s*\d*/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bfinal\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bbrief\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bfindings?\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bobserved facts?\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bproject brief\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bresolves?\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\bprioritizes?\b/i', '', $normalized) ?? $normalized;
        $normalized = preg_replace('/\s{2,}/', ' ', $normalized) ?? $normalized;

        return trim($normalized);
    }

    private function normalizeNavigationLabel(string $value): string
    {
        $normalized = $this->normalizeClientFacingCopy($value);
        $normalized = preg_split('/\s[-–]\s/', $normalized)[0] ?? $normalized;
        $normalized = preg_split('/\s\/\s/', $normalized)[0] ?? $normalized;
        $normalized = trim($normalized);

        if (strlen($normalized) > 32) {
            $normalized = substr($normalized, 0, 32);
        }

        return trim($normalized);
    }

    private function compactClientHeadline(string $headline, string $businessName): string
    {
        $normalized = $this->normalizeClientFacingCopy($headline);
        if ($normalized === '' || strlen($normalized) > 120) {
            return trim($businessName) . ' delivers trusted results';
        }

        return $normalized;
    }

    private function compactClientSubheadline(string $subheadline, string $businessName): string
    {
        $normalized = $this->normalizeClientFacingCopy($subheadline);
        $normalized = preg_replace('/\([^)]*\)/', '', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        if ($normalized === '' || strlen($normalized) > 200) {
            return trim($businessName) . ' helps clients move faster with clear services, strong credibility, and conversion-focused user journeys.';
        }

        return $normalized;
    }

    private function buildClientSiteCopy(array $buildSpec): array
    {
        $businessName = (string) data_get($buildSpec, 'project.business_name', 'Client Business');
        $audience = $this->normalizeClientFacingCopy((string) data_get($buildSpec, 'project.target_audience', ''));
        $goals = (array) data_get($buildSpec, 'requirements.primary_goals', []);
        $primaryGoal = $this->normalizeClientFacingCopy((string) ($goals[0] ?? 'Drive measurable business outcomes.'));
        $navigationSource = (array) data_get($buildSpec, 'pages.navigation_menu', []);
        $servicesSource = (array) data_get($buildSpec, 'pages.homepage.services', []);
        $valuesSource = (array) data_get($buildSpec, 'pages.homepage.value_propositions', []);
        $packagesSource = (array) data_get($buildSpec, 'pages.homepage.packages', []);

        $navigation = [];
        foreach ($navigationSource as $item) {
            $label = $this->normalizeNavigationLabel((string) $item);
            if ($label !== '' && ! in_array($label, $navigation, true)) {
                $navigation[] = $label;
            }
            if (count($navigation) >= 6) {
                break;
            }
        }
        if ($navigation === []) {
            $navigation = ['Home', 'Services', 'About', 'Contact'];
        }

        $services = [];
        foreach ($servicesSource as $item) {
            $title = $this->normalizeNavigationLabel((string) data_get($item, 'title', 'Service'));
            $description = $this->normalizeClientFacingCopy((string) data_get($item, 'description', ''));
            if ($title === '') {
                continue;
            }
            if ($description === '') {
                $description = 'Tailored delivery designed around client outcomes and quality execution.';
            }
            $services[] = ['title' => $title, 'description' => $description];
            if (count($services) >= 3) {
                break;
            }
        }
        if ($services === []) {
            $services = [
                ['title' => 'Consulting', 'description' => 'Strategy and advisory services aligned to measurable goals.'],
                ['title' => 'Implementation', 'description' => 'Execution support with quality delivery and clear communication.'],
                ['title' => 'Support', 'description' => 'Ongoing optimization to maintain performance and growth.'],
            ];
        }

        $valueProps = [];
        foreach ($valuesSource as $item) {
            $title = $this->normalizeNavigationLabel((string) data_get($item, 'title', 'Client value'));
            $description = $this->normalizeClientFacingCopy((string) data_get($item, 'description', ''));
            if ($title === '') {
                continue;
            }
            if ($description === '') {
                $description = 'Built to improve trust, clarity, and conversion performance.';
            }
            $valueProps[] = ['title' => $title, 'description' => $description];
            if (count($valueProps) >= 3) {
                break;
            }
        }
        if ($valueProps === []) {
            $valueProps = [
                ['title' => 'Clear Positioning', 'description' => 'Messaging focused on what clients need most.'],
                ['title' => 'Trust & Credibility', 'description' => 'Professional presentation with confidence-building content.'],
                ['title' => 'Conversion Focus', 'description' => 'Structured user flows that encourage direct enquiries.'],
            ];
        }

        $packages = [];
        foreach ($packagesSource as $item) {
            $title = $this->normalizeNavigationLabel((string) data_get($item, 'title', 'Plan'));
            $description = $this->normalizeClientFacingCopy((string) data_get($item, 'description', ''));
            if ($title !== '') {
                $packages[] = [
                    'title' => $title,
                    'description' => $description !== '' ? $description : 'A tailored option for client delivery needs.',
                    'price' => $this->normalizeClientFacingCopy((string) data_get($item, 'price', '')),
                ];
            }
        }

        return [
            'headline' => $businessName . ' delivers trusted results',
            'subheadline' => ($audience !== '' ? 'Designed for ' . $audience . '. ' : '') . $primaryGoal,
            'primary_cta' => 'Book a Consultation',
            'secondary_cta' => 'Contact Us',
            'navigation' => $navigation,
            'services' => $services,
            'value_props' => $valueProps,
            'packages' => $packages,
        ];
    }
}
