<?php

namespace App\Services\WebsiteGeneration;

class AgentPromptFactory
{
    private const REQUIRED_STACK_CONSTRAINT = 'Non-negotiable stack requirement: Generate website code using Laravel (backend/framework and Blade templating) and Tailwind CSS (styling). Do not use React, Vue, Next.js, Nuxt, Bootstrap, Bulma, or any alternative stack unless explicitly instructed.';
    private const REQUIRED_OUTPUT_CONTRACT = 'Required output contract: produce a client-ready website (not a proposal/brief page) and commit code that includes resources/views/generated/home.blade.php, resources/views/generated/contact.blade.php, routes/web.php routes for "/" and "/contact", and public/index.html as the served artifact.';

    public function phases(array $buildSpec): array
    {
        return [
            [
                'phase' => 'scaffold',
                'prompt' => $this->scaffoldPrompt($buildSpec),
            ],
            [
                'phase' => 'implementation',
                'prompt' => $this->implementationPrompt($buildSpec),
            ],
            [
                'phase' => 'marketing_seo',
                'prompt' => $this->marketingSeoPrompt($buildSpec),
            ],
            [
                'phase' => 'qa_refine',
                'prompt' => $this->qaRefinePrompt($buildSpec),
            ],
            [
                'phase' => 'fix_pass',
                'prompt' => $this->fixPassPrompt($buildSpec),
            ],
        ];
    }

    private function scaffoldPrompt(array $buildSpec): string
    {
        $projectName = (string) data_get($buildSpec, 'project.name', 'Client Website');
        $routes = data_get($buildSpec, 'pages.routes', []);
        $stack = data_get($buildSpec, 'stack', []);

        return self::REQUIRED_STACK_CONSTRAINT
            . ' ' . self::REQUIRED_OUTPUT_CONTRACT
            . " Create project scaffold for {$projectName}. Build route structure and base layout for routes: "
            . json_encode($routes, JSON_UNESCAPED_SLASHES)
            . '. Stack contract: ' . json_encode($stack, JSON_UNESCAPED_SLASHES);
    }

    private function implementationPrompt(array $buildSpec): string
    {
        $homepage = data_get($buildSpec, 'pages.homepage', []);
        $designSystem = data_get($buildSpec, 'design_system.theme_tokens', []);
        $stack = data_get($buildSpec, 'stack', []);

        return self::REQUIRED_STACK_CONSTRAINT
            . ' ' . self::REQUIRED_OUTPUT_CONTRACT
            . ' Role: Senior Laravel frontend engineer coordinating with UX and content specialists. '
            . ' Implement all homepage sections and reusable components using provided content and design tokens. '
            . 'Homepage payload: ' . json_encode($homepage, JSON_UNESCAPED_SLASHES)
            . '. Theme tokens: ' . json_encode($designSystem, JSON_UNESCAPED_SLASHES)
            . '. Stack contract: ' . json_encode($stack, JSON_UNESCAPED_SLASHES);
    }

    private function qaRefinePrompt(array $buildSpec): string
    {
        $requirements = data_get($buildSpec, 'requirements', []);
        $stack = data_get($buildSpec, 'stack', []);

        return self::REQUIRED_STACK_CONSTRAINT
            . ' ' . self::REQUIRED_OUTPUT_CONTRACT
            . ' Role: Senior QA and performance engineer. '
            . ' Run QA/refinement pass for accessibility, responsive behavior, and conversion clarity. '
            . 'Requirements: ' . json_encode($requirements, JSON_UNESCAPED_SLASHES)
            . '. Validate stack compliance: ' . json_encode($stack, JSON_UNESCAPED_SLASHES);
    }

    private function fixPassPrompt(array $buildSpec): string
    {
        $routes = data_get($buildSpec, 'pages.routes', []);
        $stack = data_get($buildSpec, 'stack', []);

        return self::REQUIRED_STACK_CONSTRAINT
            . ' ' . self::REQUIRED_OUTPUT_CONTRACT
            . ' Role: Principal release engineer. '
            . ' Perform final fix pass for lint/build route completeness. Required routes: '
            . json_encode($routes, JSON_UNESCAPED_SLASHES)
            . '. Ensure final output remains Laravel + Tailwind only. Stack contract: '
            . json_encode($stack, JSON_UNESCAPED_SLASHES);
    }

    private function marketingSeoPrompt(array $buildSpec): string
    {
        $homepage = data_get($buildSpec, 'pages.homepage', []);
        $project = data_get($buildSpec, 'project', []);

        return self::REQUIRED_STACK_CONSTRAINT
            . ' ' . self::REQUIRED_OUTPUT_CONTRACT
            . ' Roles: Conversion copywriter, SEO strategist, and growth marketer collaborating on production copy and metadata. '
            . ' Improve headlines, CTAs, internal linking, schema/meta intent, and search-focused section copy for this project: '
            . json_encode($project, JSON_UNESCAPED_SLASHES)
            . '. Homepage content context: ' . json_encode($homepage, JSON_UNESCAPED_SLASHES);
    }
}
