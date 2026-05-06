<?php

namespace Tests\Feature;

use App\Models\BriefSubmission;
use App\Models\WebsiteIntelligenceProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BriefPreviewDesignSynthesisTest extends TestCase
{
    use RefreshDatabase;

    public function test_preview_generation_applies_theme_tokens_and_section_intents(): void
    {
        $profile = WebsiteIntelligenceProfile::query()->create([
            'profile_id' => '01JTHEME000000000000000000',
            'source_url' => 'https://example.com',
            'source_domain' => 'example.com',
            'project_name' => 'Example Co',
            'crawl_status' => 'completed',
            'max_crawl_depth' => 2,
            'pages_crawled' => 2,
            'assets_discovered' => 0,
            'coverage_summary' => [],
            'brand_voice_traits' => ['professional'],
            'messaging_pillars' => [],
            'taglines' => [],
            'value_props' => [],
            'usp_statements' => [],
            'design_system_profile' => [
                'color_roles' => [
                    'primary' => '#112233',
                    'secondary' => '#445566',
                ],
                'typography_scale' => [
                    'heading_font_family' => 'Poppins, sans-serif',
                    'body_font_family' => 'Inter, sans-serif',
                ],
            ],
            'content_architecture_profile' => [],
            'change_tracking_summary' => [],
            'profile_contract_version' => 'v1',
            'crawled_at' => now(),
            'extracted_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J33333333333333333333333',
            'business_name' => 'Example Co',
            'client_email' => 'owner@example.com',
            'industry' => 'Professional Services',
            'website_url' => 'https://example.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Example Co'],
            'brief_payload' => [
                'project_name' => 'Example Co Rebuild',
                'target_audience' => 'SMB decision makers',
                'primary_goals' => ['Increase qualified enquiries', 'Improve trust'],
                'key_pages' => ['Home', 'Services', 'Contact'],
                'technical_requirements' => ['Responsive design'],
                'ai_features_recommended' => ['Lead scoring form'],
                'existing_website_audit' => 'Current layout is confusing and CTA hierarchy is weak.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
                'branding_notes' => 'Modern minimal style',
                'website_intelligence_feedback' => [
                    'profile_id' => $profile->profile_id,
                ],
            ],
        ]);

        $response = $this->postJson('/api/brief-preview-generate', [
            'submission_id' => $submission->submission_id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('preview_payload.theme_tokens.colors.primary', '#112233');
        $response->assertJsonPath('preview_payload.theme_tokens.colors.secondary', '#445566');
        $response->assertJsonPath('preview_payload.design_synthesis.section_plan.0.section_key', 'hero');
        $response->assertJsonPath('preview_payload.design_synthesis.section_plan.0.improvement_intent.goal_target', 'Increase qualified enquiries');
        $response->assertJsonPath('preview_payload.goal_strip.title', 'Built for SMB decision makers');
        $response->assertJsonPath('preview_payload.design_synthesis.design_direction.layout_variant.name', 'proof-first conversion architecture');
        $response->assertJsonPath('preview_payload.hero.headline', 'Example Co helps SMB decision makers achieve results with confidence');
    }
}
