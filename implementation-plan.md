# ForgeAI Stage 2 Prompt Engine Implementation Plan

## Objective
Upgrade Stage 2 prompt generation to a high-standard, strategy-led system with clear sprint tracking.

## Sprint Status Legend
- `Todo`
- `In Progress`
- `Done`

---

## Sprint 1 - Foundation Refactor & Strategy Metadata
**Status:** Done

### Scope
- Refactor `GenerateDesignPromptsController` into service-oriented orchestration.
- Introduce Stage 2 services for:
  - context assembly,
  - prompt generation,
  - prompt persistence/versioning.
- Expand Stage 2 prompt persistence schema with strategy metadata.
- Keep API response backward-compatible for existing n8n wiring.

### Implementation Files
- `app/Http/Controllers/Api/GenerateDesignPromptsController.php`
- `app/Services/StageTwo/StageTwoContextAssembler.php`
- `app/Services/StageTwo/StageTwoPromptGenerator.php`
- `app/Services/StageTwo/StageTwoPromptRepository.php`
- `app/Models/StageTwoDesignPrompt.php`
- `database/migrations/2026_04_28_100047_add_strategy_metadata_to_stage_two_design_prompts_table.php`

### Completion Summary
- Controller now orchestrates service classes rather than embedding all strategy logic inline.
- Prompt records now persist additional metadata (strategy summary, assumptions, missing inputs, audience segments, conversion strategy, design directions, generation mode).

---

## Sprint 2 - Prompt Quality Framework
**Status:** Done

### Scope
- Add quality scoring rubric and breakdown fields.
- Introduce minimum quality threshold enforcement.
- Add deterministic critique pass before response finalization.

