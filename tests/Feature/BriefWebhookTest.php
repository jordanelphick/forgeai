<?php

namespace Tests\Feature;

use App\Agents\BriefAgent;
use App\Models\BriefSubmission;
use App\Models\WebsiteIntelligenceAsset;
use App\Models\WebsiteIntelligencePage;
use App\Models\WebsiteIntelligenceProfile;
use App\Models\WebsiteIntelligenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class BriefWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_brief_webhook_validates_required_fields(): void
    {
        $response = $this->postJson('/api/brief-webhook', []);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'business_name',
            'client_email',
            'goals',
        ]);
    }

    public function test_brief_webhook_returns_structured_response_with_submission_metadata(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Acme Dental Website',
                'business_overview' => 'Acme Dental modernizes digital lead acquisition.',
                'primary_goals' => ['Increase bookings', 'Improve local SEO'],
                'target_audience' => 'Local residents seeking premium dental care.',
                'key_pages' => ['Home', 'Services', 'Book Appointment'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'branding_notes' => 'Trustworthy, modern, and approachable.',
                'existing_website_audit' => 'Current site has weak visual hierarchy, inconsistent tone, and unclear CTAs on mobile.',
                'technical_requirements' => ['Responsive design', 'Lead tracking'],
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead scoring form', 'Automated follow-up'],
            ],
        ]);

        $payload = [
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'website_url' => 'https://acmedental.com',
            'industry' => 'Dental Clinic',
            'goals' => 'Increase booking conversions while improving local search visibility and trust signals.',
            'transcript' => 'Client wants faster mobile UX and better lead qualification.',
        ];

        $response = $this->postJson('/api/brief-webhook', $payload);

        $response->assertOk();
        $response->assertJsonPath('project_name', 'Acme Dental Website');
        $response->assertJsonPath('business_name', 'Acme Dental');
        $response->assertJsonPath('client_email', 'owner@acmedental.com');
        $response->assertJsonPath('suggested_package', 'Unified Smooth Decreasing Plan');
        $response->assertJsonMissingPath('generation_mode');
        $response->assertJsonStructure([
            'project_name',
            'business_overview',
            'primary_goals',
            'target_audience',
            'key_pages',
            'sitemap_mermaid',
            'branding_notes',
            'existing_website_audit',
            'technical_requirements',
            'suggested_package',
            'timeline_estimate',
            'ai_features_recommended',
            'submission_id',
            'business_name',
            'client_email',
            'industry',
            'website_url',
            'website_intelligence_feedback' => [
                'enabled',
                'ingestion_attempted',
                'stored_in_database',
                'database_record_counts',
                'section_coverage',
                'note',
            ],
        ]);
        $responseBody = $response->json();

        $this->assertDatabaseHas('brief_submissions', [
            'submission_id' => $responseBody['submission_id'],
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'generation_mode' => 'ai',
        ]);
    }

    public function test_brief_webhook_returns_fallback_when_agent_fails(): void
    {
        BriefAgent::fake(function () {
            throw new RuntimeException('Simulated provider outage');
        });

        $payload = [
            'business_name' => 'Skyline Builders',
            'client_email' => 'owner@skylinebuilders.com',
            'website_url' => 'https://skylinebuilders.com',
            'industry' => 'Construction',
            'goals' => 'Increase lead quality, improve conversion flow, and strengthen mobile performance for local traffic.',
            'transcript' => 'Client wants stronger trust signals and clearer service differentiation.',
        ];

        $response = $this->postJson('/api/brief-webhook', $payload);

        $response->assertOk();
        $response->assertJsonPath('generation_mode', 'fallback');
        $response->assertJsonPath('business_name', 'Skyline Builders');
        $response->assertJsonPath('client_email', 'owner@skylinebuilders.com');
        $response->assertJsonPath('suggested_package', 'Unified Smooth Decreasing Plan');
        $response->assertJsonStructure([
            'project_name',
            'business_overview',
            'primary_goals',
            'target_audience',
            'key_pages',
            'sitemap_mermaid',
            'branding_notes',
            'existing_website_audit',
            'technical_requirements',
            'suggested_package',
            'timeline_estimate',
            'ai_features_recommended',
            'submission_id',
            'business_name',
            'client_email',
            'industry',
            'website_url',
            'generation_mode',
            'generation_note',
            'website_intelligence_feedback' => [
                'enabled',
                'ingestion_attempted',
                'stored_in_database',
                'note',
            ],
        ]);
        $responseBody = $response->json();

        $this->assertDatabaseHas('brief_submissions', [
            'submission_id' => $responseBody['submission_id'],
            'business_name' => 'Skyline Builders',
            'client_email' => 'owner@skylinebuilders.com',
            'generation_mode' => 'fallback',
        ]);
    }

    public function test_brief_webhook_normalizes_legacy_starter_ai_package_to_unified_pricing_model(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Legacy Co Website',
                'business_overview' => 'Legacy Co operates locally with a strong offline reputation.',
                'primary_goals' => ['Increase qualified leads'],
                'target_audience' => 'Local buyers comparing providers.',
                'key_pages' => ['Home', 'Contact'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Contact]',
                'branding_notes' => 'Trustworthy, modern, and approachable.',
                'existing_website_audit' => 'Current site has weak visual hierarchy and unclear CTAs on mobile.',
                'technical_requirements' => ['Responsive design'],
                'suggested_package' => 'Starter AI Launch',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead scoring form'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Legacy Co',
            'client_email' => 'owner@legacyco.example',
            'goals' => 'Improve lead capture and strengthen trust signals across key landing pages.',
        ]);

        $response->assertOk();
        $response->assertJsonPath('suggested_package', 'Unified Smooth Decreasing Plan');
    }

    public function test_brief_webhook_normalizes_legacy_growth_ai_package_to_unified_pricing_model(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Growth Alias Co Website',
                'business_overview' => 'Growth Alias Co focuses on scaling inbound demand.',
                'primary_goals' => ['Scale inbound leads'],
                'target_audience' => 'Growth-stage marketing leaders.',
                'key_pages' => ['Home', 'Services'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'branding_notes' => 'Bold, confident, and performance-led.',
                'existing_website_audit' => 'Site has strong photography but weak CTA hierarchy on mobile.',
                'technical_requirements' => ['Analytics tracking'],
                'suggested_package' => 'Growth AI Package',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Automated follow-up'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Growth Alias Co',
            'client_email' => 'owner@growthalias.example',
            'goals' => 'Increase qualified pipeline and improve conversion efficiency on priority pages.',
        ]);

        $response->assertOk();
        $response->assertJsonPath('suggested_package', 'Unified Smooth Decreasing Plan');
    }

    public function test_brief_webhook_normalizes_unknown_suggested_package_to_unified_pricing_model(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Unknown Tier Website',
                'business_overview' => 'Unknown Tier Co needs a clearer digital journey.',
                'primary_goals' => ['Improve conversions'],
                'target_audience' => 'High-intent prospects.',
                'key_pages' => ['Home'],
                'sitemap_mermaid' => 'flowchart TD; A[Home]',
                'branding_notes' => 'Clean and credible.',
                'existing_website_audit' => 'Messaging is generic and CTAs are easy to miss on mobile.',
                'technical_requirements' => ['Responsive design'],
                'suggested_package' => 'Platinum Mega Tier',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Smart lead form'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Unknown Tier Co',
            'client_email' => 'owner@unknowntier.example',
            'goals' => 'Clarify offer positioning and improve conversion clarity for inbound visitors.',
        ]);

        $response->assertOk();
        $response->assertJsonPath('suggested_package', 'Unified Smooth Decreasing Plan');
    }

    public function test_brief_webhook_accepts_unified_selected_plan_and_persists_intake(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Plan Test Website',
                'business_overview' => 'Plan Test Co is launching a new digital presence.',
                'primary_goals' => ['Build credibility'],
                'target_audience' => 'SMB owners.',
                'key_pages' => ['Home', 'About'],
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[About]',
                'branding_notes' => 'Professional and approachable.',
                'existing_website_audit' => 'Limited content depth and missing trust proof near primary CTAs.',
                'technical_requirements' => ['SEO-ready structure'],
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Lead capture'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Plan Test Co',
            'client_email' => 'owner@plantest.example',
            'goals' => 'Build credibility and improve conversion path for high-intent organic traffic.',
            'selected_plan' => 'Unified Smooth Decreasing Plan',
        ]);

        $response->assertOk();
        $submission = BriefSubmission::query()->where('submission_id', $response->json('submission_id'))->first();
        $this->assertNotNull($submission);
        $this->assertIsArray($submission->intake_payload);
        $this->assertSame('Unified Smooth Decreasing Plan', $submission->intake_payload['selected_plan'] ?? null);
    }

    public function test_brief_webhook_rejects_invalid_selected_plan(): void
    {
        BriefAgent::fake([
            [
                'project_name' => 'Should Not Run Website',
                'business_overview' => 'Placeholder overview.',
                'primary_goals' => ['Goal'],
                'target_audience' => 'Audience',
                'key_pages' => ['Home'],
                'sitemap_mermaid' => 'flowchart TD; A[Home]',
                'branding_notes' => 'Notes',
                'existing_website_audit' => 'Audit text for downstream consumers of this brief payload.',
                'technical_requirements' => ['Responsive design'],
                'suggested_package' => 'Launch',
                'timeline_estimate' => '10-14 days',
                'ai_features_recommended' => ['Feature'],
            ],
        ]);

        $response = $this->postJson('/api/brief-webhook', [
            'business_name' => 'Bad Plan Co',
            'client_email' => 'owner@badplan.example',
            'goals' => 'Strengthen brand presence and improve lead qualification across digital touchpoints.',
            'selected_plan' => 'Scale',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['selected_plan']);
    }

    public function test_notion_create_project_page_returns_validation_error_when_token_missing(): void
    {
        putenv('NOTION_INTEGRATION_TOKEN=');
        $_ENV['NOTION_INTEGRATION_TOKEN'] = '';
        $_SERVER['NOTION_INTEGRATION_TOKEN'] = '';
        putenv('NOTION_FORGEAI_PROJECTS_DATABASE_ID=test-database-id');

        $response = $this->postJson('/api/notion-create-project-page', [
            'brief_payload' => [
                'project_name' => 'Acme Project',
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'NOTION_INTEGRATION_TOKEN is missing.');
    }

    public function test_notion_create_project_page_maps_brief_payload_to_notion_properties(): void
    {
        putenv('NOTION_INTEGRATION_TOKEN=test-token');
        putenv('NOTION_FORGEAI_PROJECTS_DATABASE_ID=test-database-id');
        $_ENV['NOTION_INTEGRATION_TOKEN'] = 'test-token';
        $_SERVER['NOTION_INTEGRATION_TOKEN'] = 'test-token';
        $_ENV['NOTION_FORGEAI_PROJECTS_DATABASE_ID'] = 'test-database-id';
        $_SERVER['NOTION_FORGEAI_PROJECTS_DATABASE_ID'] = 'test-database-id';

        Http::fake([
            'https://api.notion.com/v1/pages' => Http::response([
                'id' => 'notion-page-123',
                'url' => 'https://notion.so/notion-page-123',
            ], 200),
        ]);

        $response = $this->postJson('/api/notion-create-project-page', [
            'brief_payload' => [
                'project_name' => 'Acme Dental Website',
                'business_overview' => 'Acme overview',
                'primary_goals' => ['Goal A', 'Goal B'],
                'branding_notes' => 'Brand notes',
                'technical_requirements' => ['Responsive', 'SEO'],
                'generation_mode' => 'ai',
                'generation_note' => 'Generated by model',
                'sitemap_mermaid' => 'flowchart TD; A[Home] --> B[Services]',
                'client_email' => 'owner@acmedental.com',
            ],
        ]);

        $response->assertOk();
        $response->assertJsonPath('message', 'Notion project page created successfully.');
        $response->assertJsonPath('page_id', 'notion-page-123');

        Http::assertSent(function ($request) {
            $payload = $request->data();

            return $request->url() === 'https://api.notion.com/v1/pages'
                && $request->method() === 'POST'
                && ($payload['parent']['database_id'] ?? null) === 'test-database-id'
                && ($payload['properties']['Project Name']['title'][0]['text']['content'] ?? null) === 'Acme Dental Website'
                && ($payload['properties']['Sitemap']['rich_text'][0]['text']['content'] ?? null) === 'flowchart TD; A[Home] --> B[Services]'
                && ($payload['properties']['Client']['rich_text'][0]['text']['content'] ?? null) === 'owner@acmedental.com'
                && ($payload['properties']['Status']['rich_text'][0]['text']['content'] ?? null) === 'Discovery'
                && isset($payload['properties']['Discovery Date']['date']['start'])
                && str_contains((string) ($payload['properties']['Brief']['rich_text'][0]['text']['content'] ?? ''), '"business_overview": "Acme overview"');
        });
    }

    public function test_published_brief_client_page_renders_submission_findings(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01HZZZZZZZZZZZZZZZZZZZZZZZ',
            'published_token' => 'test-published-token',
            'business_name' => 'White Barn Pokolbin',
            'client_email' => 'bookings@whitebarn.com.au',
            'industry' => 'Wedding Venue',
            'website_url' => 'https://whitebarn.com.au',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => [
                'business_name' => 'White Barn Pokolbin',
            ],
            'brief_payload' => [
                'project_name' => 'White Barn Conversion Growth Plan',
                'existing_website_audit' => 'The site has strong photography and clear intent but weak CTA hierarchy and missing pricing clarity.',
                'target_audience' => 'Couples planning destination weddings in NSW.',
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'primary_goals' => ['Increase qualified enquiries', 'Reduce quote drop-offs'],
                'ai_features_recommended' => ['Lead qualification flow', 'Smart package recommender'],
                'key_pages' => ['Home', 'Packages', 'Gallery', 'Contact'],
            ],
        ]);

        $response = $this->get("/briefs/{$submission->submission_id}/published?t={$submission->published_token}");

        $response->assertOk();
        $response->assertSee('White Barn Conversion Growth Plan');
        $response->assertSee('White Barn Pokolbin');
        $response->assertSee('Finding Score');
        $response->assertSee('Recommendations');
        $response->assertSee('Proposed Final Homepage Preview');
        $this->assertDatabaseHas('brief_submissions', [
            'submission_id' => $submission->submission_id,
        ]);
        $this->assertNotNull($submission->fresh()->preview_payload);
    }

    public function test_published_brief_client_page_requires_valid_token_when_present(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01HTOKENZZZZZZZZZZZZZZZZZZ',
            'published_token' => 'locked-token',
            'business_name' => 'Token Co',
            'client_email' => 'owner@tokenco.example',
            'intake_payload' => ['business_name' => 'Token Co'],
            'brief_payload' => [
                'project_name' => 'Token Co Website',
                'existing_website_audit' => 'Audit text.',
                'target_audience' => 'Audience',
                'suggested_package' => 'Unified Smooth Decreasing Plan',
                'timeline_estimate' => '10-14 days',
                'primary_goals' => ['Goal'],
                'ai_features_recommended' => ['Feature'],
                'key_pages' => ['Home'],
            ],
        ]);

        $this->get("/briefs/{$submission->submission_id}/published")
            ->assertForbidden();

        $this->get("/briefs/{$submission->submission_id}/published?t=wrong-token")
            ->assertForbidden();

        $this->get("/briefs/{$submission->submission_id}/published?t=locked-token")
            ->assertOk();
    }

    public function test_brief_preview_page_renders_generated_preview_payload(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J00000000000000000000000',
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'industry' => 'Dental Clinic',
            'website_url' => 'https://acmedental.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Acme Dental'],
            'brief_payload' => [
                'project_name' => 'Acme Dental Website',
                'target_audience' => 'Local families',
                'primary_goals' => ['Increase bookings', 'Improve trust'],
                'key_pages' => ['Home', 'Services', 'Contact'],
                'technical_requirements' => ['Responsive design'],
                'ai_features_recommended' => ['Lead scoring form'],
                'existing_website_audit' => 'Current site has weak CTA hierarchy.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
            ],
        ]);

        $response = $this->get("/briefs/{$submission->submission_id}/preview");

        $response->assertOk();
        $response->assertSee('Proposed Final Homepage');
        $response->assertSee('Acme Dental Website');
        $response->assertSee('Book Your Consultation');
    }

    public function test_brief_iteration_page_requires_token_and_renders_iteration_content(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J00000000000000000000001',
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'industry' => 'Dental Clinic',
            'website_url' => 'https://acmedental.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Acme Dental'],
            'published_token' => 'iteration-token',
            'brief_payload' => [
                'project_name' => 'Acme Dental Website',
                'business_name' => 'Acme Dental',
                'target_audience' => 'Local families',
                'primary_goals' => ['Increase bookings', 'Improve trust'],
                'key_pages' => ['Home', 'Services', 'Contact'],
                'technical_requirements' => ['Responsive design'],
                'ai_features_recommended' => ['Lead scoring form'],
                'existing_website_audit' => 'Current site has weak CTA hierarchy.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
            ],
        ]);

        $this->get("/briefs/{$submission->submission_id}/iteration-1")
            ->assertForbidden();

        $response = $this->get("/briefs/{$submission->submission_id}/iteration-1?t=iteration-token");

        $response->assertOk();
        $response->assertSee('Iteration 1');
        $response->assertSee('Ready to start your project?');
    }

    public function test_brief_preview_page_includes_existing_website_content_assets_and_design_inputs(): void
    {
        $profile = WebsiteIntelligenceProfile::query()->create([
            'profile_id' => '01JPROFILE0000000000000000',
            'source_url' => 'https://acmedental.com',
            'source_domain' => 'acmedental.com',
            'project_name' => 'Acme Dental',
            'crawl_status' => 'completed',
            'max_crawl_depth' => 2,
            'pages_crawled' => 3,
            'assets_discovered' => 2,
            'coverage_summary' => [],
            'brand_voice_traits' => ['friendly', 'professional'],
            'messaging_pillars' => [],
            'taglines' => [],
            'value_props' => [],
            'usp_statements' => [],
            'design_system_profile' => [
                'color_roles' => ['primary' => '#00AEEF'],
                'typography_scale' => ['heading' => '48px'],
            ],
            'content_architecture_profile' => [],
            'change_tracking_summary' => [],
            'profile_contract_version' => 'v1',
            'crawled_at' => now(),
            'extracted_at' => now(),
        ]);

        WebsiteIntelligencePage::query()->create([
            'website_intelligence_profile_id' => $profile->id,
            'page_url' => 'https://acmedental.com',
            'url_path' => '/',
            'page_title' => 'Home',
            'meta_description' => 'Trusted local dental care for families.',
            'h1_heading' => 'Healthy smiles start here',
            'page_type' => 'home',
            'crawl_depth' => 0,
            'is_primary_navigation' => true,
            'design_tokens' => [],
            'content_snapshot' => 'Book online and meet our friendly team.',
            'source_url' => 'https://acmedental.com',
            'selector_path' => null,
            'extraction_confidence' => 90,
            'extracted_at' => now(),
        ]);

        WebsiteIntelligenceAsset::query()->create([
            'website_intelligence_profile_id' => $profile->id,
            'website_intelligence_page_id' => null,
            'asset_url' => 'https://acmedental.com/logo.png',
            'asset_type' => 'image',
            'mime_type' => 'image/png',
            'size_bytes' => null,
            'width_px' => null,
            'height_px' => null,
            'is_logo' => true,
            'usage_context' => 'header',
            'asset_purpose' => 'Primary logo',
            'source_url' => 'https://acmedental.com',
            'selector_path' => null,
            'extraction_confidence' => 85,
            'extracted_at' => now(),
        ]);

        WebsiteIntelligenceService::query()->create([
            'website_intelligence_profile_id' => $profile->id,
            'service_name' => 'Family Checkups',
            'service_slug' => 'family-checkups',
            'service_description' => 'Preventive and ongoing oral care for families.',
            'feature_bullets' => [],
            'display_order' => 1,
            'source_url' => 'https://acmedental.com/services',
            'selector_path' => null,
            'extraction_confidence' => 88,
            'extracted_at' => now(),
        ]);

        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J22222222222222222222222',
            'business_name' => 'Acme Dental',
            'client_email' => 'owner@acmedental.com',
            'industry' => 'Dental Clinic',
            'website_url' => 'https://acmedental.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Acme Dental'],
            'brief_payload' => [
                'project_name' => 'Acme Dental Website',
                'branding_notes' => 'Use trustworthy and welcoming visual language.',
                'target_audience' => 'Local families',
                'primary_goals' => ['Increase bookings'],
                'key_pages' => ['Home', 'Services', 'Contact'],
                'technical_requirements' => ['Responsive design'],
                'ai_features_recommended' => ['Lead scoring form'],
                'existing_website_audit' => 'Current site has weak CTA hierarchy.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
                'website_intelligence_feedback' => [
                    'profile_id' => $profile->profile_id,
                ],
            ],
        ]);

        $response = $this->get("/briefs/{$submission->submission_id}/preview");

        $response->assertOk();
        $response->assertSee('Existing Website Content and Design Inputs');
        $response->assertSee('Trusted local dental care for families.');
        $response->assertSee('Color role: primary');
        $response->assertSee('Family Checkups');
    }

    public function test_brief_preview_generate_endpoint_returns_preview_url_and_payload(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J11111111111111111111111',
            'business_name' => 'Skyline Builders',
            'client_email' => 'owner@skylinebuilders.com',
            'industry' => 'Construction',
            'website_url' => 'https://skylinebuilders.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Skyline Builders'],
            'brief_payload' => [
                'project_name' => 'Skyline Builders Rebuild',
                'target_audience' => 'Commercial clients',
                'primary_goals' => ['Increase qualified leads'],
                'key_pages' => ['Home', 'Projects', 'Contact'],
                'technical_requirements' => ['Analytics tracking'],
                'ai_features_recommended' => ['Lead qualification'],
                'existing_website_audit' => 'Site feels outdated.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
            ],
        ]);

        $response = $this->postJson('/api/brief-preview-generate', [
            'submission_id' => $submission->submission_id,
        ]);

        $response->assertOk();
        $response->assertJsonPath('message', 'Homepage preview generated successfully.');
        $response->assertJsonPath('submission_id', $submission->submission_id);
        $response->assertJsonPath('preview_url', route('briefs.preview', ['submissionId' => $submission->submission_id]));
        $response->assertJsonStructure([
            'preview_payload' => [
                'hero',
                'navigation',
                'goal_strip',
                'feature_highlights',
                'delivery_summary',
            ],
        ]);
    }

    public function test_brief_preview_chat_update_endpoint_applies_requested_changes_and_persists_payload(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J44444444444444444444444',
            'business_name' => 'Summit Advisory',
            'client_email' => 'owner@summitadvisory.com',
            'industry' => 'Consulting',
            'website_url' => 'https://summitadvisory.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'Summit Advisory'],
            'brief_payload' => [
                'project_name' => 'Summit Advisory Rebuild',
                'target_audience' => 'Business owners',
                'primary_goals' => ['Increase qualified leads'],
                'key_pages' => ['Home', 'Services', 'Contact'],
                'technical_requirements' => ['Responsive design'],
                'ai_features_recommended' => ['Lead capture'],
                'existing_website_audit' => 'Current messaging is too generic.',
                'timeline_estimate' => '10-14 days',
                'suggested_package' => 'Launch',
            ],
            'preview_payload' => [
                'hero' => [
                    'headline' => 'Old headline',
                    'subheadline' => 'Old subheadline',
                    'primary_cta' => 'Old CTA',
                    'secondary_cta' => 'Old secondary CTA',
                ],
                'theme_tokens' => [
                    'colors' => [
                        'primary' => '#0EA5E9',
                        'secondary' => '#1F2937',
                    ],
                ],
                'improvement_focus' => [
                    'items' => [],
                ],
            ],
            'preview_generated_at' => now(),
        ]);

        $response = $this->postJson('/api/brief-preview-chat-update', [
            'submission_id' => $submission->submission_id,
            'message' => 'headline: Build trust faster with Summit Advisory',
        ]);

        $response->assertOk();
        $response->assertJsonPath('message', 'Preview updated from chat request.');
        $response->assertJsonPath('preview_payload.hero.headline', 'Build trust faster with Summit Advisory');

        $fresh = $submission->fresh();
        $this->assertSame('Build trust faster with Summit Advisory', data_get($fresh->preview_payload, 'hero.headline'));
        $this->assertNotEmpty(data_get($fresh->preview_payload, 'chat_edits'));
    }

    public function test_brief_preview_chat_update_supports_color_image_and_video_changes(): void
    {
        $submission = BriefSubmission::query()->create([
            'submission_id' => '01J55555555555555555555555',
            'business_name' => 'North Coast Legal',
            'client_email' => 'owner@northcoastlegal.com',
            'industry' => 'Legal',
            'website_url' => 'https://northcoastlegal.com',
            'generation_mode' => 'ai',
            'generation_note' => null,
            'intake_payload' => ['business_name' => 'North Coast Legal'],
            'brief_payload' => [
                'project_name' => 'North Coast Legal Rebuild',
                'target_audience' => 'Families and professionals',
                'primary_goals' => ['Increase consultations'],
            ],
            'preview_payload' => [
                'hero' => [
                    'headline' => 'Original',
                ],
                'theme_tokens' => [
                    'colors' => [
                        'primary' => '#0EA5E9',
                        'secondary' => '#1F2937',
                    ],
                ],
            ],
            'preview_generated_at' => now(),
        ]);

        $response = $this->postJson('/api/brief-preview-chat-update', [
            'submission_id' => $submission->submission_id,
            'message' => 'primary color: #123456; hero image: https://cdn.example.com/hero.jpg; video: https://cdn.example.com/hero.mp4',
        ]);

        $response->assertOk();
        $response->assertJsonPath('preview_payload.theme_tokens.colors.primary', '#123456');
        $response->assertJsonPath('preview_payload.hero.hero_image_asset_url', 'https://cdn.example.com/hero.jpg');
        $response->assertJsonPath('preview_payload.hero.hero_video_url', 'https://cdn.example.com/hero.mp4');
    }
}
