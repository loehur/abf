# Graph Report - abf_project  (2026-10-15)

## Corpus Check
- 193 files · ~240,896 words
- Verdict: corpus is large enough that graph structure adds value.

## Summary
- 3708 nodes · 5871 edges · 219 communities (172 shown, 44 thin omitted)
- Extraction: 96% EXTRACTED · 4% INFERRED · 0% AMBIGUOUS · INFERRED: 241 edges (avg confidence: 0.85)
- Token cost: 0 input · 0 output

## Graph Freshness
- Built from commit: `64aa1861`
- Run `git rev-parse HEAD` and compare to check if the graph is stale.
- Run `graphify update .` after code changes (no API cost).

## Community Hubs (Navigation)
- index-CSArsHmw.js
- index-p-wk9LOb.js
- abf_web_admin/src/App.vue
- validate_data.py
- cip/core.py
- slide_search_core.py
- Tailwind CSS Utility Reference
- .get
- DB
- store.js
- Brand Guidelines v1.0
- te
- ve
- Design
- Canvas Design System
- ProductsPage.vue
- MediaPage.vue
- Prerequisites
- spacing
- search_stack
- design_system.py
- Form & Input Components
- Tailwind CSS Responsive Design
- CategoriesPage.vue
- Typography Specifications
- TestTailwindConfigGenerator
- test_data_contracts.py
- test_design_system_mode.py
- Logo Usage Rules
- Component Specifications
- html-token-validator.py
- shadcn/ui Accessibility Patterns
- search
- logo/core.py
- scripts/core.py
- BM25
- wl
- useCatalog.js
- Asset Approval Checklist
- Logo AI Prompt Engineering
- Color Palette Management
- CIP Deliverable Guide
- States and Variants
- UI Styling Skill
- Workflow
- Ea
- Design System
- radius
- Tailwind CSS Customization
- oi
- Controller
- abf_web/src/App.vue
- TailwindConfigGenerator
- s
- generate-slide.py
- Routing by Task Type
- fontSize
- shadcn/ui Theming & Customization
- o
- B
- Media
- Asset Organization Guide
- Primary Color Meanings
- Core Logo Types
- fetch-background.py
- gray
- color
- BannersPage.vue
- MediaManager
- StoreSettingsPage.vue
- ShopPage.vue
- Brand Consistency Checklist
- CIP Mockup Prompt Engineering
- Color Semantics
- TestThresholdGate
- X
- _i
- abf_web_admin/package.json
- abf_web/package.json
- abf_web/src/composables/usePage.js
- ProductSection.vue
- icon/generate.py
- CatalogRefreshTest
- Design Principles
- Design Principles
- TestShadcnInstaller
- DesignSystemGenerator
- useAuth
- CIP Design Reference
- Icon Design Reference
- Products
- detect_domain
- parse_decision_rules
- .generate
- AdminHeader.vue
- ProductDetailPage.vue
- Products
- Banner Design - Multi-Format Creative Banner System
- Messaging Framework
- Brand Voice Framework
- extract-colors.cjs
- validate-asset.cjs
- Layout Patterns
- Tailwind Integration
- Layout Patterns
- test_tailwind_config_gen.py
- so
- update.md
- Logo Design Reference
- Token Architecture
- design-tokens-starter.json
- Primitive Tokens
- validate-tokens.cjs
- card
- .check_shadcn_config
- .generate_config_string
- _style_is_dark_primary
- Core Visual Elements
- inject-brand-context.cjs
- CIP Design Style Guide
- logo/generate.py
- embed-tokens.cjs
- ShadcnInstaller
- patch
- test_text_layout_resilience.py
- ._base_config
- Brand
- Slide Strategies
- Component Tokens
- generate-tokens.cjs
- useAuth.js
- button
- duration
- Slide Strategies
- _normalize
- load
- _run
- sync-brand-to-tokens.cjs
- Profile
- input
- _row_identities
- Auth
- ShopSidebar.vue
- Slides Reference
- HTML Slide Template
- HTML Slide Template
- Route
- Slides
- Brand Guidelines Template
- bo
- $type
- radius
- lg
- slide-token-validator.py
- Orins
- padding-y
- scripts/search.py
- mediaApi.js
- Env
- init.php
- .temp_project
- graphify.js
- test_sync_brand_to_tokens.py
- destructive
- destructive-foreground
- muted
- primary-foreground
- ring
- secondary-foreground
- .__init__
- slides-create.md
- create.md
- .test_add_components_no_config
- .test_init_default_project_root
- .test_init_dry_run
- .test_check_shadcn_config_not_exists
- .test_get_installed_components_empty
- .test_get_installed_components_with_files
- .test_get_installed_components_no_config
- .test_add_components_no_components
- .test_add_colors_multiple_times
- .test_add_fonts
- .test_add_spacing
- .test_add_breakpoints
- .test_add_plugins_no_duplicates
- .test_recommend_plugins
- .test_recommend_plugins_nextjs
- .test_generate_typescript_config
- .test_generate_javascript_config
- .test_generate_config_with_colors
- .test_write_config
- .test_write_config_creates_content
- .test_default_content_paths_react
- .test_default_content_paths_nextjs
- .test_add_colors
- RichTextEditor.vue
- DashboardPage.vue
- DiscontinuedProductsPage.vue
- Categories
- openEdit
- .get
- Banners
- Categories
- SiteHeader.vue
- Ft
- sm
- xl
- none
- 16
- 1
- 3
- 8
- me
- AdminSidebar.vue
- tr
- opencode.json

## God Nodes (most connected - your core abstractions)
1. `TailwindConfigGenerator` - 58 edges
2. `search()` - 43 edges
3. `Controller` - 40 edges
4. `TestTailwindConfigGenerator` - 35 edges
5. `search_stack()` - 35 edges
6. `DesignSystemGenerator` - 35 edges
7. `ShadcnInstaller` - 34 edges
8. `wl()` - 31 edges
9. `_i()` - 31 edges
10. `DB` - 28 edges

## Surprising Connections (you probably didn't know these)
- `TestBm25CoreBehavior` --uses--> `BM25`  [INFERRED]
  .opencode/skills/ui-ux-pro-max/scripts/tests/test_core.py → .opencode/skills/design/scripts/cip/core.py
