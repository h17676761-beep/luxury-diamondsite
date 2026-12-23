# MyTrip Cruise — Theme Setup Wizard & Editable Pages — Design

**Date:** 2026-10-08
**Repo:** `mytrip-cruise-theme` (WordPress block/FSE theme, v0.3.3)
**Status:** Design approved in chat; pending written-spec review.

## Goal

A company installs the **MyTrip Cruise** theme alongside the **MyTrip.AI Cruise Booking Engine** plugin and, through a short setup **wizard**, gets a **branded, working cruise site whose pages it can edit in the normal Gutenberg page editor** — never touching HTML or Site-Editor templates.

## Problem (today)

The theme is a block (FSE) theme whose designed layouts (hero, featured ship, results list, boat-detail) live **baked into `templates/*.html`** as block markup, with demo content hardcoded (e.g. hero "Voyage the Galápagos", ship "M/C Endemic", `http://localhost/cruisefree/...` image URLs). To change anything a company must edit the **template** in the Site Editor. That is the wrong tool for a non-technical owner and risks breaking the layout.

## Approach (chosen: "A")

Move the designed layouts out of templates and into **registered block patterns**; a **theme-owned wizard** collects branding + company data and **generates real pages** whose content is those patterns (values filled in), so every page is editable in the ordinary page editor. Branding is applied the WordPress-native way (user **Global Styles** + `custom_logo` + site identity) so it stays editable later and survives theme updates. The wizard **coordinates with the plugin** rather than duplicating its work.

