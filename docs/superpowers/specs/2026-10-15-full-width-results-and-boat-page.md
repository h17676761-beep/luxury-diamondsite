# Full-width results + horizontal search bar + complete boat page

**Date:** 2026-10-15
**Scope:** bounded change to the existing `search-results` and `boat-details` pages, in both builders.

> **Update 2026-10-16 (v0.6.1):** the "refine your search" sidebar was removed from the search-results page in both builders — the results list now spans the full width. The horizontal search form in the top bar is the only search control on the page. Also removed stray non-block HTML comments from the `search-results` and `boat-details` patterns that were making their container blocks report as invalid in the Gutenberg editor.

## Goal

Three owner-facing improvements, applied identically in Gutenberg and Elementor:

1. **Search results = full width.** The page used to be capped at the 1240px content width. Now the title band and the search bar reach the viewport edge and the content uses the wide width, matching the home page.
2. **Horizontal search form at the top of search results.** `[mytrip-search-form layout="horizontal"]` sits in a white card across the top of the results page (the plugin ships the single-row layout; the theme only frames and re-brands it). The existing "refine your search" sidebar stays.
3. **Complete, full-width boat page.** The boat-details page is now full width (full-bleed banner) and renders every boat shortcode the plugin exposes.

## Full-width mechanism

`theme.json`: `contentSize` 1240 / `wideSize` 1360, `useRootPaddingAwareAlignments: true`.

- **Gutenberg:** the page's outer wrapper group was `{"layout":{"type":"constrained","contentSize":"100%"}}`, which (as a non-aligned child of the constrained `post-content`) capped the whole page at `contentSize` = 1240px. It is now `{"align":"full","layout":{"type":"constrained"}}`, so `align:full` bands break out to the viewport edge and `align:wide` content uses 1360. This mirrors the fix already applied to `home.php` in v0.4.4.
- **Elementor:** the body sections get `stretch_section => section-stretched` so the section spans the viewport; content stays boxed. The banner was already stretched.

## Boat page sections (main column order)

description · **vessel specifications** (`[mytrip-boat-features]`) · cabins & availability · **upcoming departures** (`[mytrip-boat-next-departures]`) · itinerary · **deck plans** (`[mytrip-boat-deckplans]`) · gallery · **what's included** (`[mytrip_boat_included]`) · **not included** (`[mytrip_boat_not_included]`) · facilities · policies. Sticky aside: min-price + "view cabins & dates".

New sections are marked **bold**. All resolve the current boat from the `boat_id` query param (same as the existing description/cabins shortcodes). For boats whose plugin data is incomplete, a section renders as a heading with no content — a documented plugin data gap, not a theme bug.

## CSS notes

- New `.search-topbar` block frames the horizontal form and re-brands the plugin's teal utility buttons (Show filters / cabin popup) to the theme's slate/ghost look.
- The previously-global `.mytrip-search-button { width: 100% }` rule was scoped to `.booking-panel` so it no longer stretches the horizontal search button.

## Verification (wptests.local, boat_id 53 "Elite")

Both builders: all sections render with real data, no Gutenberg "invalid content" and no Elementor recovery errors; section width == viewport (full-width); mobile (≤500px) has no horizontal overflow, the horizontal form wraps, and the results/boat columns stack. `php -l` clean on all PHP.
