# MyTrip Cruise — WordPress theme

A turnkey WordPress **block theme** that is a presentation skin for the **MyTrip.AI Cruise Booking Engine** plugin. Activate the theme alongside the plugin and the cruise site looks designed and works out of the box — the search form is placed for you and the plugin's search, results and boat-detail screens are styled to match.

> The theme is **presentation only**. All cruise data (boats, departures, cabins, itineraries, prices) comes from the plugin. The theme never stores boat data.

## Requirements

- WordPress 6.5+
- The **MyTrip.AI Cruise Booking Engine** plugin, active
- PHP 7.4+

## Design

Understated luxury-expedition, inspired by Aqua Expeditions:

- **Palette:** slate `#425563` on cloud-grey `#ECEEEF`, white cards, near-black ink, a champagne hairline accent.
- **Type:** Cormorant Garamond (display serif) + Jost (geometric sans); uppercase, letter-spaced headings.
- **Controls:** squared (2px) minimal buttons; cinematic full-bleed photography.

Design tokens live in `theme.json`; everything is swappable via the Site Editor's Global Styles.

## Structure

```
mytrip-cruise/
├── style.css                      # theme header + supplementary CSS (plugin output styling)
├── theme.json                     # design tokens (v3): palette, type, spacing, element styles
├── functions.php                  # fonts + stylesheet enqueue, theme supports
├── templates/
│   ├── index.html                 # fallback
│   ├── page.html                  # generic page
│   ├── front-page.html            # home: hero + search, featured ship, life-aboard, CTA
│   ├── page-search-results.html   # full-width results list
│   └── page-boat-details.html     # banner + full-width alternating detail bands
└── parts/
    ├── header.html
    └── footer.html
```

The two page templates resolve automatically by page slug (`search-results`, `boat-details`) — the plugin creates those pages on activation.

## Pages at a glance

- **Search results** — a full-width page: a title band, a **horizontal search form** across the top, then the results list spanning the full width.
- **Boat details** — a full-width page with a full-bleed photo banner, then every boat shortcode the plugin offers laid out as a stack of **full-width bands with alternating backgrounds**: description, vessel specifications, cabins & availability, **upcoming departures**, itinerary, deck plans, gallery, what's included / not included, facilities and policies. Each section's content spans the full container width (no narrow column, no Elementor-Pro-only sticky sidebar).

The home page's hero carries a **horizontal search form** in a white card.

Both pages are built identically in Gutenberg and Elementor.

## Known plugin gaps (not theme bugs — for the plugin dev)

- The boat-details page includes `[mytrip-boat-facilities]`, `[mytrip-boat-policies]`, `[mytrip_boat_included]`, `[mytrip_boat_not_included]`, `[mytrip-boat-deckplans]` and `[mytrip-min-price]`. For some boats the plugin has no data for these, so a section may render as a heading with no content and the price card may show *"Contact Us for pricing information"* (a data gap in the plugin, not a theme bug).

## Setup wizard

1. Activate the MyTrip Cruise Booking Engine plugin, then activate this theme.
2. The setup wizard opens (Appearance → MyTrip Cruise Setup). It requires the plugin; without it the wizard page still renders but shows a warning notice, and submitting **Build** redirects back without building anything.
3. Enter company name, tagline, about text, contact details, logo and hero image (the hero is wizard-driven), and pick the three brand colors.
4. Click **Build**. The wizard sets the site title, applies the colors to Global Styles, and creates Home, About and Contact (reusing the plugin's search-results and boat-details pages), a primary navigation, and sets Home as the front page. Re-running is idempotent.
5. Every page is a normal page under **Pages** and is fully editable in the block editor. The secondary images (featured ship, life aboard, CTA) ship as editable bundled placeholders; swap them in the page editor. Restyle the whole site under **Appearance → Editor → Styles**.

### Page builder: Gutenberg or Elementor

The **Page builder** card lets the owner build the same pages with either the native block editor (default) or **Elementor**:

- **WordPress (Gutenberg)** — the default; no extra plugin needed.
- **Elementor** — builds each page as an Elementor document, editable in Elementor. If the owner picks Elementor while the plugin isn't installed/active, the wizard shows an install/activate prompt (the same way it prompts for the booking-engine plugin) and declines to build until Elementor is ready — company details are still saved.

Both builders produce the same design, reuse the same brand colours and the same booking-engine shortcodes, and render inside the theme's own header/footer and templates. Switching builders rebuilds the five pages in the chosen builder; a page you've hand-edited is detected and left untouched, in either builder.

## Notes

- Fonts load from Google Fonts for now; self-host before shipping (and when licensing the exact Canela / Century Gothic faces).