### Decisions locked in brainstorming
1. **Wizard location:** lives in the **theme**; runs on theme activation; detects and coordinates with the plugin (does not fold into the plugin's wizard).
2. **Pages built (all editable Gutenberg):** Home, Search Results, Boat Details, About, Contact.
3. **3 brand colors → palette roles:** Primary → `teal`, Dark band → `deep`, Accent → `brass`. Neutrals (`ink`, `ink-soft`, `paper`, `paper-2`) stay fixed as the structural base. (`teal-bright` aqua stays as the theme default.)
4. **Contact page has NO form** and **no forms-plugin dependency** — it ships company contact details + a `mailto:` button; the owner adds a forms plugin later if they want.
5. Fonts are **not** customized by the wizard (out of scope).

---

## Component 1 — Block patterns (editable layouts)

Register patterns under `patterns/` (PHP files with the pattern header; auto-registered by WP for block themes). Each pattern is authored from the **current template markup**, with two changes:
- All colors reference **palette slugs** (`has-teal-*`, `var:preset|color|deep`, etc.) — never raw hex — so Global-Styles recolor flows through.
- Company-specific values become **wizard-substituted placeholders** (see Component 2 for the token mechanism).

Patterns:

| Pattern file | Slug | Source template | Editable placeholders | Plugin shortcodes wrapped |
|---|---|---|---|---|
| `patterns/home.php` | `mytrip-cruise/home` | `front-page.html` | company name, tagline/kicker, hero image, featured-ship copy/image, CTA copy | `[mytrip-search-form]` |
| `patterns/search-results.php` | `mytrip-cruise/search-results` | `page-search-results.html` | heading band copy, "refine" sidebar copy | `[mytrip_search_results]`, `[mytrip-side-form]` |
| `patterns/boat-details.php` | `mytrip-cruise/boat-details` | `page-boat-details.html` | section labels/copy | `[mytrip-boat-banner-photos]`, `[mytrip-boat-gallery]`, `[mytrip-boat-itineraries]`, `[mytrip-available-cabins]`, `[mytrip-boat-facilities]`, `[mytrip-boat-policies]`, `[mytrip-min-price]` |
| `patterns/about.php` | `mytrip-cruise/about` | (new) | company name, description, image | — |
| `patterns/contact.php` | `mytrip-cruise/contact` | (new) | company name, email, phone, address; `mailto:` button | — |

Patterns are registered with `"Inserter": true` so owners can also re-insert a section from the editor's pattern library. The plugin shortcodes remain inside the page content; the surrounding layout/copy is freely editable.

---

## Component 2 — The setup wizard (theme-owned)

### Location & trigger
- A hidden admin page: `Appearance → MyTrip Cruise Setup` (`themes.php?page=mytrip-cruise-setup`), registered only for `manage_options`.
- On `after_switch_theme`: set a one-shot option (`mytrip_cruise_activation_redirect`) and, on the next admin load, `wp_safe_redirect` to the wizard (guarded like the plugin's own wizard — skip on AJAX/cron/network, only once). An admin **notice** on Plugins/Themes screens is the fallback ("Finish setting up MyTrip Cruise").
- Re-runnable any time from the Appearance submenu.

### Steps
1. **Welcome + plugin check.** Detect the plugin (active + class/option present). If missing/inactive → block Build, link to Plugins. If active but its install wizard hasn't completed (`mytrip_wizard_completed` falsy) → show a one-line note and a link to run it; the theme wizard still works (it can create the plugin pages itself — see Component 4).
2. **Company info.** `company_name`, `tagline`, `email`, `phone`, `address` (textarea).
3. **Brand.** Logo (media uploader → attachment id), hero/banner image (media uploader → attachment id), and 3 color pickers: Primary / Dark band / Accent (defaults = current theme values `#425563` / `#3A4A57` / `#C2A878`).
4. **Build (review → run).** Validates, then runs the Builder (Components 3–5). Shows a completion checklist with links: View site, Edit Home/About/Contact, Styles.

### Data model & idempotency
- One option `mytrip_cruise_setup` (array): `version`, `pages` (slug → page id created by the wizard), `applied_at`, plus the collected inputs for re-edit/pre-fill.
- **Idempotent:** on re-run, branding (Global Styles, logo, identity, menu) is re-applied unconditionally; **page content is only (re)written when the page did not exist or is still the wizard's original content** (compare a stored hash). If the owner has edited a page, the wizard leaves it and offers an explicit per-page "Reset to default layout" action. This prevents clobbering edits — the whole point of the feature.

### Placeholder/token mechanism
Patterns contain neutral default copy and well-known tokens (e.g. `{{company_name}}`, `{{tagline}}`, `{{hero_image}}`, `{{email}}`). The Builder loads the pattern's rendered markup (`do_blocks` is NOT used — we keep raw block markup) and does a strict token replacement before writing `post_content`. Image tokens resolve to the uploaded attachment's URL **and** id (so the block keeps `wp:image {"id":N}` for the Media Library link). Tokens with no value fall back to the pattern's default copy.

---

## Component 3 — Branding application (native, stays editable)

- **Colors → user Global Styles.** Write/merge the active theme's user Global Styles record (the `wp_global_styles` CPT that Site Editor → Styles edits), setting `settings.color.palette` overrides for `teal`/`deep`/`brass` to the chosen hex. Use the WP API path (`WP_Theme_JSON_Resolver::get_user_global_styles_post()` / update its `post_content` JSON) rather than overwriting `theme.json`, so the change is user-editable afterward and update-safe. Neutrals untouched.
- **Logo → `custom_logo`** theme mod (attachment id). Update `parts/header.html` to use **`wp:site-logo`** with the existing `wp:site-title` kept as a fallback when no logo is set.
- **Site identity:** `blogname` = company name, `blogdescription` = tagline.
- Fonts unchanged.

---

## Component 4 — Pages, menu & plugin coordination

### Page creation (via the Builder)
For each of the 5 pages: find-or-create by a known slug, set template, set content from the pattern (subject to the idempotency rule).

| Page | Slug | Template used | Front-page? | Source of truth |
|---|---|---|---|---|
| Home | `home` (or site front) | `front-page.html` (thin) | yes (`show_on_front=page`, `page_on_front`) | theme pattern |
| Search Results | from `mytrip_results_page_id` else `search-results` | `page-search-results.html` (thin) | no | **reuse plugin page id**; set content to theme pattern |
| Boat Details | from `mytrip_boat_details_page_id` else `boat-details` | `page-boat-details.html` (thin) | no | **reuse plugin page id**; set content to theme pattern |
| About | `about` | `page.html` | no | theme pattern |
| Contact | `contact` | `page.html` | no | theme pattern |

### Plugin coordination
- **Reuse, don't duplicate:** read `mytrip_results_page_id` and `mytrip_boat_details_page_id`; if set, write the theme's richer pattern into those existing pages (keeping the same shortcodes) instead of creating new ones. If unset (plugin wizard not run), create them with the required shortcodes so the theme works standalone.
- **Search form:** the Home hero already carries `[mytrip-search-form]`. If the plugin created a separate search-form page (`mytrip_search_form_page_id`), the wizard does **not** also force one and does not set it as the home page (Home wins). Note this in the completion screen.
- **Mode-agnostic:** works for `local`, `gds`, or `both` — the shortcodes render whatever the plugin is configured for.

### Navigation menu
Create/populate the header's `wp:navigation` (a `wp_navigation` post): Home, (Fleet→)About, Contact, and a "Cruises/Search" link to the Search Results page. Assign it so `parts/header.html`'s navigation block renders it.

---

## Component 5 — Templates (slimming)

The designed markup moves into patterns; templates become thin renderers:
- `front-page.html` → `header` + full-width `wp:post-content` + `footer` (no post-title; hero lives in the Home page content).
- `page-search-results.html` → `header` + full-width `wp:post-content` + `footer` (layout lives in the page content).
- `page-boat-details.html` → `header` + full-width `wp:post-content` + `footer`.
- `page.html` → unchanged (post-title + post-content) — used by About/Contact, whose H1 is the page title.
- `index.html` → unchanged fallback.
- `parts/header.html` → add `wp:site-logo` (keep `wp:site-title` as fallback); navigation unchanged.
- `parts/footer.html` → reference site identity / contact tokens if present (minor; keep existing design).
- `style.css` keeps the supplementary CSS (hero, sticky cards, plugin-output styling) — classes used by patterns are preserved.

---

## Error handling & edge cases
- **No plugin / inactive:** wizard loads, Build is blocked with a clear message + link; branding-only can still be applied (optional) but pages that depend on shortcodes are deferred.
- **Media upload failure:** keep the pattern's default/placeholder image; surface a non-fatal notice.
- **Re-run after edits:** per-page idempotency (hash compare) protects owner edits; explicit "Reset to default layout" per page.
- **Plugin wizard runs later:** it reuses the same option-stored page ids, so it will not create duplicates; if it rewrites its pages' content, the owner can re-run the theme wizard's per-page reset. (Document the recommended order: plugin first, then theme — but both orders are supported.)
- **Global Styles already customized:** merge (only the three slugs), don't overwrite the whole record.

## Testing strategy
Behavioral, on the **blank site** (`localhost:8090`) plus `wptests.local`:
- Fresh install: activate plugin → activate theme → wizard redirects. Run wizard with sample company + logo + hero + 3 colors.
- Assert (wp-cli / DB): 5 pages exist with expected slugs; Home is front page; `custom_logo` set; `wp_global_styles` has the three palette overrides; nav menu populated; plugin page ids reused (no duplicates).
- Assert (Playwright): front end renders branded hero + working search; results/detail render plugin data inside the theme layout; About/Contact show company data; editing a page in wp-admin changes the front end (proves editability).
- Idempotency: re-run wizard → branding re-applied, edited page preserved; "Reset to default layout" restores a page.
- No-plugin guard: deactivate plugin → wizard blocks Build with the message.

## Out of scope (YAGNI)
- Font/typography customization. Multi-language. A demo-content importer beyond the wizard. A bundled forms plugin. Child-theme generation. Changing the plugin's own wizard.

## Open risks
- Writing user Global Styles via the WP API across WP 6.5–6.7 versions (API shape) — verify on the target WP versions during implementation.
- Token substitution into block markup must not corrupt block delimiters — keep tokens outside JSON attribute values where possible (use them in text nodes and in `id`/`url` pairs handled explicitly).