### Implementation Files
- `app/Services/StageTwo/StageTwoPromptQualityScorer.php`
- `app/Services/StageTwo/StageTwoPromptCritiqueService.php`
- `database/migrations/2026_04_28_100348_add_quality_fields_to_stage_two_design_prompts_table.php`
- `app/Http/Controllers/Api/GenerateDesignPromptsController.php`
- `app/Services/StageTwo/StageTwoPromptRepository.php`
- `app/Models/StageTwoDesignPrompt.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Summary
- Added deterministic critique + quality scoring services, then enforced a minimum quality threshold before final response/persistence.
- Persisted quality metrics (score, breakdown, threshold result, critique notes, iteration count) and exposed them in the API response.

---

## Sprint 3 - Advanced Tool Compilation & Prompt Depth
**Status:** Done

### Scope
- Expand tool-specific prompt compilers (Galileo, Figma AI, Uizard, Relume) with richer constraints.
- Add explicit design-system guidance blocks and conversion architecture mapping.
- Add project context fallback strategies for missing Notion fields.

### Implementation Files
- `app/Services/StageTwo/ToolPromptCompiler/*`
- `app/Services/StageTwo/StageTwoPromptGenerator.php`
- `app/Http/Controllers/Api/GenerateDesignPromptsController.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Summary
- Introduced dedicated tool compilers for Galileo, Figma AI, Uizard, and Relume with richer generation constraints and explicit prompt-depth requirements.
- Added design-system guidance and conversion-architecture outputs, plus robust project context fallbacks when Notion fields are missing.

---

## Sprint 4 - Evaluation, Benchmarking & Operational Hardening
**Status:** Done

### Scope
- Add benchmark command for regression/comparison runs.
- Track prompt quality trends over prompt versions.
- Add operational monitoring hooks for writeback + generation latency.

### Implementation Files
- `app/Console/Commands/RunStageTwoPromptBenchmarks.php`
- `app/Services/StageTwo/StageTwoPromptBenchmarkService.php`
- `app/Http/Controllers/Api/StageTwoPromptMetricsController.php`
- `app/Http/Controllers/Api/GenerateDesignPromptsController.php`
- `app/Services/StageTwo/StageTwoPromptRepository.php`
- `app/Models/StageTwoDesignPrompt.php`
- `database/migrations/2026_04_28_100835_add_operational_metrics_to_stage_two_design_prompts_table.php`
- `routes/api.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Summary
- Added benchmark command/service with quality, latency, writeback, and per-project prompt-version quality trend reporting.
- Added operational monitoring hooks (generation/writeback/end-to-end latency + writeback result persistence/logging) and exposed metrics via API.

---

## Sprint 5 - Tools Dashboard Auto-Discovery
**Status:** Done

### Scope
- Build a `/tools` dashboard page with a launch button and description for each internal tool.
- Ensure newly added tool views appear automatically without manual route or dashboard edits.

### Implementation Files
- `routes/web.php`
- `resources/views/tools/index.blade.php`

### Completion Summary
- Replaced per-tool route declarations with a dynamic `/tools/{tool}` view loader and a `/tools` index route that scans `resources/views/tools`.
- Dashboard cards now auto-generate title/description from each tool view and provide direct open links for every discovered tool.

---

## Sprint 6 - Brief Tester Notion Push Option
**Status:** Done

### Scope
- Add an optional Notion push action to `tools/brief-tester` after successful brief generation.
- Map created Notion project pages to the ForgeAI Projects database property schema used by the n8n Create operation.

### Implementation Files
- `routes/api.php`
- `resources/views/tools/brief-tester.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Completion Summary
- Added `/api/notion-create-project-page` to create Notion database pages with mapped Project Name, Brief, Sitemap, Discovery Date, Client, and Discovery Status values.
- Updated the brief tester UI with a toggleable Notion push option and result panel, then added feature tests for validation and payload mapping.

---

## Stage 3 - World-Class Advanced Prompt System & Intake Evolution

## Sprint 7 - Strategic Reframing & Architecture Contract
**Status:** Done

### Scope
- Define the philosophy shift from tactical prompt output to strategic design-direction output.
- Establish a multi-layer prompt architecture contract (Layers 1-5) with explicit input/output expectations per layer.
- Lock tool-intent boundaries for Galileo AI, Figma AI, Relume, and Uizard to avoid generic prompt leakage.

### Implementation Files
- `implementation-plan.md`

### Completion Summary
- Documented the Stage 3 execution blueprint for world-class, strategy-led prompt generation and intake expansion.
- Converted the new direction into sprinted deliverables with clear boundaries, dependencies, and measurable outcomes.

---

## Sprint 8 - Layered Prompt Engine Upgrade
**Status:** Done

### Scope
- Upgrade Stage 2 generation logic to produce a five-layer prompt package:
  - Layer 1: Role & expertise definition (senior product designer, 15+ years, ForgeAI philosophy),
  - Layer 2: deep context analysis (business, audience psychology, competitive landscape, brand voice, constraints),
  - Layer 3: strategic direction (hierarchy, flows, conversion psychology, trust architecture, emotional journey),
  - Layer 4: visual/aesthetic strategy (style system, color psychology, typography, rhythm/spacing),
  - Layer 5: tool-specific optimization payloads.
- Enforce deterministic section structure and fail-safe fallbacks for missing intake/context inputs.
- Add serialization fields for layer outputs to support auditability and downstream tool debugging.

### Implementation Files
- `app/Services/StageTwo/StageTwoPromptGenerator.php`
- `app/Services/StageTwo/StageTwoContextAssembler.php`
- `app/Services/StageTwo/StageTwoPromptRepository.php`
- `app/Models/StageTwoDesignPrompt.php`
- `database/migrations/*_add_layered_prompt_fields_to_stage_two_design_prompts_table.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Criteria
- Prompt output consistently includes all five layers with non-empty strategic content.
- Layer payloads are persisted and returned in API responses without breaking existing clients.
- Fallback logic prevents low-signal outputs when optional inputs are absent.

### Completion Summary
- Implemented a five-layer prompt architecture in Stage 2 generation (role/expertise, deep context, strategic direction, visual strategy, and tool-specific optimization) while preserving backward-compatible legacy prompt keys.
- Added layered payload persistence (`prompt_layers`), API exposure, structured context extraction fallbacks, and passing feature tests for `GenerateDesignPromptsTest`.

---

## Sprint 9 - Tool-Specific Prompt Optimization Pass
**Status:** Done

### Scope
- Refine compiler logic per target tool:
  - Galileo AI: concept exploration + directional variation instructions,
  - Figma AI: component/layout precision + design-system consistency constraints,
  - Relume: wireframe structure + page-section sequencing guidance,
  - Uizard: rapid prototyping fidelity + interaction clarity constraints.
- Add per-tool tone and instruction depth tuning from shared strategy layers.
- Introduce guardrails against contradictory outputs between strategic and visual layers.

### Implementation Files
- `app/Services/StageTwo/ToolPromptCompiler/GalileoPromptCompiler.php`
- `app/Services/StageTwo/ToolPromptCompiler/FigmaPromptCompiler.php`
- `app/Services/StageTwo/ToolPromptCompiler/RelumePromptCompiler.php`
- `app/Services/StageTwo/ToolPromptCompiler/UizardPromptCompiler.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Criteria
- Each tool prompt is materially distinct while remaining anchored to the same strategic core.
- Regression benchmarks show improved quality consistency across all four tools.

### Completion Summary
- Refined Galileo, Figma AI, Relume, and Uizard compilers with tool-specific intent framing and explicit optimization language while injecting shared strategic-core and visual-guardrail constraints to prevent cross-layer contradiction.
- Added feature assertions that enforce per-tool prompt distinctness and verified compatibility by passing `GenerateDesignPromptsTest` after the compiler upgrade.

---

## Sprint 10 - Intake Form Evolution (Option A Multi-Step Wizard)
**Status:** Done

### Scope
- Rebuild the design prompts intake as a multi-step wizard to improve completion rate and reduce cognitive load.
- Expand schema and UI to include:
  - Section 1: Basic Information (existing required fields retained),
  - Section 2: Business Context (industry/niche, target audience, current challenges),
  - Section 3: Goals & Priorities (business goals, conversion goals, brand positioning),
  - Section 4: Design Preferences (aesthetic, must-have elements, things to avoid),
  - Section 5: Additional Context (guidelines/assets, competitor likes/dislikes).
- Add per-step validation, progress indicator, autosave draft support, and step resume.
- Ensure API payload mapping remains backward-compatible with current Stage 2 consumers.

### Implementation Files
- `resources/views/tools/design-prompts-tester.blade.php`
- `routes/api.php`
- `app/Http/Controllers/Api/GenerateDesignPromptsController.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Criteria
- Users can complete and submit via a stable multi-step flow with clear validation messaging.
- Newly captured fields are accepted by API, normalized, and reflected in prompt generation context.
- Existing automation/webhook behavior continues to function without integration breakage.

### Completion Summary
- Replaced the JSON-only design prompts tester intake with a five-step wizard covering basic info, business context, goals, design preferences, and optional strategic context.
- Added step-level validation, progress tracking, local draft autosave/resume, API-compatible payload generation, and verified no regression by passing `GenerateDesignPromptsTest`.

---

## Sprint 11 - Quality Hardening, Benchmarking, and Release Guardrails
**Status:** Done

### Scope
- Extend benchmark/evaluation coverage to assess layered depth, strategic coherence, and per-tool output quality.
- Add release gates for:
  - minimum strategic depth score,
  - conversion-architecture completeness,
  - tool-specific instruction integrity.
- Expand operational metrics to track intake completion funnel and prompt quality trend deltas post-launch.

### Implementation Files
- `app/Console/Commands/RunStageTwoPromptBenchmarks.php`
- `app/Services/StageTwo/StageTwoPromptBenchmarkService.php`
- `app/Http/Controllers/Api/StageTwoPromptMetricsController.php`
- `tests/Feature/GenerateDesignPromptsTest.php`

### Completion Criteria
- Benchmarks show measurable quality uplift versus pre-Stage 3 baseline.
- Release guardrails catch regressions before deployment.
- Metrics provide clear visibility into both prompt quality and wizard completion performance.

### Completion Summary
- Added deterministic release gates into prompt quality scoring (strategic depth, conversion-architecture completeness, and tool instruction integrity) and exposed release gate outcomes in Stage 2 API responses.
- Extended benchmark reporting with release-gate pass rates, layered-depth metrics, and intake funnel completion metrics, then validated changes with passing `GenerateDesignPromptsTest`.

---

## Sprint 12A - Website Intelligence Data Model & Storage Foundation
**Status:** Done

### Scope
- Define and implement the persistent schema for a structured website intelligence profile that can power future design/development rebuild workflows.
- Store normalized entities for:
  - profile/project metadata,
  - crawled pages and navigation hierarchy,
  - asset catalog (logos, images, video, downloadable files),
  - contacts and company information,
  - team members,
  - services,
  - pricing/packages.
- Include provenance and trust fields on extracted records (source URL, extraction timestamp, confidence score, optional selector/path reference).
- Add repository/model contracts for deterministic reads by downstream prompt and planning systems.

### Implementation Files
- `app/Models/WebsiteIntelligenceProfile.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceRepository.php`
- `database/migrations/*_create_website_intelligence_profiles_table.php`
- `database/migrations/*_create_website_intelligence_pages_table.php`
- `database/migrations/*_create_website_intelligence_assets_table.php`
- `database/migrations/*_create_website_intelligence_contacts_table.php`
- `database/migrations/*_create_website_intelligence_team_members_table.php`
- `database/migrations/*_create_website_intelligence_services_table.php`
- `database/migrations/*_create_website_intelligence_packages_table.php`

### Completion Criteria
- Database schema supports complete storage of design/content/asset/business intelligence for a full site.
- All core entities are persistable/queryable through repository methods with stable contracts.
- Provenance and confidence metadata are available at the record level for auditability.

### Delivery Notes
- Keep schema modular and future-proof to support additional extraction categories without breaking consumers.
- Use named constants/enums for confidence levels and extraction source types to avoid magic values.

### Completion Summary
- Added the full Sprint 12A storage foundation with seven new website-intelligence tables covering profiles, pages, assets, contacts, team members, services, and pricing/packages with provenance + confidence fields.
- Implemented model/repository contracts plus extraction metadata constants, then added a passing feature test to verify deterministic persistence across all core website-intelligence entities.

---

## Sprint 12B - Agent Crawl & Extraction Pipeline
**Status:** Done

### Scope
- Expand agent workflow to ingest a website URL and run a staged extraction pipeline:
  Crawl -> Extract -> Normalize -> Persist -> Validate.
- Implement extraction services for:
  - design intelligence (colors, typography, layout patterns, reusable components),
  - content intelligence (company profile, value proposition, tone, legal/trust content),
  - structured business data (contact details, team members, services, pricing/packages),
  - asset/link intelligence (logo variants, media URLs, download links, internal/external map).
- Add graceful fallback behavior for missing or low-signal sections while still producing partial usable profiles.
- Add crawl safety controls (domain restriction, depth limits, file-size/content-type guards, timeout constraints).

### Implementation Files
- `app/Agents/BriefAgent.php`
- `app/Services/WebsiteIntelligence/WebsiteCrawlerService.php`
- `app/Services/WebsiteIntelligence/WebsiteContentExtractionService.php`
- `app/Services/WebsiteIntelligence/WebsiteDesignExtractionService.php`
- `app/Services/WebsiteIntelligence/WebsiteAssetCatalogService.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceRepository.php`

### Completion Criteria
- Agent can ingest a provided website URL and persist a usable intelligence profile without manual copy/paste.
- Stored profile includes design, brand/company details, contacts, team, services, pricing/packages, assets, and site architecture map.
- Pipeline handles partial/missing data gracefully and records extraction confidence.
- Security and performance constraints prevent runaway scans and unsupported-content failures.

### Delivery Notes
- Prefer deterministic extraction transforms over free-form summaries where structured fields are required.
- Instrument extraction stages to capture timings and failure points for operational debugging.

### Completion Summary
- Added a production-safe website intelligence ingestion pipeline (crawl -> extract -> normalize -> persist -> validate) with domain/depth/page/time constraints and graceful partial-data handling.
- Integrated BriefAgent with persisted website intelligence context (design, content, assets, contacts, services, packages, and crawl diagnostics) and validated behavior with passing ingestion + webhook regression tests.

---

## Sprint 12C - Access API, Rebuild Payload Contract, and Test Coverage
**Status:** Done

### Scope
- Expose normalized website intelligence via API for downstream systems that generate redesign/rebuild briefs.
- Define response contracts that provide:
  - full profile view,
  - section-by-section intelligence blocks,
  - filtered payloads suitable for prompt generation and implementation planning.
- Add feature tests for ingestion, persistence integrity, retrieval contract stability, and error handling.
- Add validation and response shaping to ensure backward-safe evolution of the contract as extraction improves.

### Implementation Files
- `app/Http/Controllers/Api/WebsiteIntelligenceController.php`
- `routes/api.php`
- `tests/Feature/WebsiteIntelligenceIngestionPipelineTest.php`
- `tests/Feature/WebsiteIntelligenceApiContractTest.php`

### Completion Criteria
- Downstream consumer can request a normalized payload and receive sufficient structured context to design/develop a new website.
- API responses are stable, explicit, and include provenance/confidence metadata for key fields.
- Automated tests cover successful ingestion flow, contract shape, and graceful failure modes for invalid/partial sources.

### Delivery Notes
- Version the API contract from day one to protect integrations as new intelligence fields are introduced.
- Keep response structures predictable and explicit to reduce prompt-generation ambiguity.

### Completion Summary
- Added website-intelligence retrieval APIs for profile listing and normalized profile payload delivery, with section filtering and validation/error handling to support downstream rebuild workflows.
- Added API contract coverage for index/show/filter/not-found flows, then verified compatibility by running passing ingestion pipeline and brief webhook regression tests.

---

## Sprint 13A - Extended Web Intelligence Schema & Contracts
**Status:** Done

### Scope
- Expand website intelligence persistence schema to capture deeper fields across brand, design system, content architecture, SEO, CRO, technical/accessibility, compliance, and change tracking.
- Introduce normalized structures for:
  - brand + messaging (`brand_voice_traits`, `messaging_pillars`, `taglines`, `value_props`, `usp_statements`),
  - design tokens (`color_roles`, `typography_scale`, `spacing_scale`, `radius_tokens`, `shadow_tokens`, component variants),
  - navigation and IA (`header_nav_structure`, `footer_nav_structure`, `breadcrumb_patterns`, `internal_link_graph`, `orphan_pages`, click depth metrics),
  - SEO/meta (`title_tags`, `meta_descriptions`, `canonical`, `robots`, OG/Twitter, schema.org blocks, heading hierarchy),
  - CRO/commercial (`cta_library`, form inventory, trust signals, package comparison matrix, upsell paths, guarantees),
  - technical/compliance (`tech_stack_fingerprint`, performance/accessibility flags, privacy/terms/cookie policy coverage),
  - change tracking (`first_seen_at`, `last_seen_at`, `content_hash`, `change_type`, `change_severity`, `snapshot_version`).
- Define stable API contracts for each new section to preserve downstream rebuild prompt compatibility.

### Implementation Files
- `database/migrations/*_add_extended_web_intelligence_fields_to_website_intelligence_profiles_table.php`
- `database/migrations/*_create_website_intelligence_navigation_maps_table.php`
- `database/migrations/*_create_website_intelligence_seo_signals_table.php`
- `database/migrations/*_create_website_intelligence_conversion_signals_table.php`
- `database/migrations/*_create_website_intelligence_technical_signals_table.php`
- `database/migrations/*_create_website_intelligence_compliance_signals_table.php`
- `database/migrations/*_create_website_intelligence_change_log_table.php`
- `app/Models/WebsiteIntelligenceProfile.php`
- `app/Models/WebsiteIntelligenceNavigationMap.php`
- `app/Models/WebsiteIntelligenceSeoSignal.php`
- `app/Models/WebsiteIntelligenceConversionSignal.php`
- `app/Models/WebsiteIntelligenceTechnicalSignal.php`
- `app/Models/WebsiteIntelligenceComplianceSignal.php`
- `app/Models/WebsiteIntelligenceChangeLog.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceRepository.php`
- `tests/Feature/WebsiteIntelligenceStorageFoundationTest.php`

### Completion Criteria
- Extended schema stores all new field groups with provenance/confidence and queryable contracts.
- Migration strategy is backward-compatible for existing website intelligence records.
- Repository read/write contracts for all new groups are deterministic and testable.

### Delivery Notes
- Use dedicated tables for high-cardinality sections (SEO, navigation graph, change log), and JSON columns only where sparsity/flexibility is required.
- Include explicit field versioning in contract metadata to avoid breaking downstream consumers.

### Completion Summary
- Added Sprint 13A schema extensions for brand/messaging contract fields on profiles plus dedicated tables for navigation, SEO, conversion, technical, compliance, and change-log signals with short MySQL-safe index/constraint names.
- Implemented corresponding Eloquent/repository storage contracts and validated deterministic persistence with passing storage foundation tests and successful migration runs.

---

## Sprint 13B - Extraction Engine Expansion (Brand, SEO, CRO, Technical, Compliance)
**Status:** Done

### Scope
- Extend crawler and extraction services to detect and normalize the new intelligence groups introduced in Sprint 13A.
- Add extraction logic for:
  - brand/messaging cues from hero copy, headings, testimonials, and repeated phrases,
  - design system roles and component variants from CSS/DOM usage patterns,
  - SEO signals (meta/canonical/robots/OG/Twitter/schema/heading hierarchy),
  - CRO and content architecture (CTA taxonomy, forms, objection handling, template/section inventory),
  - technical/accessibility heuristics (stack signatures, image alt quality, missing labels, broken links),
  - legal/compliance presence and policy coverage,
  - snapshot/change intelligence with stable hashing and delta detection.
- Expand ingestion diagnostics to include per-section extraction status (`complete`, `partial`, `missing`) and quality scores.

### Implementation Files
- `app/Services/WebsiteIntelligence/WebsiteCrawlerService.php`
- `app/Services/WebsiteIntelligence/WebsiteContentExtractionService.php`
- `app/Services/WebsiteIntelligence/WebsiteDesignExtractionService.php`
- `app/Services/WebsiteIntelligence/WebsiteAssetCatalogService.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceIngestionService.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceRepository.php`
- `app/Agents/BriefAgent.php`
- `tests/Feature/WebsiteIntelligenceIngestionPipelineTest.php`

### Completion Criteria
- Ingestion pipeline captures and persists extended field groups with graceful fallback for low-signal pages.
- Runtime feedback includes section-level extraction coverage and stored-record counts for each new intelligence domain.
- Performance and safety controls remain stable under larger crawl payloads.

### Delivery Notes
- Keep extraction deterministic and confidence-scored; avoid opaque free-form summaries when structured signals are available.
- Add source evidence references (URL + selector/path + snippet) for high-impact signals used in rebuild strategy decisions.

### Completion Summary
- Expanded crawl/extraction + ingestion orchestration to capture and persist brand profile signals, design-system profile fields, navigation maps, SEO/technical/compliance signal records, conversion cues, and snapshot-based change-log entries.
- Added section-level coverage diagnostics and richer runtime feedback/storage counts in brief responses and tester UI, then validated with passing ingestion, storage, API contract, and webhook regression tests.

---

## Sprint 13C - API Surface, Rebuild Payload Profiles, and Quality Gates
**Status:** Done

### Scope
- Extend website intelligence APIs to serve:
  - full expanded profile payload,
  - targeted profile slices by use case (`design_rebuild`, `seo_rebuild`, `conversion_rebuild`, `technical_remediation`),
  - delta payloads for changed content/signal tracking between crawl snapshots.
- Add quality gates for payload readiness:
  - minimum brand/context coverage,
  - minimum SEO signal completeness,
  - minimum conversion architecture completeness,
  - minimum provenance/confidence threshold for mission-critical fields.
- Add tester/dashboard feedback panels for expanded section health and readiness scores.

### Implementation Files
- `app/Http/Controllers/Api/WebsiteIntelligenceController.php`
- `routes/api.php`
- `resources/views/tools/brief-tester.blade.php`
- `app/Http/Controllers/Api/BriefWebhookController.php`
- `tests/Feature/WebsiteIntelligenceApiContractTest.php`
- `tests/Feature/BriefWebhookTest.php`
- `tests/Feature/WebsiteIntelligencePayloadReadinessTest.php`

### Completion Criteria
- API responses can deliver both comprehensive and purpose-specific rebuild payloads with stable contracts.
- Readiness gates prevent low-signal payloads from being treated as production-ready rebuild inputs.
- Automated tests validate contract shape, readiness gating, and delta payload behavior.

### Delivery Notes
- Introduce explicit payload profile versioning (`profile_contract_version`) to protect consumers as schema grows.
- Keep route/query patterns consistent with existing website intelligence endpoints for operational simplicity.

### Completion Summary
- Extended website intelligence APIs with payload profiles (`full`, `design_rebuild`, `seo_rebuild`, `conversion_rebuild`, `technical_remediation`), readiness gate reporting, and a snapshot delta endpoint for change-log comparison.
- Added readiness-oriented tester feedback and expanded contract tests (including delta/readiness assertions) to validate stable API shape and rebuild readiness behavior.

---

## Sprint 14 - Brief Tester Client Publish Experience
**Status:** Done

### Scope
- Add a publish action on `tools/brief-tester` that opens a client-facing page for the generated brief.
- Render key findings, score signals, and recommendations in a clear, presentation-ready format.

### Implementation Files
- `app/Http/Controllers/BriefClientReportController.php`
- `routes/web.php`
- `resources/views/tools/brief-tester.blade.php`
- `resources/views/client/brief-report.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Completion Summary
- Added a publish flow from brief tester to a dedicated client report route keyed by `submission_id`, using persisted `brief_submissions` data.
- Delivered a client-facing report layout with findings score, signal highlights, and actionable recommendations, with feature coverage for route rendering.

---

## Sprint 15 - Client Homepage Preview MVP
**Status:** Done

### Scope
- Deliver Phase 1 MVP for a client-facing homepage concept preview generated from brief findings.
- Embed preview directly on the published client brief page and provide a standalone preview page endpoint.

### Implementation Files
- `database/migrations/2026_04_30_114200_add_preview_fields_to_brief_submissions_table.php`
- `app/Models/BriefSubmission.php`
- `app/Services/BriefPreview/HomepagePreviewComposer.php`
- `app/Http/Controllers/BriefClientReportController.php`
- `app/Http/Controllers/BriefPreviewPageController.php`
- `app/Http/Controllers/Api/BriefPreviewGenerateController.php`
- `routes/web.php`
- `routes/api.php`
- `resources/views/client/brief-report.blade.php`
- `resources/views/client/brief-preview.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Completion Summary
- Added deterministic homepage preview generation with persisted `preview_payload`/`preview_generated_at`, plus a standalone preview page for embedded rendering.
- Embedded the homepage concept iframe on the published brief page and added feature coverage for preview rendering and generation endpoint behavior.

---

## Sprint 16 - Website-Intelligence-Aware Client Preview
**Status:** Done

### Scope
- Upgrade homepage preview generation to incorporate existing website intelligence (content snippets, assets, services, and design cues) rather than generic-only mock content.
- Render those existing content/design inputs directly in the preview to show continuity from current site to proposed redesign direction.

### Implementation Files
- `app/Services/BriefPreview/HomepagePreviewComposer.php`
- `resources/views/client/brief-preview.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Completion Summary
- Extended preview composition to hydrate from `website_intelligence_feedback.profile_id` and pull persisted profile context (pages, assets, services, packages, brand/design signals) into preview payload sections.
- Updated the preview UI to display sourced logo/hero assets, service/package showcases, and explicit existing-content/design-input blocks with passing feature coverage.

---

## Sprint 17 - Freshly Designed Goal-Optimized Client Preview
**Status:** Done

### Scope
- Upgrade the client preview from a structured concept into a freshly designed homepage prototype that:
  - preserves continuity with existing site content/assets/brand cues,
  - applies extracted color and typography tokens as an actual visual system,
  - transforms layout and messaging to directly support brief goals and audit findings.
- Introduce a deterministic design synthesis pipeline that maps website intelligence + brief strategy into a bespoke homepage section plan (hero, trust, offer architecture, proof, objection handling, CTA cadence).
- Add explicit change-intent metadata per section to show how each redesign decision improves conversion clarity, trust, and goal completion versus the current site.

### Implementation Files
- `app/Services/BriefPreview/HomepagePreviewComposer.php`
- `app/Services/BriefPreview/HomepageDesignSynthesisService.php` (new)
- `app/Services/BriefPreview/HomepageThemeTokenResolver.php` (new)
- `app/Services/BriefPreview/HomepageCopyTransformationService.php` (new)
- `app/Http/Controllers/BriefPreviewPageController.php`
- `app/Http/Controllers/Api/BriefPreviewGenerateController.php`
- `resources/views/client/brief-preview.blade.php`
- `tests/Feature/BriefWebhookTest.php`
- `tests/Feature/BriefPreviewDesignSynthesisTest.php` (new)

### Completion Criteria
- Preview applies extracted branding as runtime theme tokens:
  - primary/secondary/supporting colors,
  - typography roles (display/headline/body),
  - spacing/radius/shadow defaults with safe fallbacks.
- Homepage output is materially redesigned (not generic-template repetition), with section order and copy strategy chosen from:
  - brief goals,
  - existing website audit risks,
  - extracted existing content and services/packages.
- Every major section includes a hidden machine-readable `improvement_intent` payload and a visible short rationale tying the redesign to business outcomes.
- Existing assets are reused intentionally (logo/hero/supporting imagery) with graceful fallback when assets are missing or low quality.
- Preview generation remains deterministic and cached in `preview_payload`; regeneration produces stable structure for identical inputs.

### Delivery Notes
- Keep synthesis deterministic first; avoid non-deterministic AI-only rendering in this sprint.
- Use strict sanitization and allowlisted style token mapping to avoid unsafe inline style injection.
- Preserve client-facing clarity: “proposed redesign based on current site intelligence + growth goals.”
- Prefer modular Blade partials for each homepage section so future device variants (mobile-first preview) can be added without rewriting the full template.

### Test Plan
- Add feature tests that validate:
  - theme token extraction and fallback behavior,
  - goal-to-section mapping (e.g., conversion goal implies stronger CTA/trust sequence),
  - existing content transformation (source snippet -> improved section copy),
  - preview payload contract stability for downstream tooling.
- Add regression assertions to ensure Sprint 16 data continuity still appears (content/asset/design provenance).

### Completion Summary
- Added deterministic Sprint 17 synthesis services for runtime theme token resolution, goal-aware copy transformation, and section-level redesign intent planning, then integrated them into homepage preview composition.
- Updated the client preview renderer to apply extracted design tokens and expose visible + machine-readable `improvement_intent` rationale per section, with passing feature coverage for theme/intents contract behavior.

---

## Sprint 18 - Real-Time Preview Edit Chat
**Status:** Done

### Scope
- Add a chat interface adjacent to the embedded homepage preview so users can request live content/style changes.
- Apply requested edits to persisted `preview_payload` and automatically re-render the preview iframe in real time.

### Implementation Files
- `app/Services/BriefPreview/HomepagePreviewChatEditService.php` (new)
- `app/Http/Controllers/Api/BriefPreviewChatUpdateController.php` (new)
- `routes/api.php`
- `resources/views/client/brief-report.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Completion Summary
- Added a preview chat update API that validates requests, mutates persisted preview payload fields (headline/subheadline/CTAs/colors/tone), and returns a refreshed preview URL.
- Added a live “Preview Edit Chat” panel beside the embedded preview that sends change requests, appends chat status messages, and refreshes the iframe instantly after successful updates.

---

## Sprint 19 - Fluxora Brand Identity Rollout
**Status:** Done

### Scope
- Replace legacy public-facing ForgeAI brand presentation with Fluxora identity system.
- Apply updated naming, visual language, and pricing narrative for the primary website experience.

### Implementation Files
- `resources/views/layouts/app.blade.php`
- `resources/views/welcome.blade.php`
- `resources/views/pricing.blade.php`
- `resources/views/workflow.blade.php`
- `resources/views/livewire/project-intake-form.blade.php`
- `resources/views/client/brief-report.blade.php`

### Completion Summary
- Rolled out Fluxora branding across global layout, homepage, pricing, workflow, intake, and client brief presentation views, including updated typography stack and brand color tokens.
- Reframed on-site positioning and pricing language to emphasize engineered delivery, digital flow, and the declining-fee growth model.

---

## Sprint 20 - Fluxora Service Package Contract Update
**Status:** Done

### Scope
- Replace pricing-page package structure with the finalized Fluxora four-phase service model and add-on catalog.
- Align all plan economics, commitments, launch special terms, and supporting commercial messaging to the provided contract.

### Implementation Files
- `resources/views/pricing.blade.php`

### Completion Summary
- Rebuilt the pricing page with the exact Launch, Growth, Scale, and Legacy tiers (AUD ex. GST), including duration windows, monthly update limits, benefits, and best-fit positioning.
- Added complete core offering coverage, commercial highlights, optional add-ons, payment options, minimum commitment language, and first-20-clients launch special details.

---

## Sprint 21 - Launch-First Enrollment Enforcement
**Status:** Done

### Scope
- Enforce the commercial rule that all new clients must begin on Launch at both pricing and intake entry points.
- Ensure tier card messaging and intake submission data make the Launch-first pathway explicit and auditable.

### Implementation Files
- `resources/views/pricing.blade.php`
- `resources/views/livewire/project-intake-form.blade.php`
- `app/Livewire/ProjectIntakeForm.php`

### Completion Summary
- Updated pricing tier cards to position Launch as the mandatory starting plan, added direct Launch enrollment CTA, and labeled Growth/Scale/Legacy as progression phases.
- Added required Launch acknowledgment and fixed Launch plan selection in intake, with validated payload/transcript inclusion for downstream processing.
- Aligned brief webhook and BriefAgent `suggested_package` with the same four Fluxora phases plus `Custom`, added legacy-name normalization, webhook validation for `selected_plan`, Launch default on fallback/unknown values, and updated client brief investment copy to monthly phased pricing (AUD ex. GST) from the public pricing page.

---

## Sprint 22 - Admin Submission Review Dashboard
**Status:** Done

### Scope
- Build a protected admin page for site admins to review intake submissions and generated brief snapshots in one place.
- Surface key metadata (submission ID, client/business info, goals/transcript snippets, and brief highlights) for quick operational triage.

### Implementation Files
- `app/Http/Middleware/EnsureAdminAccess.php`
- `bootstrap/app.php`
- `config/admin.php`
- `app/Http/Controllers/AdminSubmissionDashboardController.php`
- `routes/web.php`
- `resources/views/admin/submissions.blade.php`
- `tests/Feature/AdminSubmissionDashboardTest.php`

### Completion Summary
- Added a key-gated `/admin/submissions` dashboard that loads recent `brief_submissions` and presents intake plus brief summary fields in a review-friendly admin layout.
- Added feature coverage for access control (forbidden without key) and successful rendering of submission/brief data when a valid admin key is provided.

---

## Sprint 23 - Phase 1 Launch Readiness Core
**Status:** Done

### Scope
- Replace shared-key admin access with authenticated role-based access control for admin and tools surfaces.
- Add Phase 1 launch-critical legal/support/billing foundations (legal routes/pages, persisted contact flow, Stripe checkout session + signed webhook ingestion, billing records).
- Add rate-limiting and test coverage for new support and billing security workflows.
- Complete account lifecycle for operations (password reset + email verification) and add authenticated Stripe billing portal access.

### Implementation Files
- `app/Http/Middleware/EnsureAdminAccess.php`
- `app/Http/Controllers/Auth/LoginController.php`
- `routes/web.php`
- `routes/api.php`
- `app/Http/Controllers/ContactSubmissionController.php`
- `app/Http/Controllers/Billing/StripeCheckoutSessionController.php`
- `app/Http/Controllers/Api/StripeWebhookController.php`
- `database/migrations/2026_05_04_105000_add_role_to_users_table.php`
- `database/migrations/2026_05_04_105100_create_contact_submissions_table.php`
- `database/migrations/2026_05_04_105200_create_billing_tables.php`
- `resources/views/auth/login.blade.php`
- `resources/views/contact.blade.php`
- `resources/views/pricing.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/legal/*`
- `app/Mail/*`
- `tests/Feature/AdminSubmissionDashboardTest.php`
- `tests/Feature/ContactSubmissionTest.php`
- `tests/Feature/StripeWebhookTest.php`

### Completion Summary
- Replaced insecure key-based admin access with authenticated + verified role checks, added password reset and email-verification flows, and protected internal tools/admin routes with throttle hardening on high-risk APIs.
- Implemented legal compliance pages, persisted support intake with outbound notifications, Stripe checkout + customer portal sessions, and queued Stripe webhook processing with retry/failure event tracking.

---

## Sprint 24 - Client Portal & Self-Service Operations
**Status:** In Progress

### Scope
- Build an authenticated client portal where clients can view current stage/month, billing state, support history, and delivery artifacts.
- Add client-safe account controls for profile updates, billing portal launch, and support request tracking.
- Ensure strict client data isolation (each client only sees their own records).

### Implementation Files
- `routes/web.php`
- `app/Http/Controllers/Client/*`
- `resources/views/client/portal/*.blade.php`
- `app/Models/*` (relationship updates as needed)
- `app/Policies/*`
- `tests/Feature/ClientPortalTest.php`

### Completion Criteria
- Authenticated clients can access a dedicated `/client/portal` experience with their current lifecycle status.
- Client billing and support context render accurately without exposing other clients.
- Feature tests cover access control, visibility boundaries, and key portal actions.

### Delivery Notes
- Prefer policy-driven authorization over controller-only checks.
- Keep portal navigation minimal and focused on account health, current month, and actions.

---

## Sprint 25 - Billing Reliability (Dunning, Recovery, Reconciliation)
**Status:** Done

### Scope
- Implement dunning workflows for failed payments (retry tracking, grace windows, at-risk state transitions, recovery path).
- Add operational reconciliation views for invoice/payment mismatches and manual resolution notes.
- Add client-visible billing timeline entries for payment events and account-impacting outcomes.

### Implementation Files
- `app/Jobs/*Billing*`
- `app/Http/Controllers/Billing/*`
- `app/Models/Billing*`
- `database/migrations/*_add_billing_recovery_fields_*.php`
- `resources/views/admin/clients.blade.php`
- `resources/views/client/portal/*.blade.php`
- `tests/Feature/BillingDunningFlowTest.php`

### Completion Criteria
- Failed payment events transition clients through deterministic states (`active` -> `at_risk` -> `paused/cancelled` or recovered).
- Admins can identify and resolve reconciliation exceptions with audit notes.
- Automated tests validate retries, recovery, and terminal failure handling.

### Delivery Notes
- Keep state transitions explicit and timestamped; avoid implicit status drift.
- Ensure Stripe webhook idempotency remains intact as retry logic expands.

### Completion Summary
- Added deterministic dunning lifecycle handling from Stripe invoice events (failed -> at risk/paused with grace tracking; paid -> recovery to active with reconciliation resolution) and persisted billing recovery metadata across customer and invoice records.
- Delivered admin reconciliation controls and a client-facing billing timeline with account-impact messaging, then validated behaviors with dedicated billing and client portal feature tests.

---

## Sprint 26 - Delivery Workflow Engine (SLA, Tasks, Milestones)
**Status:** Done

### Scope
- Add structured project operations: client stage tasks, owners, due dates, SLA clocks, and milestone checklists.
- Tie monthly stage progression to operational completion signals instead of manual interpretation.
- Surface delivery health in both admin and client views (blocked, in-progress, completed).

### Implementation Files
- `database/migrations/*_create_client_delivery_workflows_*.php`
- `app/Models/ClientWorkflow*.php`
- `app/Http/Controllers/Admin/*Workflow*`
- `resources/views/admin/clients.blade.php`
- `resources/views/client/portal/*.blade.php`
- `tests/Feature/ClientWorkflowLifecycleTest.php`

### Completion Criteria
- Every managed client has a visible operational checklist for the current stage/month.
- Admins can assign and close milestone items with timestamps and notes.
- SLA and overdue states are visible and test-covered.

### Delivery Notes
- Use named constants/enums for task states and SLA levels.
- Keep workflow schema modular for future automation and reporting integrations.

### Completion Summary
- Added a persisted client workflow engine with milestone/task records, owner assignment, due dates, SLA states, admin update controls, client-scoped visibility, and stage-advancement gates tied to milestone completion + overdue checks.
- Implemented automatic overdue SLA flagging, admin/client workflow health summaries, and comprehensive feature coverage for workflow updates, ownership boundaries, advancement eligibility, and blocked progression behavior.

---

## Sprint 27 - Governance Hardening (Audit Trail + Override Controls)
**Status:** Done

### Scope
- Implement immutable audit logging for admin actions (status changes, stage updates, payment overrides, note edits, access-sensitive actions).
- Introduce stricter override controls (required reason + role guardrails + optional two-step approval mode).
- Add audit visibility panels in admin interfaces for incident tracing.

### Implementation Files
- `database/migrations/*_create_admin_audit_logs_table.php`
- `app/Models/AdminAuditLog.php`
- `app/Services/AdminAuditLogger.php`
- `app/Http/Middleware/*`
- `app/Http/Controllers/Admin/*`
- `resources/views/admin/*.blade.php`
- `tests/Feature/AdminAuditTrailTest.php`

### Completion Criteria
- All privileged admin mutations create durable audit records with actor, target, action, and before/after context.
- Payment override operations enforce reason capture and role-based restrictions.
- Audit records are queryable from admin UI and covered by feature tests.

### Delivery Notes
- Minimize PII leakage inside audit payloads; log identifiers and deltas, not full sensitive blobs.
- Keep audit write path resilient and non-blocking for critical business actions.

### Completion Summary
- Added immutable admin audit logging with durable action records (actor, target, before/after state, metadata) and wired audit events into privileged mutations across account updates, billing reconciliation, workflow updates, stage advancement, and payment override actions.
- Hardened payment override governance with admin-only restriction, explicit acknowledgement requirements, optional two-step approval mode (request + separate admin approval), audit visibility in admin UI, and feature coverage for blocked/approved paths.

---

## Sprint 28 - Communications Automation Completion
**Status:** Done

### Scope
- Expand transactional communications to full lifecycle triggers: onboarding, monthly kickoff, asset request reminders, milestone completion, payment-risk alerts, and closure confirmations.
- Add notification preference controls and contact channel priorities.
- Add delivery and billing communication templates with deterministic trigger conditions.

### Implementation Files
- `app/Mail/*`
- `app/Notifications/*`
- `app/Jobs/*Notification*`
- `resources/views/emails/*.blade.php`
- `database/migrations/*_create_client_notification_preferences_table.php`
- `tests/Feature/ClientCommunicationsLifecycleTest.php`

### Completion Criteria
- Critical lifecycle events trigger the correct communication template and audience.
- Admins can see latest communication outcomes per client.
- Tests validate trigger conditions and failure fallbacks.

### Delivery Notes
- Route all outbound notifications through queue-backed jobs for reliability.
- Include idempotency guards to prevent duplicate sends on retried events.

### Completion Summary
- Implemented lifecycle communications across onboarding, monthly kickoff, milestone completion, payment-risk, and account-closure events with a shared `ClientLifecycleNotifier` and reusable email template.
- Added client-managed notification preferences (with persisted defaults) in the client portal, wired a secure update endpoint, and covered communication triggers and preference updates with feature tests.

---

## Sprint 29 - Production Observability, Backup, and Recovery Runbook
**Status:** Done

### Scope
- Add production alerting for queue lag, webhook failures, mail failures, and critical billing anomalies.
- Implement backup scheduling and restore verification workflow.
- Document and test operational runbooks for incident response and recovery.

### Implementation Files
- `app/Console/Commands/*`
- `routes/console.php`
- `config/logging.php`
- `app/Jobs/*`
- `docs/runbooks/*.md`
- `tests/Feature/OperationalReadinessSmokeTest.php`

### Completion Criteria
- Critical failure conditions produce actionable alerts.
- Backups run on schedule and restore checks are validated.
- Runbook steps are executable and verified in a rehearsal environment.

### Delivery Notes
- Prefer health signals that are measurable and alert-threshold based.
- Keep recovery steps deterministic and assignable to on-call roles.

### Completion Summary
- Added measurable production health checks for queue lag, webhook failures, mail failures, and billing risk anomalies with durable `operational_alerts` persistence, automated resolution marking, and dedicated `operations_alerts` logging output.
- Implemented scheduled operational backup snapshot plus restore-verification commands, documented incident/backup recovery procedures in a runbook, and validated the workflow with operational smoke tests.

---

## Sprint 30 - Launch Command Center Metrics
**Status:** Done

### Scope
- Deliver a launch operations dashboard with KPIs: active clients, stage distribution, MRR proxy, at-risk accounts, failed payment rate, SLA compliance, and override volume.
- Add time-window filtering and lightweight trend indicators for weekly and monthly operations review.
- Ensure all metrics derive from persisted operational events, not ad-hoc calculations in views.

### Implementation Files
- `app/Http/Controllers/Admin/LaunchMetricsController.php`
- `app/Services/OperationsMetrics/*`
- `resources/views/admin/launch-metrics.blade.php`
- `routes/web.php`
- `tests/Feature/LaunchMetricsDashboardTest.php`

### Completion Criteria
- Leadership can assess launch health from one dashboard without manual spreadsheet reconciliation.
- Metrics update reliably from production data sources with clear definitions.
- Feature tests validate metric contract and rendering access controls.

### Delivery Notes
- Define metric formulas explicitly and version them for future contract stability.
- Keep dashboard performant with query scoping and aggregation caching where needed.

### Completion Summary
- Delivered a new admin launch command center at `/admin/launch-metrics` backed by `LaunchMetricsService`, with KPI computation sourced from persisted billing customers, invoices, workflow items, and override request timestamps.
- Added weekly/monthly window filtering, trend deltas against the prior window, stage distribution visualization, metric definitions, and feature coverage for metric rendering and role-based access controls.

---

## Sprint 31 - Slow Background Brief Crawl, Live Publish Page, and Completion Email
**Status:** Done

### Scope
- Run BriefAgent crawl + analysis as a slow, resilient background job to reduce WAF/rate-limit blocking risk.
- Redirect users immediately to a published results page after job creation, even while processing continues in the background.
- Keep the published page live with job status, progress, and automatic transition to full results when processing completes.
- Send a completion email to the user-provided address containing the published results link.
- Add deterministic ETA/time-remaining calculations so the progress text/bar reflects realistic remaining crawl + analysis duration.

### Implementation Files
- `app/Agents/BriefAgent.php`
- `app/Jobs/*Brief*`
- `app/Services/WebsiteIntelligence/WebsiteCrawlerService.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceIngestionService.php`
- `app/Services/WebsiteIntelligence/WebsiteIntelligenceRepository.php`
- `app/Http/Controllers/Api/BriefWebhookController.php`
- `app/Http/Controllers/Api/BriefStatusController.php` (new)
- `app/Http/Controllers/BriefClientReportController.php`
- `app/Events/*Brief*`
- `app/Listeners/*Brief*`
- `app/Mail/*Brief*`
- `database/migrations/*_create_brief_jobs_table.php`
- `database/migrations/*_add_async_brief_fields_to_brief_submissions_table.php`
- `routes/api.php`
- `routes/web.php`
- `resources/views/client/brief-report.blade.php`
- `resources/views/tools/brief-tester.blade.php`
- `tests/Feature/BriefWebhookTest.php`
- `tests/Feature/BriefAsyncLifecycleTest.php` (new)
- `tests/Feature/BriefCompletionEmailTest.php` (new)

### Completion Criteria
- Submitting a brief starts an async job, returns/redirects to a stable published report URL immediately, and does not block on crawl completion.
- Published page auto-updates status/progress and automatically renders final report content when the background job reaches a terminal success state.
- ETA/time-remaining output is continuously recalculated from live throughput + remaining workload and remains stable (no negative values or extreme oscillation).
- WAF/rate-limit signals trigger adaptive slowdown/backoff/cooldown behavior instead of burst retries.
- Exactly one completion email is delivered per job terminal outcome, containing a working results URL.
- Feature tests cover lifecycle transitions, redirect behavior, live status contract, ETA field integrity, and email idempotency.

### Delivery Notes
- Keep per-domain crawl concurrency conservative (`1`) with strict request pacing and jittered backoff to minimize blocker frequency.
- Use explicit job states (`queued`, `running`, `cooldown`, `analyzing`, `completed`, `partial`, `failed`) with checkpointed persistence for restart safety.
- Compute ETA from moving-average throughput plus cooldown penalties and expose both remaining seconds and confidence level.
- Prefer event-driven UI updates (broadcast/SSE) with polling fallback for reliability.
- Protect published report routes with non-guessable identifiers/tokens to avoid leaking client data.

### Step Progress
- **Step 1 - Async lifecycle foundation:** Done
  Added persisted async job tracking (`brief_jobs`) and submission lifecycle fields, then moved brief generation into a queue job with backward-compatible webhook responses.
  Added a live status API and published report polling UI so users can be redirected immediately while background generation continues.
- **Step 2 - Completion email delivery:** Done
  Added a terminal-state completion mailer with published-results link payload and status-aware messaging for completed/partial/failed outcomes.
  Added idempotent send guards persisted on both job and submission records, plus passing feature coverage for link correctness and duplicate-send prevention.
- **Step 3 - ETA and remaining-time accuracy contract:** Done
  Added deterministic ETA estimation with confidence levels (`low`/`medium`/`high`) backed by intake complexity, elapsed-time blending, and progress-phase transitions.
  Exposed ETA confidence on status APIs/UI and updated async lifecycle handling so published pages auto-show remaining time with confidence while crawling/analyzing runs.
- **Step 4 - Adaptive throttling and cooldown visibility:** Done
  Added crawler-side blocker detection for 429/503 and WAF signatures, adaptive cooldown backoff with jittered request pacing, and telemetry for blocked/cooldown events.
  Propagated cooldown telemetry into brief job lifecycle (`cooldown` state + ETA penalties), status API payloads, and live published-page messaging so rate-limited runs are visibly explained.
- **Step 5 - Published link security and failure terminalization:** Done
  Enforced published-report token validation (`t`) for tokenized submissions and switched webhook/email published links to include the secure token parameter.
  Added explicit queue failure handling on `ProcessBriefSubmission` to mark `failed` terminal state, persist failure diagnostics, and send a single completion email with the tokenized published link.
- **Step 6 - Lifecycle observability transitions:** Done
  Added structured `brief.job.transition` logs for queued, crawl start, cooldown, analyzing, completed, failure, and completion-email phases with job status, progress, ETA, and cooldown context.
  This gives deterministic operational traceability for blocker analysis, stuck-job diagnosis, and completion auditability without manual log reconstruction.

---

## Sprint 32 - First Iteration Generation from Brief Intelligence
**Status:** Done

### Scope
- Generate a first web design iteration payload from completed brief + preview + website intelligence inputs.
- Persist iteration output on `brief_submissions` and expose a dedicated client page for Iteration 1.
- Provide an explicit generation endpoint and link from the published brief report.

### Implementation Files
- `database/migrations/2026_05_05_220100_add_iteration_fields_to_brief_submissions_table.php`
- `app/Models/BriefSubmission.php`
- `app/Services/BriefPreview/HomepageIterationComposer.php` (new)
- `app/Jobs/ProcessBriefSubmission.php`
- `app/Http/Controllers/BriefIterationPageController.php` (new)
- `app/Http/Controllers/Api/BriefIterationGenerateController.php` (new)
- `routes/web.php`
- `routes/api.php`
- `resources/views/client/brief-iteration.blade.php` (new)
- `resources/views/client/brief-report.blade.php`
- `tests/Feature/BriefWebhookTest.php`

### Step Progress
- **Step 1 - Iteration persistence + composer:** Done
  Added `iteration_payload`/`iteration_generated_at` persistence and implemented `HomepageIterationComposer` to derive Iteration 1 from the structured brief and deterministic preview synthesis.
  Wired async job completion to generate/store Iteration 1 automatically so completed crawls immediately produce a first design iteration artifact.
- **Step 2 - Iteration page + generation access:** Done
  Added token-protected `/briefs/{submissionId}/iteration-1` with fallback on-demand generation, plus an API generator endpoint and published-report link for direct access.
  Added feature coverage verifying token enforcement and Iteration 1 rendering, with all `BriefWebhookTest` cases passing.

---

## Sprint 33 - Payload-to-Code Website Generation Foundation
**Status:** Done

### Scope
- Define a deterministic `website build spec` contract from intake, brief, and preview payloads.
- Add persistence for website generation lifecycle state, versions, and artifact metadata.
- Establish deterministic local artifact paths for generated client websites.

### Implementation Files
- `database/migrations/*_add_website_generation_fields_to_brief_submissions_table.php`
- `database/migrations/*_create_website_generation_runs_table.php`
- `app/Models/BriefSubmission.php`
- `app/Models/WebsiteGenerationRun.php` (new)
- `app/Services/WebsiteGeneration/WebsiteBuildSpecComposer.php` (new)
- `app/Services/WebsiteGeneration/WebsiteArtifactPathResolver.php` (new)

### Completion Criteria
- A submission can produce a normalized build spec from payload data with deterministic structure.
- Build spec and lifecycle metadata are persisted with version support.
- Local artifact root is deterministic (e.g. `storage/generated-sites/{submission_id}/v{n}/`).

### Step Progress
- **Step 1 - Build spec contract and persistence:** Done
  Added website-generation persistence fields on `brief_submissions` and a dedicated `website_generation_runs` table for versioned build-spec and run metadata tracking.
  Added `WebsiteBuildSpecComposer` to deterministically map intake/brief/preview payloads into routes, homepage sections, design tokens, and requirements.
- **Step 2 - Local artifact path strategy:** Done
  Added `WebsiteArtifactPathResolver` with deterministic root/source/build/manifest paths under `storage/generated-sites/{submission_id}/v{n}`.
  Added unit coverage for build spec shape and artifact path determinism to lock the Sprint 33 contract before cloud orchestration work.

---

## Sprint 34 - Cursor Cloud Agent Code Generation Orchestration
**Status:** Done

### Scope
- Integrate Cursor Cloud Agent runtime to generate website code from the build spec.
- Support multi-agent topology for scaffold, implementation, QA/refinement, and fix passes.
- Persist cloud run identifiers, status, streaming summaries, and terminal diagnostics.

### Implementation Files
- `package.json` (add `@cursor/sdk`)
- `app/Jobs/GenerateClientWebsiteCode.php` (new)
- `app/Jobs/VerifyGeneratedWebsiteCode.php` (new)
- `app/Services/WebsiteGeneration/CursorCloudWebsiteGenerator.php` (new)
- `app/Services/WebsiteGeneration/AgentPromptFactory.php` (new)
- `app/Services/WebsiteGeneration/AgentRunPersistenceService.php` (new)

### Completion Criteria
- A submission can trigger cloud generation and transition through queued/running/completed/failed states.
- Multi-agent runs can execute sequentially (and parallelized where safe) against the same build spec.
- Agent/run identifiers and terminal outputs are persisted for diagnostics and replay.

### Step Progress
- **Step 1 - Cloud runtime wiring:** Done
  Added website-generation queue orchestration (`GenerateClientWebsiteCode`) with deterministic build-spec loading, version incrementing, run persistence, and submission lifecycle state updates.
  Added `CursorCloudWebsiteGenerator` with explicit cloud/simulated runtime mode metadata and persisted per-phase `agent_id`/`run_id` tracking for operational visibility.
- **Step 2 - Multi-agent execution graph:** Done
  Added phase prompt compilation (`scaffold`, `implementation`, `qa_refine`, `fix_pass`) and phase state persistence via `AgentPromptFactory` and `AgentRunPersistenceService`.
  Added post-generation verification job and API trigger endpoint (`POST /api/website-generate`) with passing feature coverage for run creation, phase refs, and terminal persistence.

---

## Sprint 35 - Materialization, Preview Serving, and Client Proposal Delivery
**Status:** Done

### Scope
- Save generated website code locally and expose it as the client’s proposed end website.
- Add admin controls for generate/regenerate/version selection and proposed-site preview routing.
- Ensure generated outputs are usable as a functioning website (build + serve strategy).

### Implementation Files
- `app/Services/WebsiteGeneration/GeneratedSiteMaterializer.php` (new)
- `app/Services/WebsiteGeneration/GeneratedSitePreviewService.php` (new)
- `app/Http/Controllers/AdminGeneratedWebsiteController.php` (new)
- `app/Http/Controllers/ClientGeneratedWebsiteController.php` (new)
- `resources/views/admin/submission-detail.blade.php`
- `resources/views/client/*generated-website*.blade.php` (new)
- `routes/web.php`
- `config/website_generation.php` (new)

### Completion Criteria
- Generated source/build artifacts are saved locally per submission and version.
- Admin and client can open a routed preview of the generated proposed website.
- Regeneration increments version and keeps prior versions accessible.

### Step Progress
- **Step 1 - Local artifact materialization:** Done
  Added `GeneratedSiteMaterializer` to write versioned `source/build` website artifacts and `artifact-manifest.json` under deterministic storage paths.
  Updated generation orchestration to persist materialized manifests and routed preview URLs on submission/run records after successful generation.
- **Step 2 - Proposed website delivery controls:** Done
  Added admin/client generated-website controllers and routes, including token-protected client preview delivery for versioned proposed websites.
  Added admin submission-page controls to trigger generation and open admin/client generated-website views, with passing feature coverage.

---

## Sprint 36 - Quality Gates, Security, and Reliability for Generated Websites
**Status:** Done

### Scope
- Add build/lint/smoke gates before marking generated website as proposal-ready.
- Add security and policy checks for generated code and content handling.
- Harden retries, timeouts, idempotency, and observability for unattended runs.

### Implementation Files
- `app/Services/WebsiteGeneration/WebsiteQualityGateService.php` (new)
- `app/Services/WebsiteGeneration/WebsiteSecurityScanService.php` (new)
- `app/Services/WebsiteGeneration/WebsiteGenerationMetricsService.php` (new)
- `app/Http/Controllers/AdminWebsiteGenerationMetricsController.php` (new)
- `resources/views/admin/website-generation-metrics.blade.php` (new)
- `tests/Feature/WebsiteGenerationPipelineTest.php` (new)
- `tests/Feature/GeneratedWebsitePublishTest.php` (new)

### Completion Criteria
- Proposal-ready state is only set after quality/security gates pass.
- Failures return actionable diagnostics and support safe re-run from last valid checkpoint.
- Dashboard visibility exists for runtime, failure modes, retries, and generation throughput.

### Step Progress
- **Step 1 - Automated quality/security gating:** Done
  Added `WebsiteQualityGateService` and `WebsiteSecurityScanService` and wired them into `VerifyGeneratedWebsiteCode` so generated websites must pass deterministic quality + security checks.
  Verification now marks submissions as `proposal_ready` only after passing gates, otherwise transitions run/submission state to `failed` with persisted gate-failure diagnostics.
- **Step 2 - Reliability and metrics:** Done
  Added `WebsiteGenerationMetricsService` with throughput, failure rate, proposal-ready count, and average-duration KPIs plus recent run visibility.
  Added admin metrics route/controller/view (`/admin/website-generation-metrics`) and feature coverage for pipeline verification, publish-token access, and metrics dashboard rendering.

---

## Sprint 37 - Website Generation Capacity Controls and Operational Guardrails
**Status:** Done

### Scope
- Add queue prioritization and concurrency controls to prevent website-generation overload.
- Add daily generation budget guardrails to control automated run spend and throughput risk.
- Add operational alerting and dashboard visibility for capacity-related blocking events.

### Implementation Files
- `config/website_generation.php`
- `app/Services/WebsiteGeneration/WebsiteGenerationOperationsGuardService.php` (new)
- `app/Services/WebsiteGeneration/WebsiteGenerationAlertService.php` (new)
- `app/Http/Controllers/Api/WebsiteGenerateController.php`
- `app/Http/Controllers/AdminGeneratedWebsiteController.php`
- `app/Jobs/GenerateClientWebsiteCode.php`
- `tests/Feature/WebsiteGenerationOrchestrationTest.php`

### Completion Criteria
- Dispatch requests are blocked when concurrent active runs exceed configured limits.
- Daily website-generation budget is enforced before queueing/execution and surfaced with actionable reason codes.
- Capacity guardrail events create persisted operational alerts and are visible in operations diagnostics.

### Step Progress
- **Step 1 - Capacity and budget guardrails:** Done
  Added `WebsiteGenerationOperationsGuardService` with configurable concurrent-run and daily-run budget checks wired into API/admin dispatch and job execution flow.
  Added queue prioritization through configurable website-generation queue routing and structured 429 responses for blocked dispatch attempts.
- **Step 2 - Alerting and operational visibility:** Done
  Added `WebsiteGenerationAlertService` to persist deduplicated `operational_alerts` on capacity/budget constraint triggers with contextual telemetry.
  Added feature coverage proving concurrency-limit blocking behavior and alert persistence, validating production-safe guardrail enforcement.

---

## Sprint 38 - Real Cursor Specialist-Agent Coordination for Production-Ready Website Generation
**Status:** Done

### Scope
- Replace simulated-only website generation with real Cursor Cloud Agent execution for production runs.
- Coordinate specialist agent passes for design implementation, conversion copy, marketing intent, and SEO quality.
- Preserve deterministic test behavior by keeping simulation mode available in test environments only.

### Implementation Files
- `scripts/run-cursor-website-agent.mjs` (new)
- `app/Services/WebsiteGeneration/CursorCloudWebsiteGenerator.php`
- `app/Services/WebsiteGeneration/AgentPromptFactory.php`
- `config/website_generation.php`

### Completion Criteria
- Non-test website generation runs invoke real Cursor agents when required credentials/config are present.
- Agent phase topology captures expert role prompts and persists run references per phase.
- Missing production runtime prerequisites fail fast with actionable diagnostics instead of silent fallback.

### Step Progress
- **Step 1 - Real Cursor runtime execution path:** Done
  Added a Node-based Cursor SDK runner invoked by `CursorCloudWebsiteGenerator` so non-test runs execute real cloud agents using repo/branch context and persisted phase metadata.
  Added explicit runtime prerequisites (`CURSOR_API_KEY` and cloud repo URL) with fail-fast error propagation to generation run/submission status.
- **Step 2 - Specialist agent collaboration prompts:** Done
  Expanded prompt topology with a dedicated `marketing_seo` phase and expert-role framing across implementation/QA/fix passes so design, content, marketing, and SEO concerns are coordinated in sequence.
  Added runtime config keys for model and cloud branch targeting to support production-grade orchestration control without code edits.

---

## Sprint 39 - Auto Repository Provisioning and Laravel Base Bootstrap for Generated Websites
**Status:** Done

### Scope
- Auto-provision a repository target for generated website code where configured.
- Bootstrap each generated website artifact with a fresh Laravel project base before generation passes.
- Feed per-submission repository context into Cursor cloud agent execution.

### Implementation Files
- `app/Services/WebsiteGeneration/WebsiteProjectProvisioner.php` (new)
- `app/Jobs/GenerateClientWebsiteCode.php`
- `app/Services/WebsiteGeneration/CursorCloudWebsiteGenerator.php`
- `app/Services/WebsiteGeneration/GeneratedSiteMaterializer.php`
- `config/website_generation.php`

### Completion Criteria
- Generation flow can scaffold a base Laravel project in the source artifact directory.
- Optional GitHub repo auto-creation can be enabled via configuration and persisted in run artifact manifest context.
- Cursor cloud generation can target the newly provisioned per-submission repository URL when present.

### Step Progress
- **Step 1 - Laravel base bootstrap provisioning:** Done
  Added `WebsiteProjectProvisioner` to deterministically prepare per-version source paths and run `composer create-project laravel/laravel` when no base project exists.
  Updated materialization to preserve compatibility outputs while also placing generated HTML into Laravel public context when the base project is present.
- **Step 2 - Optional GitHub repository auto-creation:** Done
  Added config-driven `gh repo create --source=. --push` provisioning with owner/visibility controls and explicit failure diagnostics when configuration is incomplete.
  Wired generation orchestration to pass provisioned repo URLs into Cursor cloud phases and persist provisioning metadata in run manifests.