- `TestTokenizer` --uses--> `BM25`  [INFERRED]
  .opencode/skills/ui-ux-pro-max/scripts/tests/test_core.py → .opencode/skills/design/scripts/cip/core.py
- `TestShadcnInstaller` --uses--> `ShadcnInstaller`  [INFERRED]
  .opencode/skills/ui-styling/scripts/tests/test_shadcn_add.py → .opencode/skills/ui-styling/scripts/shadcn_add.py
- `TestGeneratedConfigIsValidJs` --uses--> `TailwindConfigGenerator`  [INFERRED]
  .opencode/skills/ui-styling/scripts/tests/test_tailwind_config_gen.py → .opencode/skills/ui-styling/scripts/tailwind_config_gen.py
- `TestTailwindConfigGenerator` --uses--> `TailwindConfigGenerator`  [INFERRED]
  .opencode/skills/ui-styling/scripts/tests/test_tailwind_config_gen.py → .opencode/skills/ui-styling/scripts/tailwind_config_gen.py

## Import Cycles
- None detected.

## Communities (219 total, 44 thin omitted)

### Community 0 - "index-CSArsHmw.js"
Cohesion: 0.01
Nodes (212): ac, ad, af, am, ap, ar, au, av (+204 more)

### Community 1 - "index-p-wk9LOb.js"
Cohesion: 0.02
Nodes (125): ac, af, as, au, bc, bf, bi, bu (+117 more)

### Community 2 - "abf_web_admin/src/App.vue"
Cohesion: 0.16
Nodes (11): { currentPage }, { isAuthenticated, booting, boot }, { currentPage }, pageTitle, sidebarOpen, applyHash(), currentPage, usePage() (+3 more)

### Community 3 - "validate_data.py"
Cohesion: 0.07
Nodes (47): Semantic quality contracts for the core UI/UX datasets., read_rows(), TestAccessibilityGuidance, TestChartsTypographyAndIcons, TestCurrentReactGuidance, TestSemanticColors, _catalog_date(), _check_app_interface_contract() (+39 more)

### Community 4 - "cip/core.py"
Cohesion: 0.06
Nodes (46): BM25, detect_domain(), get_cip_brief(), _load_csv(), Load CSV and return list of dicts, Core search function using BM25, Auto-detect the most relevant domain from query, Main search function with auto-domain detection (+38 more)

### Community 5 - "slide_search_core.py"
Cohesion: 0.08
Nodes (38): format_context(), format_result(), main(), Format a single search result for display, Slide Search CLI - Search slide design databases for strategies, layouts, copy,…, Format contextual recommendations for display., BM25, calculate_pattern_break() (+30 more)

### Community 6 - "Tailwind CSS Utility Reference"
Cohesion: 0.05
Nodes (43): Arbitrary Values, Aspect Ratio, Background Colors, Border Color, Border Radius, Border Style, Border Width, Borders (+35 more)

### Community 7 - ".get"
Cohesion: 0.06
Nodes (42): aa, ae(), As, at(), bn(), ca, ct(), da() (+34 more)

### Community 8 - "DB"
Cohesion: 0.07
Nodes (3): DBC, DB, Auth

### Community 9 - "store.js"
Cohesion: 0.12
Nodes (23): { navigate }, { stripCategories, loadCategories }, caption, discount, { openProduct }, props, caption, discount (+15 more)

### Community 10 - "Brand Guidelines v1.0"
Cohesion: 0.05
Nodes (37): 1. Color Palette, 2. Typography, 3. Logo Usage, 4. Voice & Tone, 5. Imagery Guidelines, 6. Design Components, Accessibility, AI Image Generation (+29 more)

### Community 11 - "te"
Cohesion: 0.10
Nodes (44): ai(), al(), be(), bo(), Ce(), di(), ei(), el() (+36 more)

### Community 12 - "ve"
Cohesion: 0.08
Nodes (18): Kn, Zo(), _a(), ai, ca, Cs(), ei(), Fn() (+10 more)

### Community 13 - "Design"
Cohesion: 0.06
Nodes (35): Banner Design (Built-in), Banner: Design Rules, Banner: Quick Size Reference, Banner: Top Art Styles, Banner: Workflow, CIP Design (Built-in), CIP: Generate Brief, CIP: Generate Mockups (+27 more)

### Community 14 - "Canvas Design System"
Cohesion: 0.06
Nodes (35): 1. Visual Communication First, 2. Minimal Text Integration, 3. Expert Craftsmanship, 4. Systematic Patterns, Analog Meditation, Approach, Canvas Boundaries, Canvas Design System (+27 more)

### Community 15 - "ProductsPage.vue"
Cohesion: 0.04
Nodes (36): categories, editingId, editorOpen, error, filteredOrinsItems, form, formLoading, inlineBase (+28 more)

### Community 16 - "MediaPage.vue"
Cohesion: 0.07
Nodes (23): addFiles(), breadcrumb, currentFolderName, doneCount, dragOver, error, fileInput, files (+15 more)

### Community 17 - "Prerequisites"
Cohesion: 0.06
Nodes (34): Accessibility, Available Domains, Available Stacks, Common Rules for Professional UI, Common Sticking Points, Example Workflow, How to Use This Skill, Icons & Visual Elements (+26 more)

### Community 18 - "spacing"
Cohesion: 0.09
Nodes (22): $type, $value, $type, $value, $type, $value, $type, $value (+14 more)

### Community 19 - "search_stack"
Cohesion: 0.10
Nodes (10): _exact_stack_identifier(), Resolve a standalone API identifier even when its BM25 IDF is low., Search stack-specific guidelines, search_stack(), Freshness and migration contracts for native, desktop, and 3D stacks., _rows(), TestNativeDesktopStackFreshness, Freshness and generation-isolation contracts for web stack guidance. (+2 more)

### Community 20 - "design_system.py"
Cohesion: 0.08
Nodes (29): ansi_ljust(), _detect_page_type(), format_ascii_box(), format_markdown(), format_master_md(), format_page_override_md(), generate_design_system(), _generate_intelligent_overrides() (+21 more)

### Community 21 - "Form & Input Components"
Cohesion: 0.06
Nodes (32): Accordion, Alert, Alert Dialog, Avatar, Badge, Button, Card, Checkbox (+24 more)

