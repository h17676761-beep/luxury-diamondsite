# Elementor Builder Option — Design & Plan

**Goal:** Let the theme's setup wizard build the same 5-page cruise site as **Elementor** documents (editable in Elementor) instead of Gutenberg, chosen by the owner. Detect Elementor and, if the owner picks Elementor without it installed/active, prompt them to install/activate it — exactly as the wizard already prompts for the Cruise Booking Engine plugin.

**Status:** Autonomous build (owner away). Decisions below are *rulings* — recorded, not approved in advance, per the owner's explicit grant to work autonomously. Owner reviews after.

**Spike (done, on wptests.local + Elementor 4.3.5):** a hand-authored `_elementor_data` page (sections/columns/widgets) rendered correctly on the front end (theme header/footer + full-bleed + the `[mytrip-search-form]` shortcode working) **and** opened cleanly in the Elementor editor (all sections editable, no recovery/validation errors). This validates the whole approach before writing the builder.

---

## Rulings (design decisions)

- **R1 — Section/column/widget model, not Containers.** Hand-author the classic Elementor structure. Spike-proven valid in both the front end and the editor on Elementor 4.3.5. Containers (flexbox) are the editor's new default but are harder to hand-author reliably; sections render and edit perfectly and are backward-compatible forever.
- **R2 — Render through the theme's own FSE templates via `the_content`.** Elementor pages use the default **"Theme"** page template (no Elementor Canvas / Header-Footer). Each page keeps the *same* `_wp_page_template` the Gutenberg builder assigns (`front-page`, `page-search-results`, `page-boat-details`, or default `page.html` for about/contact). Elementor fills the `core/post-content` area via its `the_content` filter. Result: identical header/footer/nav, identical full-width vs. constrained behavior, identical title visibility to the Gutenberg build. Full-bleed bands use `stretch_section` so they reach the viewport edge even inside the constrained `page.html` (about/contact).
- **R3 — Life-aboard strip = image widgets in a 3-col × 2-row structure, NOT the Basic Gallery widget.** The gallery widget renders wrong with URL-only images (no attachment ids) — spike showed 3 wrong thumbnails. Image widgets render URL-only images perfectly.
- **R4 — Brand colours baked as hex into widget/section settings.** Elementor widgets don't read `theme.json`'s palette. Map: button background = `primary`; dark-band background = `dark_band`; eyebrow text = `accent`; headings-on-dark = `#A9D6DA` (aqua, the theme's teal-bright constant); body headings = `#20262B` (ink). Headings get an explicit serif `font_family` (Cormorant Garamond) so they match the theme. The shared FSE header/footer stay branded by the existing `apply_branding` path (global-styles palette + logo + site identity) regardless of builder.
- **R5 — No-clobber becomes builder-aware.** Track `$setup['builders'][$slug]` alongside `$setup['hashes'][$slug]`. `may_write` compares the page's *current* representation — `md5(post_content)` if it was last written as Gutenberg, `md5(_elementor_data)` if Elementor — against the stored hash. An unedited page converts cleanly when the owner switches builders; a hand-edited page is still protected (hash mismatch → skip), in either builder. Converting Gutenberg→Elementor writes the Elementor meta; Elementor→Gutenberg deletes it so WP renders `post_content` again.
- **R6 — Elementor is required only when the Elementor builder is chosen.** Detection mirrors the plugin bridge. The wizard shows an install/activate banner when Elementor is selected but inactive. Build gate: Gutenberg needs the booking plugin active; Elementor needs the booking plugin **and** Elementor active. Otherwise the wizard saves the owner's inputs and declines to build (no fatal), same as the existing plugin-inactive gate.
- **R7 — Images.** Section/widget images use the theme's own file URIs with empty attachment id (consistent with the Gutenberg patterns, which hard-code theme URIs). The hero background uses the same sideloaded hero attachment URL the Gutenberg build resolves (`mytrip_cruise_hero_pair`).
- **R8 — Version → 0.5.0** (additive feature). README updated. One-click: if Elementor is not installed the banner links to the plugin-install search; if installed-inactive it links to Plugins.

---

## Files

- **New `inc/elementor-bridge.php`** — `mytrip_cruise_elementor_active()`, `mytrip_cruise_elementor_installed()`, `mytrip_cruise_elementor_action_url()` (install vs activate), `mytrip_cruise_elementor_regen_css()`.
- **New `inc/builder-elementor.php`** — widget/column/section helpers (`_mt_el_*`) + `mytrip_cruise_elementor_pages(array $tokens): array` returning `slug => _elementor_data[]` for the 5 pages, and `mytrip_cruise_elementor_apply(int $post_id, array $data): void` / `mytrip_cruise_elementor_clear(int $post_id): void` to set/remove the Elementor post meta.
- **Modify `functions.php`** — load the two new modules.
- **Modify `inc/builder.php`** — `mytrip_cruise_build()` dispatches on builder; `mytrip_cruise_upsert_page()` gains `$builder` + `$elementor_data` params and builder-aware hashing + meta set/clear.
- **Modify `inc/setup-wizard.php`** — builder selector (two radio cards), Elementor banner, save `builder`, build gate, admin-notice mention.
- **Modify `style.css`** — version 0.5.0.
- **Modify `README.md`** — document the Elementor option.

## Plugin shortcodes reused verbatim (into Elementor `shortcode` widgets)

- Home: `[mytrip-search-form]`
- Search Results: `[mytrip_search_results]`, `[mytrip-side-form]`
- Boat Details: `[mytrip-boat-banner-photos]`, `[mytrip_boat_description]`, `[mytrip-available-cabins]`, `[mytrip-boat-itineraries]`, `[mytrip-boat-gallery]`, `[mytrip-boat-facilities]`, `[mytrip-boat-policies]`, `[mytrip-min-price]`

## Verification (per page, via chrome-devtools)

Build each builder, screenshot the 5 front-end pages at desktop + mobile, open each in the Elementor editor to confirm no recovery errors, confirm the search form + plugin shortcodes render, confirm full-bleed + brand colours, confirm switching builders on an unedited page converts and on an edited page is skipped, confirm Gutenberg path still identical to 0.4.4.
