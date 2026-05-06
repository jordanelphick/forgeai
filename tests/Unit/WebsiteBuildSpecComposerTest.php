<?php

namespace Tests\Unit;

use App\Services\WebsiteGeneration\WebsiteBuildSpecComposer;
use Tests\TestCase;

class WebsiteBuildSpecComposerTest extends TestCase
{
    public function test_compose_builds_deterministic_spec_shape(): void
    {
        $composer = new WebsiteBuildSpecComposer();

        $intakePayload = [
            'business_name' => 'Acme Co',
        ];
        $briefPayload = [
            'project_name' => 'Acme Website',
            'business_name' => 'Acme Co',
            'target_audience' => 'SMB founders',
            'website_url' => 'https://acme.example',
            'key_pages' => ['Home', 'Services', 'Contact'],
            'primary_goals' => ['Increase leads'],
            'technical_requirements' => ['Responsive design'],
        ];
        $previewPayload = [
            'navigation' => ['items' => ['Home', 'Services', 'Contact']],
            'hero' => ['headline' => 'Acme helps founders grow'],
            'theme_tokens' => ['colors' => ['primary' => '#112233']],
            'value_propositions' => [
                ['title' => 'Fast delivery', 'description' => 'Launch quickly'],
            ],
        ];

        $spec = $composer->compose($intakePayload, $briefPayload, $previewPayload);

        $this->assertSame('v1', $spec['spec_version']);
        $this->assertSame('Acme Website', data_get($spec, 'project.name'));
        $this->assertSame(['Home', 'Services', 'Contact'], data_get($spec, 'pages.navigation_menu'));
        $this->assertSame('Acme helps founders grow', data_get($spec, 'pages.homepage.hero.headline'));
        $this->assertSame('#112233', data_get($spec, 'design_system.theme_tokens.colors.primary'));
        $this->assertSame('/services', data_get($spec, 'pages.routes.2.path'));
        $this->assertSame('laravel', data_get($spec, 'stack.backend_framework'));
        $this->assertSame('tailwindcss', data_get($spec, 'stack.frontend_css_framework'));
    }
}