### Community 22 - "Tailwind CSS Responsive Design"
Cohesion: 0.06
Nodes (32): 1. Mobile-First Design, 2. Consistent Breakpoint Usage, 3. Test at Breakpoint Boundaries, 4. Use Container for Content Width, 5. Progressive Enhancement, 6. Avoid Too Many Breakpoints, Best Practices, Breakpoint System (+24 more)

### Community 23 - "CategoriesPage.vue"
Cohesion: 0.08
Nodes (31): blank(), breadcrumb, create(), edit(), error, files, filteredParentOptions, folders (+23 more)

### Community 24 - "Typography Specifications"
Cohesion: 0.06
Nodes (30): Accessibility, Base System, Best Practices, Clean & Modern, Common Font Pairings, Contrast Requirements, CSS Implementation, Editorial (+22 more)

### Community 25 - "TestTailwindConfigGenerator"
Cohesion: 0.06
Nodes (16): Test TailwindConfigGenerator class., Test initialization with default settings., Test generating config with plugins., Test validating valid configuration., Test validating config with no content paths., Test validating config with empty theme extensions., Test initialization for JavaScript config., Test writing config to invalid path. (+8 more)

### Community 26 - "test_data_contracts.py"
Cohesion: 0.09
Nodes (9): Cross-file semantic contracts for curated design data., read_rows(), split_values(), style_identities(), TestGeneratedCatalogContract, TestLandingAndStackContract, TestReasoningContract, TestStyleIdentityContract (+1 more)

### Community 27 - "test_design_system_mode.py"
Cohesion: 0.15
Nodes (13): _contrast_ratio(), _derive_dark_palette(), _palette_is_dark(), WCAG relative luminance of a #RRGGBB string, or None if unparseable., True when a colors.csv row's Background is a dark surface., WCAG contrast ratio for two hex colors, or None if either is invalid., Keep product brand tokens while deriving accessible dark surfaces., Pick the highest-ranked palette matching the resolved mode. Only the dark case… (+5 more)

### Community 28 - "Logo Usage Rules"
Cohesion: 0.07
Nodes (28): Absolute Don'ts, Approved Backgrounds, Before Using Logo, Clear Space, Co-branding, Color Rules, Color Usage, Color Variants (+20 more)

### Community 29 - "Component Specifications"
Cohesion: 0.07
Nodes (28): Alert, Anatomy, Anatomy, Anatomy, Anatomy, Anatomy, Badge, Button (+20 more)

### Community 30 - "html-token-validator.py"
Cohesion: 0.12
Nodes (25): get_context(), is_allowed_exception(), is_allowed_rgba(), is_inside_block(), load_css_variables(), main(), print_result(), print_summary() (+17 more)

### Community 31 - "shadcn/ui Accessibility Patterns"
Cohesion: 0.07
Nodes (28): Accordion, Alert, ARIA Labels, Checkbox and Radio, Color Contrast, Command Palette Navigation, Component-Specific Patterns, Dialog/Modal Navigation (+20 more)

### Community 32 - "search"
Cohesion: 0.11
Nodes (8): Resolve a deprecated in-domain alias, or expose a cross-domain redirect., Main search function with auto-domain detection, search(), _style_search_destination(), TestSearchDomains, Regression tests for the public style taxonomy and search contract., read_rows(), TestStyleTaxonomy

### Community 33 - "logo/core.py"
Cohesion: 0.10
Nodes (21): BM25, detect_domain(), _load_csv(), Load CSV and return list of dicts, Core search function using BM25, Auto-detect the most relevant domain from query, Main search function with auto-domain detection, Search across all domains and combine results (+13 more)

### Community 34 - "scripts/core.py"
Cohesion: 0.12
Nodes (26): _contains_phrase(), _domain_keywords(), _file_signature(), _get_bm25(), _load_csv(), _load_csv_snapshot(), _load_product_keywords(), _load_rows_or_empty() (+18 more)

### Community 35 - "BM25"
Cohesion: 0.10
Nodes (10): BM25, BM25 ranking algorithm for text search, Lowercase, normalize synonyms, split, remove punctuation, filter stopwords, Build BM25 index from documents, Score all documents against query, All indexed terms, for suggestion/typo-recovery purposes., Stdlib-only regression tests for core.py / design_system.py (unittest, not…, TestBm25CoreBehavior (+2 more)

### Community 36 - "wl"
Cohesion: 0.09
Nodes (32): an(), ar(), Be(), da(), di(), dl(), ds(), eo() (+24 more)

### Community 37 - "useCatalog.js"
Cohesion: 0.18
Nodes (22): catalog, clearProductSearch(), home, homeQuery(), isDemoCategoryName(), loadCatalog(), loadCategories(), loadHomeProducts() (+14 more)

### Community 38 - "Asset Approval Checklist"
Cohesion: 0.08
Nodes (25): Accessibility, Archival, Asset Approval Checklist, Automation Support, Color Compliance, Common Issues & Fixes, Content Accessibility, Content Quality (+17 more)

### Community 39 - "Logo AI Prompt Engineering"
Cohesion: 0.08
Nodes (25): Common Pitfalls, Core Prompt Structure, Detailed Brief, Eco/Sustainable, Effective Keywords by Style, Fashion Brand, Healthcare, Industry-Specific Prompts (+17 more)

### Community 40 - "Color Palette Management"
Cohesion: 0.08
Nodes (24): Accessibility Requirements, Brand Compliance Validation, Checking Contrast, Color Documentation Format, Color Extraction, Color Palette Examples, Color Palette Management, Color System Structure (+16 more)

### Community 41 - "CIP Deliverable Guide"
Cohesion: 0.08
Nodes (24): Apparel, Business Card, Car/Sedan, CIP Deliverable Guide, Core Identity, Digital Assets, Email Signature, Envelope (+16 more)

### Community 42 - "States and Variants"
Cohesion: 0.08
Nodes (24): Accessibility, Accessibility Requirements, ARIA States, Color Contrast, Color Variants, Disabled States, Error Messages, Error States (+16 more)

### Community 43 - "UI Styling Skill"
Cohesion: 0.08
Nodes (24): Accessibility Patterns, Alternative: Tailwind-Only Setup, Best Practices, Common Patterns, Component Layer: shadcn/ui, Component Library Guide, Component + Styling Setup, Core Stack (+16 more)

### Community 44 - "Workflow"
Cohesion: 0.08
Nodes (23): Art Direction Styles (Reuse from Banner), Color & Contrast, Design Best Practices, HTML Design Rules, HTML Template Structure, Option A: Chrome Headless CLI (Recommended — zero dependencies), Option B: chrome-devtools skill, Option C: Playwright script (+15 more)

### Community 45 - "Ea"
Cohesion: 0.09
Nodes (15): Bl(), Ea(), Gl(), gn, ja(), Kl(), la(), oa() (+7 more)

### Community 46 - "Design System"
Cohesion: 0.09
Nodes (22): Best Practices, Chart.js Integration, Command, Component Spec Pattern, Contextual Decision Flow, Decision System CSVs, Design System, Integration (+14 more)

### Community 47 - "radius"
Cohesion: 0.19
Nodes (14): $type, $value, $type, $value, $type, $value, primitive, radius (+6 more)

### Community 48 - "Tailwind CSS Customization"
Cohesion: 0.09
Nodes (22): @apply Directive, Best Practices, Color Customization, Complete Tailwind Config, Configuration Examples, Content Configuration, Custom Color Palette, Custom Font Sizes (+14 more)

### Community 49 - "oi"
Cohesion: 0.09
Nodes (16): Br(), ce(), hs(), ii(), t(), jr(), Kr(), li() (+8 more)

### Community 50 - "Controller"
Cohesion: 0.12
Nodes (4): Dashboard, Base, Health, Controller

### Community 51 - "abf_web/src/App.vue"
Cohesion: 0.18
Nodes (10): { currentPage }, { loadStoreProfile }, { storeProfile }, applyProfile(), defaultProfile, loadStoreProfile(), profile, state (+2 more)

### Community 52 - "TailwindConfigGenerator"
Cohesion: 0.09
Nodes (12): Add custom font families. Args: fonts: Dict of font_type: [font_names] e.g.,…, Add custom spacing values. Args: spacing: Dict of name: value e.g., {'18':…, Add custom breakpoints. Args: breakpoints: Dict of name: width e.g., {'3xl':…, Add plugin requirements. Args: plugins: List of plugin names e.g.,…, Get plugin recommendations based on configuration. Returns: List of recommended…, Generate Tailwind CSS configuration files., Validate configuration. Returns: Tuple of (valid, message), Add custom colors to theme. Args: colors: Dict of color_name: color_value Value… (+4 more)

### Community 53 - "s"
Cohesion: 0.10
Nodes (30): ao(), s(), bs(), co(), Dn(), Dt(), gn(), hl() (+22 more)

### Community 54 - "generate-slide.py"
Cohesion: 0.14
Nodes (20): _e(), generate_chart_slide(), generate_cta_slide(), generate_deck(), generate_metrics_slide(), generate_problem_slide(), generate_solution_slide(), generate_testimonial_slide() (+12 more)

### Community 55 - "Routing by Task Type"
Cohesion: 0.10
Nodes (19): Banner Design Tasks, Brand Identity Tasks, Component Creation, Corporate Identity Program Tasks, Design Routing Guide, Design System Migration, Icon Design Tasks, Implementation Tasks (+11 more)

### Community 56 - "fontSize"
Cohesion: 0.12
Nodes (16): $type, $value, $type, $value, $type, $value, $type, $value (+8 more)

### Community 57 - "shadcn/ui Theming & Customization"
Cohesion: 0.10
Nodes (19): Base Color Presets, Best Practices, Color Customization, Color Format, Component Customization, CSS Variable System, Customize Styles, Customize Variants (+11 more)

### Community 58 - "o"
Cohesion: 0.12
Nodes (29): ao(), b(), bi(), co(), gi(), gv(), hi(), hs() (+21 more)

### Community 59 - "B"
Cohesion: 0.13
Nodes (26): Me, al(), B(), Dr(), et(), fo(), Fr(), Je() (+18 more)

### Community 61 - "Asset Organization Guide"
Cohesion: 0.11
Nodes (18): Asset Entry (manifest.json), Asset Organization Guide, By Campaign, By Status, By Type, Cleanup Workflow, Components, Directory Structure (+10 more)

### Community 62 - "Primary Color Meanings"
Cohesion: 0.11
Nodes (18): Accessibility Considerations, Analogous, Black, Blue, Color Combinations by Industry, Color Harmony Types, Complementary, Green (+10 more)

### Community 63 - "Core Logo Types"
Cohesion: 0.11
Nodes (18): 1. Wordmark (Logotype), 2. Lettermark (Monogram), 3. Pictorial Mark (Brand Mark), 4. Abstract Mark, 5. Mascot, 6. Emblem, 7. Combination Mark, Aesthetic Styles (+10 more)

### Community 64 - "fetch-background.py"
Cohesion: 0.16
Nodes (18): generate_css_for_background(), get_background_image(), get_curated_images(), get_overlay_css(), get_pexels_search_url(), load_backgrounds_config(), load_brand_colors(), main() (+10 more)

### Community 65 - "gray"
Cohesion: 0.05
Nodes (53): $type, $value, $type, $value, $type, $value, $type, $value (+45 more)

### Community 66 - "color"
Cohesion: 0.11
Nodes (19): $type, $value, background, foreground, muted-foreground, primary, primary-hover, secondary (+11 more)

### Community 67 - "BannersPage.vue"
Cohesion: 0.13
Nodes (22): blank(), create(), crumbs, edit(), error, files, folders, form (+14 more)

### Community 69 - "StoreSettingsPage.vue"
Cohesion: 0.19
Nodes (12): applyFormData(), errorMessage, form, handleSave(), isLoading, isSaving, loadProfile(), logoPreview (+4 more)

### Community 70 - "ShopPage.vue"
Cohesion: 0.12
Nodes (15): activeCategory, activeChild, breadcrumb, filtered, hasMore, isSearching, listError, listLoading (+7 more)

### Community 71 - "Brand Consistency Checklist"
Cohesion: 0.11
Nodes (17): Audit Frequency, Brand Consistency Checklist, Channel Audit, Collateral, Colors, Common Issues, Email, Imagery (+9 more)

### Community 72 - "CIP Mockup Prompt Engineering"
Cohesion: 0.11
Nodes (17): Apparel (Polo/T-Shirt), Base Prompt Structure, Business Card, CIP Mockup Prompt Engineering, Context Modifiers, Corporate Minimal, Deliverable-Specific Modifiers, Letterhead (+9 more)

### Community 73 - "Color Semantics"
Cohesion: 0.11
Nodes (17): Accent, Applying Semantic Tokens, Background & Foreground, Border & Ring, Color Semantics, Dark Mode Overrides, Destructive, Interactive States (+9 more)

### Community 74 - "TestThresholdGate"
Cohesion: 0.12
Nodes (4): Unit tests for metric math and relevance fixture validation., TestFixtureValidation, TestMetricMath, TestThresholdGate

### Community 75 - "X"
Cohesion: 0.18
Nodes (24): bt(), cr(), Ct(), De(), el, ga(), ia(), In() (+16 more)

### Community 76 - "_i"
Cohesion: 0.12
Nodes (22): De(), dr(), ds, Dt(), fi(), gt(), _i(), jn (+14 more)

### Community 77 - "abf_web_admin/package.json"
Cohesion: 0.12
Nodes (16): dependencies, vue, devDependencies, vite, @vitejs/plugin-vue, vite, @vitejs/plugin-vue, vue (+8 more)

### Community 78 - "abf_web/package.json"
Cohesion: 0.12
Nodes (16): dependencies, vue, devDependencies, vite, @vitejs/plugin-vue, vite, @vitejs/plugin-vue, vue (+8 more)

### Community 79 - "abf_web/src/composables/usePage.js"
Cohesion: 0.18
Nodes (15): goCategory(), { currentPage, navigate }, goDetail(), goDetail(), applyRoute(), currentPage, ensureListener(), parseHash() (+7 more)

### Community 80 - "ProductSection.vue"
Cohesion: 0.11
Nodes (13): activeIndex, banners, visibleBanners, activeFilter, hasMore, { home, homeFilters, loadHomeProducts, loadMoreHome }, loadMore(), params (+5 more)

### Community 81 - "icon/generate.py"
Cohesion: 0.18
Nodes (16): apply_color(), apply_viewbox_size(), extract_svgs(), generate_batch(), generate_icon(), generate_sizes(), load_env(), main() (+8 more)

### Community 83 - "Design Principles"
Cohesion: 0.12
Nodes (15): 22 Art Direction Styles, Banner Sizes & Art Direction Styles Reference, Complete Banner Sizes, CTA Rules, Design Principles, Pinterest Research Queries, Print, Print Specs (+7 more)

### Community 84 - "Design Principles"
Cohesion: 0.12
Nodes (15): 22 Art Direction Styles, Banner Sizes & Art Direction Styles Reference, Complete Banner Sizes, CTA Rules, Design Principles, Pinterest Research Queries, Print, Print Specs (+7 more)

### Community 85 - "TestShadcnInstaller"
Cohesion: 0.12
Nodes (9): Test adding components in dry run mode., Test ShadcnInstaller class., Test adding all components without config., Test adding all components in dry run mode., Test listing installed components without config., Test listing installed components when none exist., Test listing installed components when they exist., Test checking for existing shadcn config. (+1 more)

### Community 86 - "DesignSystemGenerator"
Cohesion: 0.15
Nodes (7): DesignSystemGenerator, Generates design system recommendations from aggregated searches., Load reasoning rules from CSV., Select best matching result based on priority keywords., TestReasoningMatch, The exact reproduction from issue #428., TestEndToEndCoherence

### Community 87 - "useAuth"
Cohesion: 0.16
Nodes (13): onChangePassword(), useAuth(), boot(), changePassword(), expireSession(), login(), error, loading (+5 more)

### Community 88 - "CIP Design Reference"
Cohesion: 0.13
Nodes (14): CIP Brief (Start Here), CIP Design Reference, Commands, Deliverable Categories, Design Styles, Detailed References, Generate Mockups, HTML Presentation Features (+6 more)

### Community 89 - "Icon Design Reference"
Cohesion: 0.13
Nodes (14): Available Styles, CLI Options, Commands, Generate Batch Variations, Generate Multiple Sizes, Generate Single Icon, Icon Categories, Icon Design Reference (+6 more)

### Community 91 - "detect_domain"
Cohesion: 0.23
Nodes (3): detect_domain(), Auto-detect the most relevant domain from query. Matches are weighted by…, TestDomainDetection

### Community 92 - "parse_decision_rules"
Cohesion: 0.19
Nodes (9): Find matching reasoning rule for a category., Apply reasoning rules to search results., apply_decision_rules(), _object_without_duplicates(), parse_decision_rules(), Return deterministic mutations and an audit trail; never execute data., Closed, non-executable grammar for design-system decision rules., Parse the canonical condition -> action-array representation. (+1 more)

### Community 93 - ".generate"
Cohesion: 0.16
Nodes (8): _filter_anti_patterns_for_mode(), Drop "avoid dark mode" advice once dark mode is the resolved answer., Execute searches across multiple domains., Extract results list from search result dict., Generate complete design system recommendation. variance/motion/density are…, Bucket a 1-10 dial value into its tier config. Returns None if value is None., _resolve_dial(), TestAntiPatternGating

### Community 94 - "AdminHeader.vue"
Cohesion: 0.13
Nodes (12): avatarLetter, confirmPassword, currentPassword, displayName, formError, formSuccess, newPassword, onLogout() (+4 more)

### Community 95 - "ProductDetailPage.vue"
Cohesion: 0.13
Nodes (14): activeImage, error, flashNotice(), gallery, hasSpecs, loading, notice, product (+6 more)

### Community 97 - "Banner Design - Multi-Format Creative Banner System"
Cohesion: 0.14
Nodes (13): Art Direction Styles (Top 10), Banner Design - Multi-Format Creative Banner System, Banner Size Quick Reference, Design Rules, Prerequisites, Security, Step 1: Gather Requirements (AskUserQuestion), Step 2: Research & Art Direction (+5 more)

### Community 98 - "Messaging Framework"
Cohesion: 0.14
Nodes (13): Core Statements, Elevator Pitches, Framework Structure, Message Architecture, Message by Audience, Message Testing, Messaging Framework, Mission Statement (+5 more)

### Community 99 - "Brand Voice Framework"
Cohesion: 0.14
Nodes (13): Brand Voice Framework, Character Spectrum, Emotion Spectrum, Language Spectrum, Step 1: Define Personality Traits, Step 2: Create Voice Chart, Step 3: Context Adaptation, Tone Spectrum (+5 more)

### Community 100 - "extract-colors.cjs"
Cohesion: 0.22
Nodes (11): calculateCompliance(), colorDistance(), displayPalette(), extractHexColors(), findNearestBrandColor(), fs, generateImageMagickCommand(), hexToRgb() (+3 more)

### Community 101 - "validate-asset.cjs"
Cohesion: 0.25
Nodes (13): checkManifest(), formatBytes(), formatOutput(), fs, main(), parseFilename(), path, RULES (+5 more)

### Community 102 - "Layout Patterns"
Cohesion: 0.14
Nodes (13): Card Styles, Component Variants, CSS Structures, Feature Grid (3 columns), Layout Decision Flow, Layout Patterns, Layout Selection by Use Case, Metric Styles (+5 more)

### Community 103 - "Tailwind Integration"
Cohesion: 0.14
Nodes (13): Animation Tokens, Base Layer, Button Example, Component Classes, CSS Variables Setup, Dark Mode Toggle, HSL Format Benefits, shadcn/ui Alignment (+5 more)

### Community 104 - "Layout Patterns"
Cohesion: 0.14
Nodes (13): Card Styles, Component Variants, CSS Structures, Feature Grid (3 columns), Layout Decision Flow, Layout Patterns, Layout Selection by Use Case, Metric Styles (+5 more)

### Community 105 - "test_tailwind_config_gen.py"
Cohesion: 0.16
Nodes (10): main(), Tailwind CSS Configuration Generator Generate tailwind.config.js/ts with custom…, Tests for tailwind_config_gen.py, Reduce a generated TS/JS config to a bare assignable object so it can be handed…, Regression guard for the missing-comma bug between the ``theme`` block and…, The property preceding ``plugins`` must end with a comma (pure-Python check, so…, The emitted config parses as valid JS via ``node --check``., _strip_to_object() (+2 more)

### Community 106 - "so"
Cohesion: 0.12
Nodes (21): _a, an(), ci(), Hn(), ia, il(), Is(), ka() (+13 more)

### Community 107 - "update.md"
Cohesion: 0.15
Nodes (12): Color Presets, Examples, Files Modified, Important, Overview, Skills Used, Step 1: Gather Brand Input, Step 2: Update Brand Guidelines (+4 more)

### Community 108 - "Logo Design Reference"
Cohesion: 0.15
Nodes (12): Available Styles, Color Psychology, Commands, Design Brief (Start Here), Detailed References, Generate Logo, Industry Defaults, Logo Design Reference (+4 more)

### Community 109 - "Token Architecture"
Cohesion: 0.15
Nodes (12): Categories, Dark Mode, File Organization, Layer 1: Primitive Tokens, Layer 2: Semantic Tokens, Layer 3: Component Tokens, Layer Overview, Migration from Flat Tokens (+4 more)

### Community 110 - "design-tokens-starter.json"
Cohesion: 0.15
Nodes (12): component, $type, $value, dark, semantic, $schema, $type, $value (+4 more)

### Community 111 - "Primitive Tokens"
Cohesion: 0.17
Nodes (11): Border Radius, Color Scales, Gray Scale, Motion / Duration, Primary Colors (Blue), Primitive Tokens, Shadows, Spacing Scale (+3 more)

### Community 112 - "validate-tokens.cjs"
Cohesion: 0.26
Nodes (11): extensions, formatReport(), fs, getFiles(), main(), parseArgs(), path, patterns (+3 more)

### Community 113 - "card"
Cohesion: 0.20
Nodes (12): $type, $value, bg, bg, padding, shadow, card, bg (+4 more)

### Community 114 - ".check_shadcn_config"
Cohesion: 0.21
Nodes (6): Add all available shadcn/ui components. Args: overwrite: If True, overwrite…, List installed components. Returns: Tuple of (success, message with component…, Check if shadcn is initialized in project. Returns: True if components.json…, Get list of already installed components. Returns: List of installed component…, Read shadcn version from project package.json; fall back to a pinned default., Add shadcn/ui components. Args: components: List of component names to add…

### Community 115 - ".generate_config_string"
Cohesion: 0.20
Nodes (6): Generate configuration file content. Returns: Configuration file as string, Generate TypeScript configuration., Generate JavaScript configuration., Format plugins array for config. Validates each plugin name against a strict…, Add indentation to JSON string., Write configuration to file. Returns: Tuple of (success, message)

### Community 116 - "_style_is_dark_primary"
Cohesion: 0.21
Nodes (7): _query_wants_dark(), True when a styles.csv row describes itself as dark-first., True when the query explicitly asks for a dark theme., Resolve the mode the rest of the output has to agree with., _resolve_color_mode(), _style_is_dark_primary(), TestModeResolution

### Community 117 - "Core Visual Elements"
Cohesion: 0.18
Nodes (10): Color Palette, Colors, Core Visual Elements, Logo, Logo, Quick Checks, Typography, Typography (+2 more)

### Community 118 - "inject-brand-context.cjs"
Cohesion: 0.31
Nodes (10): extractColorsFromTable(), extractCoreAttributes(), extractHexColors(), extractImageStyle(), extractTypography(), extractVoice(), fs, generatePromptAddition() (+2 more)

### Community 119 - "CIP Design Style Guide"
Cohesion: 0.18
Nodes (10): Bold Dynamic, CIP Design Style Guide, Classic Traditional, Color Psychology, Corporate Minimal, Fresh Modern, Luxury Premium, Modern Tech (+2 more)

### Community 120 - "logo/generate.py"
Cohesion: 0.25
Nodes (10): enhance_prompt(), generate_batch(), generate_logo(), load_env(), main(), Enhance the logo prompt with style and industry modifiers, Generate a logo using Gemini models with image generation Args: aspect_ratio:…, Generate multiple logo variants with different styles (+2 more)

### Community 121 - "embed-tokens.cjs"
Cohesion: 0.18
Nodes (8): args, fs, minimal, MINIMAL_TOKENS, path, projectRoot, tokensPath, wrapStyle

### Community 122 - "ShadcnInstaller"
Cohesion: 0.22
Nodes (7): main(), Handle shadcn/ui component installation., shadcn/ui Component Installer Add shadcn/ui components to project with…, ShadcnInstaller, Tests for shadcn_add.py, Test adding components that are already installed., Test initialization with custom project root.

### Community 123 - "patch"
Cohesion: 0.18
Nodes (6): Test adding components with overwrite flag., Test successful component addition., Test component addition with subprocess error., Test component addition when npx is not found., Test successful addition of all components., patch

### Community 124 - "test_text_layout_resilience.py"
Cohesion: 0.20
Nodes (4): Canonical regression contracts for resilient UI text layouts., read_rows(), TestTextLayoutDataContracts, TestTextLayoutRetrieval

### Community 125 - "._base_config"
Cohesion: 0.22
Nodes (6): Any, Path, Initialize generator. Args: typescript: If True, generate .ts config, else .js…, Determine default output path., Create base configuration structure., Get default content paths for framework.

### Community 126 - "Brand"
Cohesion: 0.20
Nodes (9): Brand, Brand Sync Workflow, Quick Start, References, Routing, Scripts, Subcommands, Templates (+1 more)

### Community 127 - "Slide Strategies"
Cohesion: 0.20
Nodes (9): Common Structures, Duarte Sparkline Pattern, Matching Strategy to Context, Product Demo (6 slides), Sales Pitch (9 slides), Search Commands, Slide Strategies, Strategy Selection (+1 more)

### Community 128 - "Component Tokens"
Cohesion: 0.20
Nodes (9): Alert Tokens, Badge Tokens, Button Tokens, Card Tokens, Component Tokens, Dialog/Modal Tokens, Input Tokens, Table Tokens (+1 more)

### Community 129 - "generate-tokens.cjs"
Cohesion: 0.40
Nodes (9): flattenTokens(), fs, generateCSS(), generateTailwind(), main(), parseArgs(), path, resolveReference() (+1 more)

### Community 130 - "useAuth.js"
Cohesion: 0.40
Nodes (9): authError, booting, user, changeAdminPassword(), fetchAdminMe(), loginAdmin(), logoutAdmin(), parseResponse() (+1 more)

### Community 131 - "button"
Cohesion: 0.20
Nodes (10): fg, font-size, hover-bg, button, $type, $value, $type, $value (+2 more)

### Community 132 - "duration"
Cohesion: 0.20
Nodes (10): fast, normal, slow, $type, $value, $type, $value, duration (+2 more)

### Community 133 - "Slide Strategies"
Cohesion: 0.20
Nodes (9): Common Structures, Duarte Sparkline Pattern, Matching Strategy to Context, Product Demo (6 slides), Sales Pitch (9 slides), Search Commands, Slide Strategies, Strategy Selection (+1 more)

### Community 134 - "_normalize"
Cohesion: 0.22
Nodes (9): _exact_match_diagnostic(), _legacy_successor_guidance(), _normalize(), Apply longest-first synonym substitution at token boundaries., Whether a stack query explicitly targets an older framework generation., Choose one coherent applicability generation for stack retrieval., Prefer the explicit successor row for a brand-new app on legacy-only stacks., _stack_query_requests_legacy() (+1 more)

### Community 135 - "load"
Cohesion: 0.29
Nodes (11): copyUrl(), load(), onCreateFolder(), onDeleteFile(), onDeleteFolder(), onRenameFile(), onRenameFolder(), openFolder() (+3 more)

### Community 136 - "_run"
Cohesion: 0.28
Nodes (8): CompletedProcess, Path, Regression tests for validate-tokens.cjs. The validator used to skip any line…, A hardcoded hex on the same line as a var() token is still a violation., A line that references only tokens produces no false positives., _run(), test_flags_hardcoded_hex_sharing_line_with_token(), test_token_only_line_reports_no_violation()

### Community 137 - "sync-brand-to-tokens.cjs"
Cohesion: 0.33
Nodes (8): adjustBrightness(), { execFileSync }, extractColorsFromMarkdown(), fs, generateColorScale(), main(), path, updateDesignTokens()

### Community 139 - "input"
Cohesion: 0.29
Nodes (8): padding-x, input, $type, $value, focus-ring, padding-x, $type, $value

### Community 140 - "_row_identities"
Cohesion: 0.25
Nodes (8): _exact_row_identity(), Suggest complete public identities so a retry can bypass score thresholds., Return non-empty public identities from ordinary and alias fields., Resolve an explicit style identity without opening generic variant ranking., Return one row whose stable public identity exactly matches the query., _row_identities(), _style_identity(), _suggest_identities()

### Community 142 - "ShopSidebar.vue"
Cohesion: 0.38
Nodes (5): emit, openCategories, props, selectChild(), toggleCategory()

### Community 143 - "Slides Reference"
Cohesion: 0.29
Nodes (6): Key Features, Knowledge Base, Slides Reference, Usage, When to Use, Workflow

### Community 144 - "HTML Slide Template"
Cohesion: 0.29
Nodes (6): Animation Classes, Background Images, Base Structure, Chart.js Integration, CSS Variables Reference, HTML Slide Template

### Community 145 - "HTML Slide Template"
Cohesion: 0.29
Nodes (6): Animation Classes, Background Images, Base Structure, Chart.js Integration, CSS Variables Reference, HTML Slide Template

### Community 147 - "Slides"
Cohesion: 0.33
Nodes (5): References (Knowledge Base), Routing, Slides, Subcommands, When to Use

### Community 148 - "Brand Guidelines Template"
Cohesion: 0.40
Nodes (4): Brand Guidelines Template, Document Structure, Extractable Fields, Usage

### Community 149 - "bo"
Cohesion: 0.20
Nodes (21): G(), h(), bn(), bo(), r(), cl(), G(), gs() (+13 more)

### Community 150 - "$type"
Cohesion: 0.60
Nodes (5): $type, $value, border, border, border

### Community 151 - "radius"
Cohesion: 0.60
Nodes (5): radius, radius, radius, $type, $value

### Community 152 - "lg"
Cohesion: 0.60
Nodes (5): lg, $type, $value, lg, lg

### Community 153 - "slide-token-validator.py"
Cohesion: 0.50
Nodes (3): main(), Slide Token Validator (Legacy Wrapper) Now delegates to html-token-validator.py…, Delegate to unified html-token-validator.py with --type slides.

### Community 155 - "padding-y"
Cohesion: 0.67
Nodes (4): padding-y, padding-y, $type, $value

### Community 156 - "scripts/search.py"
Cohesion: 0.50
Nodes (3): format_output(), UI/UX Pro Max Search - BM25 search engine for UI/UX style guides Usage: python…, Format results for Claude consumption (token-optimized)

### Community 157 - "mediaApi.js"
Cohesion: 0.51
Nodes (9): browseMedia(), createFolder(), deleteFile(), deleteFolder(), parseResponse(), renameFile(), renameFolder(), request() (+1 more)

### Community 163 - "destructive"
Cohesion: 0.67
Nodes (3): destructive, $type, $value

### Community 164 - "destructive-foreground"
Cohesion: 0.67
Nodes (3): destructive-foreground, $type, $value

### Community 165 - "muted"
Cohesion: 0.67
Nodes (3): muted, $type, $value

### Community 166 - "primary-foreground"
Cohesion: 0.67
Nodes (3): primary-foreground, $type, $value

### Community 167 - "ring"
Cohesion: 0.67
Nodes (3): ring, $type, $value

### Community 168 - "secondary-foreground"
Cohesion: 0.67
Nodes (3): secondary-foreground, $type, $value

### Community 198 - "RichTextEditor.vue"
Cohesion: 0.31
Nodes (7): addLink(), codeMode, command(), editor, emit, props, sync()

### Community 199 - "DashboardPage.vue"
Cohesion: 0.28
Nodes (5): data, error, load(), loading, fetchDashboard()

### Community 200 - "DiscontinuedProductsPage.vue"
Cohesion: 0.19
Nodes (14): error, items, load(), loading, notice, pagination, restore(), restoringId (+6 more)

### Community 202 - "openEdit"
Cohesion: 0.29
Nodes (11): emptyForm(), load(), loadCategories(), loadOrinsItems(), onSearch(), openCreate(), openEdit(), saveInlineEdit() (+3 more)

### Community 203 - ".get"
Cohesion: 0.21
Nodes (12): ci, Es(), fi, fs(), Is, kn(), mi, Ss() (+4 more)

### Community 206 - "SiteHeader.vue"
Cohesion: 0.16
Nodes (11): menuOpen, { navigate }, onSearchSubmit(), { searchInput, submitSearch }, { storeProfile }, searchInput, searchQuery, useSearch() (+3 more)

### Community 207 - "Ft"
Cohesion: 0.32
Nodes (12): Bt(), cl(), cn(), Cs(), Do(), Ft(), jt(), na() (+4 more)

### Community 208 - "sm"
Cohesion: 0.60
Nodes (5): sm, sm, sm, $type, $value

### Community 209 - "xl"
Cohesion: 0.67
Nodes (4): xl, xl, $type, $value

### Community 210 - "none"
Cohesion: 0.67
Nodes (4): $type, $value, none, none

### Community 211 - "16"
Cohesion: 0.67
Nodes (3): $type, $value, 16

### Community 212 - "1"
Cohesion: 0.67
Nodes (3): $type, $value, 1

### Community 213 - "3"
Cohesion: 0.67
Nodes (3): $type, $value, 3

### Community 214 - "8"
Cohesion: 0.67
Nodes (3): $type, $value, 8

### Community 215 - "me"
Cohesion: 0.27
Nodes (11): me(), ml(), mo(), rl, Rs(), sl(), So(), _t (+3 more)

### Community 216 - "AdminSidebar.vue"
Cohesion: 0.28
Nodes (6): { currentPage, navigate }, emit, expanded, goTo(), storeName, defaultStoreForm

### Community 217 - "tr"
Cohesion: 0.50
Nodes (4): er(), kt(), tr(), zi()

## Knowledge Gaps
- **1423 isolated node(s):** `$schema`, `plugin`, `fs`, `path`, `fs` (+1418 more)
  These have ≤1 connection - possible missing edges or undocumented components. (Counts symbols only; 1946 node(s) total have ≤1 connection when file, concept and rationale nodes are included.)
- **44 thin communities (<3 nodes) omitted from report** — run `graphify query` to explore isolated nodes.

## Suggested Questions
_Questions this graph is uniquely positioned to answer:_

- **Why does `search()` connect `search` to `scripts/core.py`, `BM25`, `validate_data.py`, `_normalize`, `_row_identities`, `test_text_layout_resilience.py`, `design_system.py`, `detect_domain`, `scripts/search.py`, `.generate`?**
  _High betweenness centrality (0.009) - this node is a cross-community bridge._
- **Why does `ShadcnInstaller` connect `ShadcnInstaller` to `.__init__`, `.test_add_components_no_config`, `.test_init_default_project_root`, `.test_init_dry_run`, `.test_check_shadcn_config_not_exists`, `.test_get_installed_components_empty`, `.test_get_installed_components_with_files`, `.check_shadcn_config`, `.test_add_components_no_components`, `.test_get_installed_components_no_config`, `TestShadcnInstaller`, `patch`?**
  _High betweenness centrality (0.005) - this node is a cross-community bridge._
- **Why does `primitive` connect `radius` to `gray`, `duration`, `design-tokens-starter.json`, `spacing`, `fontSize`?**
  _High betweenness centrality (0.005) - this node is a cross-community bridge._
- **Are the 2 inferred relationships involving `TailwindConfigGenerator` (e.g. with `TestGeneratedConfigIsValidJs` and `TestTailwindConfigGenerator`) actually correct?**
  _`TailwindConfigGenerator` has 2 INFERRED edges - model-reasoned connections that need verification._
- **What connects `$schema`, `plugin`, `fs` to the rest of the system?**
  _1423 weakly-connected nodes found - possible documentation gaps or missing edges._
- **Should `index-CSArsHmw.js` be split into smaller, more focused modules?**
  _Cohesion score 0.008923485855325613 - nodes in this community are weakly interconnected._
- **Should `index-p-wk9LOb.js` be split into smaller, more focused modules?**
  _Cohesion score 0.016141514648977336 - nodes in this community are weakly interconnected._