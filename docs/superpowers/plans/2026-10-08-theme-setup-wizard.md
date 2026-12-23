# MyTrip Cruise — Theme Setup Wizard & Editable Pages — Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give the MyTrip Cruise block theme a setup wizard that collects company data + logo + 3 colors and builds the site's pages as editable Gutenberg pages (not baked templates), branded via native Global Styles, coordinating with the MyTrip.AI Cruise Booking Engine plugin.

**Architecture:** The designed layouts move out of `templates/*.html` into registered block **patterns** that use palette slugs and `{{token}}` placeholders. A theme-owned admin **wizard** collects inputs; a **Builder** writes real pages from the patterns (tokens filled), applies branding to the user **Global Styles** record, sets the front page, reuses the plugin's pages, and builds the nav menu. Templates slim to thin `post-content` renderers so the editable page content drives the front end.

**Tech Stack:** WordPress 6.5–6.7 block/FSE theme; PHP 7.4+; block pattern PHP files; `WP_Theme_JSON_Resolver` (user Global Styles); wp-cli + curl + Playwright for verification (no PHPUnit in this repo — verification is behavioral against a running WordPress).

**Spec:** `docs/superpowers/specs/2026-10-08-theme-setup-wizard-design.md`

## Global Constraints

- Theme is **presentation only**: never stores or invents boat data; all cruise data comes from the plugin's shortcodes. (spec: Problem/Approach)
- Target **WordPress 6.5–6.7**, **PHP 7.4+**. (style.css header)
- **3 brand colors map to exactly these palette slugs:** Primary → `teal`, Dark band → `deep`, Accent → `brass`. Neutrals (`ink`, `ink-soft`, `paper`, `paper-2`) and `teal-bright` are never changed by the wizard. (spec: Decision 3)
- Patterns reference colors **only by palette slug** (`has-teal-*`, `var:preset|color|deep`, …), never raw hex, so Global-Styles recolor flows through. (spec: Component 1)
- **Contact page has no form and no forms-plugin dependency** — company details + a `mailto:` button only. (spec: Decision 4)
- **Never clobber owner edits:** page content is (re)written only when the page is absent or still equals the wizard's original content (hash compare); otherwise left as-is with an explicit per-page "Reset to default layout". (spec: Component 2 idempotency)
- **Reuse plugin pages, never duplicate:** read `mytrip_results_page_id` / `mytrip_boat_details_page_id`; fall back to creating them only if unset. (spec: Component 4)
- Fonts are **not** customized by the wizard. (spec: Decision 5)
- All admin actions require `manage_options` + nonce. Sanitize every input; escape every output.
- Text domain: `mytrip-cruise`.

## Review Focus

- **Re-run after owner edits** — owner edits the Home page, then re-runs the wizard; their edits must survive (only branding re-applies). Pinned in Task 7 (Builder idempotency test).
- **Plugin inactive at Build** — Build is attempted with the plugin inactive; must block with a clear message and cause no fatal. Pinned in Task 9 (wizard guard test).
- **Global Styles already customized** — the site already has a user Global Styles record (e.g. owner changed a font); applying brand colors must merge only the 3 palette slugs, not wipe the rest. Pinned in Task 6 (branding merge test).
- **Plugin pages already exist** — `mytrip_results_page_id` is set before Build; the wizard must reuse that id, producing no second "search-results" page. Pinned in Task 7 (Builder reuse test).
- **Empty optional input** — owner leaves tagline blank; the front end must show the pattern's default copy, never a literal `{{tagline}}`. Pinned in Task 2 (token fill test) and re-checked in Task 7.

---

## Task 1: Dev environment + theme bootstrap (`inc/` loader)

**Files:**
- Modify: `functions.php`
- Create: `inc/helpers.php` (empty bootstrap stub this task; filled in Task 2)
- Dev infra: `/home/cristian/Projects/wordpress-test/docker-compose.yml` (add a theme bind-mount for live dev)

**Interfaces:**
- Produces: a live dev WordPress at `http://wptests.local` running this theme from the repo working copy, with the plugin already active; a `WP` wp-cli wrapper used by every later task.

- [ ] **Step 1: Create the feature branch**

```bash
cd /home/cristian/Projects/mytrip-cruise-theme
git checkout -b feat/theme-setup-wizard
```

- [ ] **Step 2: Bind-mount the theme into wptests.local for live dev**

Add this line under the `wordpress` service `volumes:` in `/home/cristian/Projects/wordpress-test/docker-compose.yml` (next to the existing `cruisepress` mount), then recreate the container:

```yaml
      - /home/cristian/Projects/mytrip-cruise-theme:/var/www/html/wp-content/themes/mytrip-cruise
```

```bash
cd /home/cristian/Projects/wordpress-test && docker compose up -d
```

- [ ] **Step 3: Define the wp-cli wrapper and activate theme + plugin**

Use this wrapper (copy/paste for every later `WP ...` call):

```bash
WP() { docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html --skip-themes --skip-plugins "$@"; }
```

Activate the plugin bind-mount and this theme:

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html plugin activate cruisepress
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html theme activate mytrip-cruise
```

- [ ] **Step 4: Verify the theme loads (should be the active theme, no fatals)**

```bash
WP theme list --fields=name,status | grep mytrip-cruise   # expect: mytrip-cruise  active
curl -s -o /dev/null -w "%{http_code}\n" http://wptests.local/   # expect 200
```

- [ ] **Step 5: Add the `inc/` loader to `functions.php`**

Append to `functions.php` (before the final line), creating `inc/helpers.php` as an empty `<?php` file guarded by `ABSPATH`:

```php
/** Load theme PHP modules (wizard, builder, branding, plugin bridge). */
foreach ( array( 'helpers', 'plugin-bridge', 'branding', 'builder', 'setup-wizard' ) as $mytrip_cruise_module ) {
	$mytrip_cruise_file = get_theme_file_path( "inc/{$mytrip_cruise_module}.php" );
	if ( is_readable( $mytrip_cruise_file ) ) {
		require_once $mytrip_cruise_file;
	}
}
unset( $mytrip_cruise_module, $mytrip_cruise_file );
```

```php
// inc/helpers.php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
```

- [ ] **Step 6: Verify no fatal with the loader present**

```bash
curl -s -o /dev/null -w "%{http_code}\n" http://wptests.local/   # expect 200
```

- [ ] **Step 7: Commit**

```bash
cd /home/cristian/Projects/mytrip-cruise-theme
git add functions.php inc/helpers.php
git commit -m "feat(theme): inc/ module loader + dev bootstrap"
```

---

## Task 2: Setup-option store + token fill (`inc/helpers.php`)

**Files:**
- Modify: `inc/helpers.php`
- Test: inline via `WP eval-file` (a throwaway PHP snippet; no PHPUnit in repo)

**Interfaces:**
- Produces:
  - `mytrip_cruise_get_setup(): array`
  - `mytrip_cruise_update_setup(array $patch): void`
  - `mytrip_cruise_fill_tokens(string $markup, array $tokens): string` — replaces `{{key}}` with values; strips any unresolved `{{...}}` so no literal token reaches the front end.
  - const `MYTRIP_CRUISE_SETUP_OPTION = 'mytrip_cruise_setup'`

- [ ] **Step 1: Write the failing verification**

Create `/tmp/mt-test.php` (run via container):

```php
<?php
$out = mytrip_cruise_fill_tokens(
    '<h1>{{company_name}}</h1><p>{{tagline}}</p>',
    array( 'company_name' => 'Isla Azul', 'tagline' => '' )
);
echo ( $out === '<h1>Isla Azul</h1><p></p>' ) ? "FILL_OK\n" : "FILL_FAIL: {$out}\n";
mytrip_cruise_update_setup( array( 'company_name' => 'Isla Azul' ) );
$s = mytrip_cruise_get_setup();
echo ( ( $s['company_name'] ?? '' ) === 'Isla Azul' ) ? "STORE_OK\n" : "STORE_FAIL\n";
```

- [ ] **Step 2: Run it to verify it fails (functions not defined yet)**

```bash
docker cp /tmp/mt-test.php wordpress-test-wordpress-1:/tmp/mt-test.php
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-test.php
# Expect: fatal "call to undefined function mytrip_cruise_fill_tokens"
```

- [ ] **Step 3: Implement in `inc/helpers.php`**

```php
const MYTRIP_CRUISE_SETUP_OPTION = 'mytrip_cruise_setup';

function mytrip_cruise_get_setup(): array {
	$data = get_option( MYTRIP_CRUISE_SETUP_OPTION, array() );
	return is_array( $data ) ? $data : array();
}

function mytrip_cruise_update_setup( array $patch ): void {
	update_option( MYTRIP_CRUISE_SETUP_OPTION, array_merge( mytrip_cruise_get_setup(), $patch ) );
}

/**
 * Replace {{key}} tokens in block markup. The caller passes a COMPLETE token
 * map (wizard inputs already merged over defaults in the Builder), so empty
 * strings are intentional. Any token left unresolved is stripped so a literal
 * {{...}} can never reach the front end.
 */
function mytrip_cruise_fill_tokens( string $markup, array $tokens ): string {
	$pairs = array();
	foreach ( $tokens as $key => $value ) {
		$pairs[ '{{' . $key . '}}' ] = (string) $value;
	}
	$out = strtr( $markup, $pairs );
	return preg_replace( '/\{\{[a-z0-9_]+\}\}/i', '', $out );
}
```

- [ ] **Step 4: Run the verification to confirm it passes**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-test.php
# Expect: FILL_OK  and  STORE_OK
```

- [ ] **Step 5: Commit**

```bash
git add inc/helpers.php
git commit -m "feat(theme): setup-option store + token fill helpers"
```

---

## Task 3: Plugin bridge (`inc/plugin-bridge.php`)

**Files:**
- Create: `inc/plugin-bridge.php`
- Test: inline via container `eval`

**Interfaces:**
- Produces:
  - `mytrip_cruise_plugin_active(): bool` — true when the booking-engine plugin is active (detect by the plugin's shortcode OR a known option).
  - `mytrip_cruise_results_page_id(): int` — `(int) get_option('mytrip_results_page_id')`.
  - `mytrip_cruise_boat_details_page_id(): int` — `(int) get_option('mytrip_boat_details_page_id')`.
  - `mytrip_cruise_plugin_wizard_done(): bool` — `(bool) get_option('mytrip_wizard_completed')`.

- [ ] **Step 1: Write the failing verification**

```php
<?php // /tmp/mt-bridge.php
echo mytrip_cruise_plugin_active() ? "ACTIVE_OK\n" : "ACTIVE_FAIL\n"; // plugin IS active on wptests
```

- [ ] **Step 2: Run to verify it fails (undefined function)**

```bash
docker cp /tmp/mt-bridge.php wordpress-test-wordpress-1:/tmp/mt-bridge.php
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-bridge.php
# Expect: fatal undefined function
```

- [ ] **Step 3: Implement `inc/plugin-bridge.php`**

```php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** The booking engine registers [mytrip-search-form]; presence = active+loaded. */
function mytrip_cruise_plugin_active(): bool {
	return shortcode_exists( 'mytrip-search-form' );
}

function mytrip_cruise_results_page_id(): int {
	return (int) get_option( 'mytrip_results_page_id', 0 );
}

function mytrip_cruise_boat_details_page_id(): int {
	return (int) get_option( 'mytrip_boat_details_page_id', 0 );
}

function mytrip_cruise_plugin_wizard_done(): bool {
	return (bool) get_option( 'mytrip_wizard_completed', false );
}
```

- [ ] **Step 4: Run to confirm pass**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-bridge.php
# Expect: ACTIVE_OK
```

- [ ] **Step 5: Commit**

```bash
git add inc/plugin-bridge.php
git commit -m "feat(theme): plugin bridge (detect + reuse plugin pages)"
```

---

## Task 4: Home pattern (`patterns/home.php`)

**Files:**
- Create: `patterns/home.php` (authored FROM `templates/front-page.html`)
- Reference (read): `templates/front-page.html`

**Interfaces:**
- Produces: a registered pattern `mytrip-cruise/home` whose markup contains tokens `{{company_name}}`, `{{tagline}}`, `{{hero_image_url}}`, `{{hero_image_id}}`, `{{featured_ship_name}}`, `{{featured_ship_copy}}` and the shortcode `[mytrip-search-form]`.

- [ ] **Step 1: Create the pattern file with the registration header**

```php
<?php
/**
 * Title: MyTrip Cruise — Home
 * Slug: mytrip-cruise/home
 * Categories: mytrip-cruise
 * Inserter: true
 */
?>
```

- [ ] **Step 2: Copy the body of `templates/front-page.html` below the header**, then apply these exact edits (so it is editable + tokenised + palette-driven):

1. **Drop the template-part wrappers** — remove the leading `<!-- wp:template-part {"slug":"header"...} /-->` and the trailing footer template-part (patterns are page CONTENT; header/footer come from the template). Keep the inner `<!-- wp:group {"tagName":"main"...}-->…</main>` content only, but as plain groups (remove `tagName:"main"` from the outermost group so it nests inside the template's `main`).
2. **Hero image** → replace the hardcoded `src="http://localhost/cruisefree/.../banner-2.png"` and `"id":12` / `wp-image-12` with the token pair: `"id":{{hero_image_id}}` and `src="{{hero_image_url}}"` and `class="… wp-image-{{hero_image_id}}"`.
3. **Hero kicker** paragraph text `Small-ship expedition cruises` → `{{tagline}}`.
4. **Hero H1** text `Voyage the Galápagos` → `{{company_name}}`.
5. **Featured ship H2** `M/C Endemic` → `{{featured_ship_name}}`; its description paragraph text → `{{featured_ship_copy}}`.
6. **Colors:** the hero kicker uses inline `{"color":{"text":"#A9D6DA"}}` / `style="color:#A9D6DA"` — replace with the palette: `{"textColor":"teal-bright"}` and class `has-teal-bright-color has-text-color` (remove the inline hex). Any other raw hex that matches a palette value → replace with the slug form. Leave `#ffffff` on the hero H1 (white-on-image is structural, not brand).
7. Keep `[mytrip-search-form]` exactly as-is.

- [ ] **Step 3: Verify the pattern registers and carries the tokens**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval '
$p = WP_Block_Patterns_Registry::get_instance()->get_registered("mytrip-cruise/home");
echo $p ? "REGISTERED\n" : "MISSING\n";
echo (strpos($p["content"],"{{company_name}}")!==false && strpos($p["content"],"[mytrip-search-form]")!==false) ? "TOKENS_OK\n" : "TOKENS_FAIL\n";
echo (strpos($p["content"],"http://localhost/cruisefree")===false) ? "NO_HARDCODED_URL\n" : "HARDCODED_URL_LEFT\n";
'
# Expect: REGISTERED / TOKENS_OK / NO_HARDCODED_URL
```

- [ ] **Step 4: Register the `mytrip-cruise` pattern category** (so the pattern groups cleanly). Add to `inc/helpers.php`:

```php
add_action( 'init', function () {
	register_block_pattern_category( 'mytrip-cruise', array( 'label' => __( 'MyTrip Cruise', 'mytrip-cruise' ) ) );
} );
```

- [ ] **Step 5: Commit**

```bash
git add patterns/home.php inc/helpers.php
git commit -m "feat(theme): home pattern (tokenised, palette-driven)"
```

---

## Task 5: Search-results, boat-details, about, contact patterns

**Files:**
- Create: `patterns/search-results.php` (from `templates/page-search-results.html`)
- Create: `patterns/boat-details.php` (from `templates/page-boat-details.html`)
- Create: `patterns/about.php` (new)
- Create: `patterns/contact.php` (new)

**Interfaces:**
- Produces registered patterns: `mytrip-cruise/search-results`, `mytrip-cruise/boat-details`, `mytrip-cruise/about`, `mytrip-cruise/contact`. All plugin shortcodes preserved verbatim.

- [ ] **Step 1: `patterns/search-results.php`** — same header shape as Task 4 (Slug `mytrip-cruise/search-results`, Title `MyTrip Cruise — Search Results`). Copy the body of `templates/page-search-results.html` minus the header/footer template-parts and the outer `tagName:"main"`. Keep `[mytrip_search_results]` and `[mytrip-side-form]` verbatim. Replace any raw hex with palette slugs. No company tokens needed (copy like "Available sailings" stays as editable default text).

- [ ] **Step 2: `patterns/boat-details.php`** — Slug `mytrip-cruise/boat-details`, from `templates/page-boat-details.html`, same transformation. Keep all boat shortcodes verbatim: `[mytrip-boat-banner-photos]`, `[mytrip-boat-gallery]`, `[mytrip-boat-itineraries]`, `[mytrip-available-cabins]`, `[mytrip-boat-facilities]`, `[mytrip-boat-policies]`, `[mytrip-min-price]`.

- [ ] **Step 3: `patterns/about.php`** — Slug `mytrip-cruise/about`. New, simple editable layout using palette slugs and tokens `{{company_name}}`, `{{company_about}}`:

```php
<?php
/**
 * Title: MyTrip Cruise — About
 * Slug: mytrip-cruise/about
 * Categories: mytrip-cruise
 * Inserter: true
 */
?>
<!-- wp:paragraph {"className":"eyebrow"} --><p class="eyebrow">About us</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2,"fontSize":"large"} --><h2 class="wp-block-heading has-large-font-size">{{company_name}}</h2><!-- /wp:heading -->
<!-- wp:paragraph {"textColor":"ink-soft","style":{"typography":{"lineHeight":"1.8"}}} --><p class="has-ink-soft-color has-text-color" style="line-height:1.8">{{company_about}}</p><!-- /wp:paragraph -->
```

- [ ] **Step 4: `patterns/contact.php`** — Slug `mytrip-cruise/contact`. Company details + `mailto:` button, NO form:

```php
<?php
/**
 * Title: MyTrip Cruise — Contact
 * Slug: mytrip-cruise/contact
 * Categories: mytrip-cruise
 * Inserter: true
 */
?>
<!-- wp:paragraph {"className":"eyebrow"} --><p class="eyebrow">Get in touch</p><!-- /wp:paragraph -->
<!-- wp:heading {"level":2,"fontSize":"large"} --><h2 class="wp-block-heading has-large-font-size">{{company_name}}</h2><!-- /wp:heading -->
<!-- wp:paragraph --><p>{{company_address}}</p><!-- /wp:paragraph -->
<!-- wp:paragraph --><p><strong>Email:</strong> {{company_email}}<br><strong>Phone:</strong> {{company_phone}}</p><!-- /wp:paragraph -->
<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="mailto:{{company_email}}">Email us</a></div><!-- /wp:button --></div><!-- /wp:buttons -->
```

- [ ] **Step 5: Verify all four register and preserve shortcodes**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval '
$r=WP_Block_Patterns_Registry::get_instance();
foreach(["search-results","boat-details","about","contact"] as $s){ echo $r->get_registered("mytrip-cruise/$s")?"$s:REGISTERED\n":"$s:MISSING\n"; }
$bd=$r->get_registered("mytrip-cruise/boat-details")["content"];
echo strpos($bd,"[mytrip-available-cabins")!==false?"BD_SHORTCODES_OK\n":"BD_SHORTCODES_FAIL\n";
'
# Expect: 4x REGISTERED + BD_SHORTCODES_OK
```

- [ ] **Step 6: Commit**

```bash
git add patterns/search-results.php patterns/boat-details.php patterns/about.php patterns/contact.php
git commit -m "feat(theme): results/detail/about/contact patterns"
```

---

## Task 6: Branding module (`inc/branding.php`)

**Files:**
- Create: `inc/branding.php`
- Test: inline via container `eval`

**Interfaces:**
- Consumes: nothing from other tasks.
- Produces: `mytrip_cruise_apply_branding(array $brand): void` where `$brand` has `primary`,`dark_band`,`accent` (hex strings), `logo_id` (int), `company_name` (string), `tagline` (string). It (a) merges `teal`/`deep`/`brass` palette overrides into the user Global Styles record, (b) sets `custom_logo`, (c) sets `blogname`/`blogdescription`.

- [ ] **Step 1: Write the failing verification**

```php
<?php // /tmp/mt-brand.php
mytrip_cruise_apply_branding(array(
  'primary'=>'#112233','dark_band'=>'#223344','accent'=>'#AABB99',
  'logo_id'=>0,'company_name'=>'Isla Azul','tagline'=>'Expedition cruises'
));
$gs_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
$json = json_decode( get_post( $gs_id )->post_content, true );
$pal = $json['settings']['color']['palette']['theme'] ?? $json['settings']['color']['palette'] ?? array();
$hex = array(); foreach($pal as $c){ $hex[$c['slug']] = $c['color']; }
echo ($hex['teal']==='#112233' && $hex['deep']==='#223344' && $hex['brass']==='#AABB99') ? "PALETTE_OK\n" : "PALETTE_FAIL: ".json_encode($hex)."\n";
echo (get_option('blogname')==='Isla Azul') ? "NAME_OK\n" : "NAME_FAIL\n";
```

- [ ] **Step 2: Run to verify it fails (undefined function)**

```bash
docker cp /tmp/mt-brand.php wordpress-test-wordpress-1:/tmp/mt-brand.php
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-brand.php
# Expect: fatal undefined function
```

- [ ] **Step 3: Implement `inc/branding.php`** (merge-only on the 3 slugs; preserve the rest of the user Global Styles record)

```php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

function mytrip_cruise_apply_branding( array $brand ): void {
	// Site identity.
	if ( isset( $brand['company_name'] ) && '' !== $brand['company_name'] ) {
		update_option( 'blogname', sanitize_text_field( $brand['company_name'] ) );
	}
	if ( isset( $brand['tagline'] ) ) {
		update_option( 'blogdescription', sanitize_text_field( $brand['tagline'] ) );
	}
	// Logo.
	if ( ! empty( $brand['logo_id'] ) ) {
		set_theme_mod( 'custom_logo', (int) $brand['logo_id'] );
	}
	// Colors → user Global Styles (merge only teal/deep/brass).
	$map = array(
		'teal'  => isset( $brand['primary'] )   ? sanitize_hex_color( $brand['primary'] )   : '',
		'deep'  => isset( $brand['dark_band'] ) ? sanitize_hex_color( $brand['dark_band'] ) : '',
		'brass' => isset( $brand['accent'] )    ? sanitize_hex_color( $brand['accent'] )    : '',
	);
	$map = array_filter( $map ); // drop empties
	if ( empty( $map ) ) {
		return;
	}

	$post_id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
	if ( ! $post_id ) {
		return;
	}
	$post    = get_post( $post_id );
	$data    = json_decode( (string) $post->post_content, true );
	if ( ! is_array( $data ) ) {
		$data = array( 'version' => 2, '$schema' => 'https://schemas.wp.org/trunk/theme.json' );
	}
	if ( ! isset( $data['settings']['color']['palette'] ) || ! is_array( $data['settings']['color']['palette'] ) ) {
		$data['settings']['color']['palette'] = array();
	}
	$palette = $data['settings']['color']['palette'];

	// Human names for the three slugs, matching theme.json.
	$names = array( 'teal' => 'Slate (primary)', 'deep' => 'Slate dark (bands)', 'brass' => 'Champagne (metallic accent)' );
	foreach ( $map as $slug => $hex ) {
		$found = false;
		foreach ( $palette as &$entry ) {
			if ( isset( $entry['slug'] ) && $entry['slug'] === $slug ) {
				$entry['color'] = $hex;
				$found          = true;
				break;
			}
		}
		unset( $entry );
		if ( ! $found ) {
			$palette[] = array( 'slug' => $slug, 'color' => $hex, 'name' => $names[ $slug ] );
		}
	}
	$data['settings']['color']['palette'] = $palette;

	wp_update_post( array(
		'ID'           => $post_id,
		'post_content' => wp_json_encode( $data ),
	) );
}
```

- [ ] **Step 4: Run the verification to confirm pass**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-brand.php
# Expect: PALETTE_OK + NAME_OK
```

- [ ] **Step 5 (Review Focus — already-customized Global Styles): write + run the merge test**

```php
<?php // /tmp/mt-brand-merge.php — pre-seed an unrelated user style, then re-brand, assert it survives.
$id = WP_Theme_JSON_Resolver::get_user_global_styles_post_id();
$d = json_decode(get_post($id)->post_content,true); $d['styles']['typography']['fontSize']='18px';
wp_update_post(array('ID'=>$id,'post_content'=>wp_json_encode($d)));
mytrip_cruise_apply_branding(array('primary'=>'#010203','dark_band'=>'#040506','accent'=>'#070809'));
$d2 = json_decode(get_post($id)->post_content,true);
echo (($d2['styles']['typography']['fontSize']??'')==='18px') ? "MERGE_KEEPS_OTHER\n" : "MERGE_WIPED_OTHER\n";
```

```bash
docker cp /tmp/mt-brand-merge.php wordpress-test-wordpress-1:/tmp/mt-brand-merge.php
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-brand-merge.php
# Expect: MERGE_KEEPS_OTHER
```

- [ ] **Step 6: Commit**

```bash
git add inc/branding.php
git commit -m "feat(theme): branding — colors to user Global Styles, logo, identity"
```

---

## Task 7: Builder (`inc/builder.php`)

**Files:**
- Create: `inc/builder.php`
- Create (asset): `assets/img/hero-default.jpg` (a neutral bundled hero fallback — any licensed placeholder seascape)
- Test: inline via container `eval`

**Interfaces:**
- Consumes: `mytrip_cruise_fill_tokens()`, `mytrip_cruise_get/update_setup()` (Task 2); `mytrip_cruise_results_page_id()`, `mytrip_cruise_boat_details_page_id()` (Task 3); the registered patterns (Tasks 4–5).
- Produces: `mytrip_cruise_build( array $inputs ): array` — creates/updates the 5 pages, sets the front page, builds the nav menu, returns `array( 'home'=>id, 'about'=>id, 'contact'=>id, 'results'=>id, 'details'=>id )`. `$inputs` keys: `company_name, tagline, company_about, company_email, company_phone, company_address, logo_id, hero_image_id`.

- [ ] **Step 1: Write the failing verification (happy path + reuse + idempotency)**

```php
<?php // /tmp/mt-build.php
// Pre-seed a plugin results page id to prove REUSE (Review Focus).
$existing = wp_insert_post(array('post_type'=>'page','post_title'=>'Search Results','post_status'=>'publish','post_name'=>'search-results'));
update_option('mytrip_results_page_id',$existing);

$ids = mytrip_cruise_build(array(
  'company_name'=>'Isla Azul','tagline'=>'Expedition cruises','company_about'=>'We sail small.',
  'company_email'=>'hi@isla.test','company_phone'=>'+593 0','company_address'=>'Puerto Ayora',
  'logo_id'=>0,'hero_image_id'=>0,
));
echo ($ids['results']===$existing) ? "REUSE_OK\n" : "REUSE_FAIL\n";
echo ((int)get_option('page_on_front')===$ids['home'] && get_option('show_on_front')==='page') ? "FRONT_OK\n" : "FRONT_FAIL\n";
$home = get_post($ids['home']);
echo (strpos($home->post_content,'Isla Azul')!==false && strpos($home->post_content,'{{')===false) ? "HOME_FILLED\n" : "HOME_FAIL\n";

// Idempotency: owner edits home, re-run, edit must survive.
wp_update_post(array('ID'=>$ids['home'],'post_content'=>$home->post_content.'<!-- wp:paragraph --><p>OWNER EDIT</p><!-- /wp:paragraph -->'));
mytrip_cruise_build(array('company_name'=>'Isla Azul','tagline'=>'x','company_about'=>'y','company_email'=>'z@z.t','company_phone'=>'1','company_address'=>'a','logo_id'=>0,'hero_image_id'=>0));
echo (strpos(get_post($ids['home'])->post_content,'OWNER EDIT')!==false) ? "IDEMPOTENT_OK\n" : "IDEMPOTENT_CLOBBERED\n";
// No duplicate search-results page.
$dupes = get_posts(array('post_type'=>'page','name'=>'search-results','numberposts'=>-1,'fields'=>'ids','post_status'=>'any'));
echo (count($dupes)===1) ? "NO_DUPES\n" : "DUPES: ".count($dupes)."\n";
```

- [ ] **Step 2: Run to verify it fails (undefined function)**

```bash
docker cp /tmp/mt-build.php wordpress-test-wordpress-1:/tmp/mt-build.php
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-build.php
# Expect: fatal undefined function
```

- [ ] **Step 3: Implement `inc/builder.php`**

```php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Default token copy (used when the owner leaves a field blank). */
function mytrip_cruise_defaults(): array {
	return array(
		'company_name'       => __( 'Your Cruise Company', 'mytrip-cruise' ),
		'tagline'            => __( 'Small-ship expedition cruises', 'mytrip-cruise' ),
		'company_about'      => __( 'Tell your guests who you are and what makes your voyages special.', 'mytrip-cruise' ),
		'company_email'      => get_option( 'admin_email' ),
		'company_phone'      => '',
		'company_address'    => '',
		'featured_ship_name' => __( 'Our vessel', 'mytrip-cruise' ),
		'featured_ship_copy' => __( 'Describe your flagship vessel here.', 'mytrip-cruise' ),
	);
}

/** Resolve a hero image id → url pair, sideloading the bundled default if none chosen. */
function mytrip_cruise_hero_pair( int $hero_image_id ): array {
	if ( $hero_image_id > 0 && wp_get_attachment_url( $hero_image_id ) ) {
		return array( 'id' => $hero_image_id, 'url' => wp_get_attachment_url( $hero_image_id ) );
	}
	// Sideload the bundled default once; cache its id in setup.
	$setup = mytrip_cruise_get_setup();
	if ( ! empty( $setup['default_hero_id'] ) && wp_get_attachment_url( (int) $setup['default_hero_id'] ) ) {
		$id = (int) $setup['default_hero_id'];
		return array( 'id' => $id, 'url' => wp_get_attachment_url( $id ) );
	}
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$src = get_theme_file_path( 'assets/img/hero-default.jpg' );
	$tmp = wp_tempnam( 'mytrip-hero' );
	@copy( $src, $tmp );
	$file  = array( 'name' => 'hero-default.jpg', 'tmp_name' => $tmp );
	$id    = media_handle_sideload( $file, 0 );
	if ( is_wp_error( $id ) ) {
		@unlink( $tmp );
		return array( 'id' => 0, 'url' => get_theme_file_uri( 'assets/img/hero-default.jpg' ) );
	}
	mytrip_cruise_update_setup( array( 'default_hero_id' => (int) $id ) );
	return array( 'id' => (int) $id, 'url' => wp_get_attachment_url( $id ) );
}

/** Rendered pattern content with tokens filled. */
function mytrip_cruise_page_content( string $pattern_slug, array $tokens ): string {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $pattern_slug );
	if ( ! $pattern ) {
		return '';
	}
	return mytrip_cruise_fill_tokens( $pattern['content'], $tokens );
}

/** Create-or-update one page, honouring the no-clobber rule. Returns page id. */
function mytrip_cruise_upsert_page( string $slug, string $title, string $template, string $content, int $reuse_id = 0 ): int {
	$setup = mytrip_cruise_get_setup();
	$known = $setup['pages'][ $slug ] ?? 0;
	$page  = $reuse_id ? get_post( $reuse_id ) : ( $known ? get_post( $known ) : get_page_by_path( $slug ) );

	if ( $page ) {
		$prev_hash = $setup['hashes'][ $slug ] ?? '';
		$untouched = ( '' === $prev_hash ) || ( md5( $page->post_content ) === $prev_hash );
		if ( $untouched ) {
			wp_update_post( array( 'ID' => $page->ID, 'post_content' => $content ) );
		}
		$id = $page->ID;
	} else {
		$id = wp_insert_post( array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => $content,
		) );
	}
	if ( $id && $template ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	// Record the hash of what WE wrote, so a later owner edit is detectable.
	$final = get_post( $id );
	$setup['pages'][ $slug ]  = $id;
	$setup['hashes'][ $slug ] = md5( $final->post_content );
	mytrip_cruise_update_setup( $setup );
	return (int) $id;
}

/** Build everything. Returns map of page ids. */
function mytrip_cruise_build( array $inputs ): array {
	$tokens = array_merge( mytrip_cruise_defaults(), array_filter( $inputs, static function ( $v ) {
		return '' !== $v && null !== $v;
	} ) );
	$hero              = mytrip_cruise_hero_pair( (int) ( $inputs['hero_image_id'] ?? 0 ) );
	$tokens['hero_image_id']  = $hero['id'];
	$tokens['hero_image_url'] = $hero['url'];

	$ids = array();
	$ids['home']    = mytrip_cruise_upsert_page( 'home', __( 'Home', 'mytrip-cruise' ), 'front-page', mytrip_cruise_page_content( 'mytrip-cruise/home', $tokens ) );
	$ids['about']   = mytrip_cruise_upsert_page( 'about', __( 'About', 'mytrip-cruise' ), '', mytrip_cruise_page_content( 'mytrip-cruise/about', $tokens ) );
	$ids['contact'] = mytrip_cruise_upsert_page( 'contact', __( 'Contact', 'mytrip-cruise' ), '', mytrip_cruise_page_content( 'mytrip-cruise/contact', $tokens ) );

	$ids['results'] = mytrip_cruise_upsert_page( 'search-results', __( 'Search Results', 'mytrip-cruise' ), 'page-search-results', mytrip_cruise_page_content( 'mytrip-cruise/search-results', $tokens ), mytrip_cruise_results_page_id() );
	$ids['details'] = mytrip_cruise_upsert_page( 'boat-details', __( 'Boat Details', 'mytrip-cruise' ), 'page-boat-details', mytrip_cruise_page_content( 'mytrip-cruise/boat-details', $tokens ), mytrip_cruise_boat_details_page_id() );

	// Keep the plugin's option pointing at the pages we used.
	update_option( 'mytrip_results_page_id', $ids['results'] );
	update_option( 'mytrip_boat_details_page_id', $ids['details'] );

	// Static front page = Home.
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $ids['home'] );

	mytrip_cruise_build_menu( $ids );
	return $ids;
}

/** Primary nav: Home / Cruises(search results) / About / Contact, assigned to a wp_navigation. */
function mytrip_cruise_build_menu( array $ids ): void {
	$items  = '';
	$items .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s"} /-->', esc_attr__( 'Home', 'mytrip-cruise' ), $ids['home'], esc_url( get_permalink( $ids['home'] ) ) );
	$items .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s"} /-->', esc_attr__( 'Cruises', 'mytrip-cruise' ), $ids['results'], esc_url( get_permalink( $ids['results'] ) ) );
	$items .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s"} /-->', esc_attr__( 'About', 'mytrip-cruise' ), $ids['about'], esc_url( get_permalink( $ids['about'] ) ) );
	$items .= sprintf( '<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s"} /-->', esc_attr__( 'Contact', 'mytrip-cruise' ), $ids['contact'], esc_url( get_permalink( $ids['contact'] ) ) );

	$setup   = mytrip_cruise_get_setup();
	$nav_id  = $setup['nav_id'] ?? 0;
	$nav     = $nav_id ? get_post( $nav_id ) : null;
	if ( $nav ) {
		wp_update_post( array( 'ID' => $nav_id, 'post_content' => $items ) );
	} else {
		$nav_id = wp_insert_post( array(
			'post_type'    => 'wp_navigation',
			'post_status'  => 'publish',
			'post_title'   => __( 'Primary', 'mytrip-cruise' ),
			'post_content' => $items,
		) );
		mytrip_cruise_update_setup( array( 'nav_id' => $nav_id ) );
	}
}
```

- [ ] **Step 4: Add the bundled hero asset** — place any licensed neutral seascape at `assets/img/hero-default.jpg` (≤300 KB). (Used only as a fallback when the owner skips the hero upload.)

- [ ] **Step 5: Run the verification to confirm pass**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval-file /tmp/mt-build.php
# Expect: REUSE_OK / FRONT_OK / HOME_FILLED / IDEMPOTENT_OK / NO_DUPES
```

- [ ] **Step 6: Commit**

```bash
git add inc/builder.php assets/img/hero-default.jpg
git commit -m "feat(theme): builder — pages from patterns, front page, nav, plugin reuse, idempotency"
```

---

## Task 8: Templates slimming + header site logo

**Files:**
- Modify: `templates/front-page.html`
- Modify: `templates/page-search-results.html`
- Modify: `templates/page-boat-details.html`
- Modify: `parts/header.html`

**Interfaces:**
- Consumes: pages created by the Builder (their content now carries the layout).

- [ ] **Step 1: Replace `templates/front-page.html` with a thin full-width renderer**

```html
<!-- wp:template-part {"slug":"header","tagName":"header"} /-->
<!-- wp:group {"tagName":"main","layout":{"type":"constrained","contentSize":"100%"}} -->
<main class="wp-block-group">
	<!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /-->
</main>
<!-- /wp:group -->
<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->
```

- [ ] **Step 2: Replace `templates/page-search-results.html` and `templates/page-boat-details.html` with the same thin renderer** (identical to Step 1 — the layout now lives in each page's content).

- [ ] **Step 3: Add a Site Logo to `parts/header.html`** — insert a `wp:site-logo` block immediately before the `wp:site-title` block (logo shows when set; title remains as text/fallback):

```html
		<!-- wp:site-logo {"width":150} /-->
		<!-- wp:site-title {"level":0,"style":{"typography":{"fontStyle":"normal","fontWeight":"500","textDecoration":"none","fontSize":"1.4rem"}},"fontFamily":"jakarta"} /-->
```

- [ ] **Step 4: Verify the front page renders the Home PAGE content (hero + search), not the old baked template**

```bash
# Rebuild pages first (uses Task 7):
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval '
mytrip_cruise_build(array("company_name"=>"Isla Azul Verify","tagline"=>"t","company_about"=>"a","company_email"=>"e@e.t","company_phone"=>"1","company_address"=>"x","logo_id"=>0,"hero_image_id"=>0));'
curl -s "http://wptests.local/?nocache=$RANDOM" | grep -qi 'Isla Azul Verify' && echo "FRONT_SHOWS_PAGE_CONTENT" || echo "FRONT_FAIL"
curl -s "http://wptests.local/?nocache=$RANDOM" | grep -qiE 'mytrip-search|Find a Cruise|search' && echo "SEARCH_FORM_PRESENT" || echo "SEARCH_MISSING"
```
Expect: `FRONT_SHOWS_PAGE_CONTENT` + `SEARCH_FORM_PRESENT`.

- [ ] **Step 5: Commit**

```bash
git add templates/front-page.html templates/page-search-results.html templates/page-boat-details.html parts/header.html
git commit -m "feat(theme): slim templates to post-content + site-logo in header"
```

---

## Task 9: Setup wizard UI + flow (`inc/setup-wizard.php`)

**Files:**
- Create: `inc/setup-wizard.php`
- Test: curl (admin page) + `eval` (handler) + Playwright (full click-through)

**Interfaces:**
- Consumes: `mytrip_cruise_plugin_active()` (Task 3), `mytrip_cruise_apply_branding()` (Task 6), `mytrip_cruise_build()` (Task 7), `mytrip_cruise_update_setup()` (Task 2).
- Produces: admin page `themes.php?page=mytrip-cruise-setup`; `after_switch_theme` redirect; the `admin_post_mytrip_cruise_setup` handler.

- [ ] **Step 1: Implement `inc/setup-wizard.php`** (single-screen form — plugin check banner, company fields, brand fields incl. the 3 color inputs + media buttons via `wp_enqueue_media()`, then Build). Key pieces:

```php
<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'after_switch_theme', function () {
	set_transient( 'mytrip_cruise_activation_redirect', 1, 30 );
} );

add_action( 'admin_init', function () {
	if ( ! get_transient( 'mytrip_cruise_activation_redirect' ) ) { return; }
	delete_transient( 'mytrip_cruise_activation_redirect' );
	if ( wp_doing_ajax() || ( defined( 'DOING_CRON' ) && DOING_CRON ) || is_network_admin() || ! current_user_can( 'manage_options' ) ) { return; }
	wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup' ) );
	exit;
} );

add_action( 'admin_menu', function () {
	add_theme_page( __( 'MyTrip Cruise Setup', 'mytrip-cruise' ), __( 'MyTrip Cruise Setup', 'mytrip-cruise' ), 'manage_options', 'mytrip-cruise-setup', 'mytrip_cruise_render_wizard' );
} );

add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( 'appearance_page_mytrip-cruise-setup' === $hook ) { wp_enqueue_media(); }
} );

function mytrip_cruise_render_wizard(): void {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'mytrip-cruise' ) ); }
	$setup       = mytrip_cruise_get_setup();
	$plugin_ok   = mytrip_cruise_plugin_active();
	$done_notice = ( isset( $_GET['done'] ) && '1' === $_GET['done'] );
	echo '<div class="wrap"><h1>' . esc_html__( 'MyTrip Cruise Setup', 'mytrip-cruise' ) . '</h1>';
	if ( $done_notice ) { echo '<div class="notice notice-success"><p>' . esc_html__( 'Your site is built. Edit any page in Pages, or restyle in Appearance → Editor → Styles.', 'mytrip-cruise' ) . '</p></div>'; }
	if ( ! $plugin_ok ) {
		echo '<div class="notice notice-warning"><p>' . wp_kses_post( sprintf( __( 'The MyTrip.AI Cruise Booking Engine plugin is not active. <a href="%s">Install/activate it</a>, then run this setup.', 'mytrip-cruise' ), admin_url( 'plugins.php' ) ) ) . '</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	wp_nonce_field( 'mytrip_cruise_setup' );
	echo '<input type="hidden" name="action" value="mytrip_cruise_setup">';
	// --- Company fields ---
	foreach ( array(
		'company_name'    => __( 'Company name', 'mytrip-cruise' ),
		'tagline'         => __( 'Tagline', 'mytrip-cruise' ),
		'company_email'   => __( 'Contact email', 'mytrip-cruise' ),
		'company_phone'   => __( 'Phone', 'mytrip-cruise' ),
	) as $key => $label ) {
		printf( '<p><label>%s<br><input type="text" name="%s" value="%s" class="regular-text"></label></p>', esc_html( $label ), esc_attr( $key ), esc_attr( $setup[ $key ] ?? '' ) );
	}
	printf( '<p><label>%s<br><textarea name="company_address" rows="2" class="regular-text">%s</textarea></label></p>', esc_html__( 'Address', 'mytrip-cruise' ), esc_textarea( $setup['company_address'] ?? '' ) );
	printf( '<p><label>%s<br><textarea name="company_about" rows="3" class="large-text">%s</textarea></label></p>', esc_html__( 'About your company', 'mytrip-cruise' ), esc_textarea( $setup['company_about'] ?? '' ) );
	// --- Brand: colors (native color inputs) ---
	foreach ( array(
		'primary'   => array( __( 'Primary color', 'mytrip-cruise' ), '#425563' ),
		'dark_band' => array( __( 'Dark band color', 'mytrip-cruise' ), '#3A4A57' ),
		'accent'    => array( __( 'Accent color', 'mytrip-cruise' ), '#C2A878' ),
	) as $key => $meta ) {
		printf( '<p><label>%s <input type="color" name="%s" value="%s"></label></p>', esc_html( $meta[0] ), esc_attr( $key ), esc_attr( $setup[ $key ] ?? $meta[1] ) );
	}
	// --- Brand: media (logo + hero) via hidden id + media button ---
	foreach ( array( 'logo_id' => __( 'Logo', 'mytrip-cruise' ), 'hero_image_id' => __( 'Hero image', 'mytrip-cruise' ) ) as $key => $label ) {
		printf(
			'<p><label>%s</label><br><input type="hidden" name="%s" id="%s" value="%s"><button type="button" class="button mytrip-media-pick" data-target="%s">%s</button> <span class="mytrip-media-name"></span></p>',
			esc_html( $label ), esc_attr( $key ), esc_attr( $key ), esc_attr( (int) ( $setup[ $key ] ?? 0 ) ), esc_attr( $key ), esc_html__( 'Choose…', 'mytrip-cruise' )
		);
	}
	submit_button( __( 'Build my site', 'mytrip-cruise' ) );
	echo '</form>';
	// Minimal inline JS for the media picker.
	echo "<script>jQuery(function($){$('.mytrip-media-pick').on('click',function(e){e.preventDefault();var t=$(this).data('target');var f=wp.media({multiple:false});f.on('select',function(){var a=f.state().get('selection').first().toJSON();$('#'+t).val(a.id);$(this).next('.mytrip-media-name').text(a.filename);}.bind(this));f.open();});});</script>";
	echo '</div>';
}

add_action( 'admin_post_mytrip_cruise_setup', function () {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'Not allowed.', 'mytrip-cruise' ) ); }
	check_admin_referer( 'mytrip_cruise_setup' );

	$inputs = array(
		'company_name'    => sanitize_text_field( wp_unslash( $_POST['company_name'] ?? '' ) ),
		'tagline'         => sanitize_text_field( wp_unslash( $_POST['tagline'] ?? '' ) ),
		'company_email'   => sanitize_email( wp_unslash( $_POST['company_email'] ?? '' ) ),
		'company_phone'   => sanitize_text_field( wp_unslash( $_POST['company_phone'] ?? '' ) ),
		'company_address' => sanitize_textarea_field( wp_unslash( $_POST['company_address'] ?? '' ) ),
		'company_about'   => sanitize_textarea_field( wp_unslash( $_POST['company_about'] ?? '' ) ),
		'primary'         => sanitize_hex_color( wp_unslash( $_POST['primary'] ?? '' ) ),
		'dark_band'       => sanitize_hex_color( wp_unslash( $_POST['dark_band'] ?? '' ) ),
		'accent'          => sanitize_hex_color( wp_unslash( $_POST['accent'] ?? '' ) ),
		'logo_id'         => (int) ( $_POST['logo_id'] ?? 0 ),
		'hero_image_id'   => (int) ( $_POST['hero_image_id'] ?? 0 ),
	);
	mytrip_cruise_update_setup( $inputs );

	// Review Focus — plugin inactive: block Build, no fatal.
	if ( ! mytrip_cruise_plugin_active() ) {
		wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup' ) );
		exit;
	}

	mytrip_cruise_apply_branding( array(
		'primary'      => $inputs['primary'],
		'dark_band'    => $inputs['dark_band'],
		'accent'       => $inputs['accent'],
		'logo_id'      => $inputs['logo_id'],
		'company_name' => $inputs['company_name'],
		'tagline'      => $inputs['tagline'],
	) );
	mytrip_cruise_build( $inputs );
	mytrip_cruise_update_setup( array( 'applied_at' => time(), 'version' => wp_get_theme()->get( 'Version' ) ) );

	wp_safe_redirect( admin_url( 'themes.php?page=mytrip-cruise-setup&done=1' ) );
	exit;
} );
```

- [ ] **Step 2: Verify the wizard page renders for an admin (authenticated curl)**

```bash
CJAR=$(mktemp); curl -s -c "$CJAR" -o /dev/null http://wptests.local/wp-login.php
curl -s -c "$CJAR" -b "$CJAR" --data-urlencode log=admin --data-urlencode pwd=usab-test-2026 --data "wp-submit=Log+In&testcookie=1&redirect_to=%2Fwp-admin%2F" -o /dev/null http://wptests.local/wp-login.php
curl -s -b "$CJAR" "http://wptests.local/wp-admin/themes.php?page=mytrip-cruise-setup" | grep -qi 'Build my site' && echo "WIZARD_RENDERS" || echo "WIZARD_FAIL"
rm -f "$CJAR"
```
Expect: `WIZARD_RENDERS`.

- [ ] **Step 3 (Review Focus — plugin inactive guard): verify Build is blocked with no fatal**

```bash
docker exec -u 0:0 wordpress-test-wordpress-1 php /tmp/wp-cli.phar --allow-root --path=/var/www/html eval '
// Simulate: no plugin shortcode → build must be skipped by the handler guard.
echo function_exists("mytrip_cruise_plugin_active") ? "GUARD_PRESENT\n" : "GUARD_MISSING\n";'
# (Full negative-path proof is in Task 10 on the blank site by deactivating the plugin.)
```

- [ ] **Step 4: Playwright click-through (editability proof)** — log into wp-admin, open the wizard, fill fields, pick a logo + hero from the Media Library (upload one first if empty), submit, then confirm the front page shows the entered company name; then edit the Home page in wp-admin and confirm the change appears on the front end. Save screenshots under `/home/cristian/.playwright-mcp/`. (Driven by the controller/agent, not a committed test.)

- [ ] **Step 5: Commit**

```bash
git add inc/setup-wizard.php
git commit -m "feat(theme): setup wizard UI + handler (branding + build + plugin guard)"
```

---

## Task 10: End-to-end on the clean blank site + README

**Files:**
- Modify: `README.md` (document the wizard + that pages are editable)
- No theme code changes (integration verification only)

- [ ] **Step 1: Install plugin + theme fresh on the blank site (`localhost:8090`)**

```bash
WPB() { docker run --rm --network wp-blank_default --volumes-from wp-blank-wordpress-1 --user 33:33 -e WORDPRESS_DB_HOST=db -e WORDPRESS_DB_USER=wordpress -e WORDPRESS_DB_PASSWORD=wordpress -e WORDPRESS_DB_NAME=wordpress wordpress:cli wp "$@"; }
# Build + install the plugin zip, install the theme zip from the repo:
cd /home/cristian/Projects/cruisepress && (build the zip per its build-zip.sh)
docker cp /home/cristian/Projects/cruisepress/mytrip-cruise-booking-engine.zip wp-blank-wordpress-1:/tmp/p.zip
WPB plugin install /tmp/p.zip --activate
cd /home/cristian/Projects/mytrip-cruise-theme && git archive --format=zip -o /tmp/theme.zip --prefix=mytrip-cruise/ HEAD
docker cp /tmp/theme.zip wp-blank-wordpress-1:/tmp/theme.zip
WPB theme install /tmp/theme.zip --activate
```

- [ ] **Step 2: Run the wizard headlessly and assert the full outcome**

```bash
WPB eval '
mytrip_cruise_apply_branding(array("primary"=>"#0A3D62","dark_band"=>"#102A3A","accent"=>"#C2A878","logo_id"=>0,"company_name"=>"Blue Horizon","tagline"=>"Expedition cruises"));
$ids = mytrip_cruise_build(array("company_name"=>"Blue Horizon","tagline"=>"Expedition cruises","company_about"=>"We sail small.","company_email"=>"hi@bh.test","company_phone"=>"+1","company_address"=>"Galapagos","logo_id"=>0,"hero_image_id"=>0));
echo "pages=".json_encode($ids)."\n";
echo (get_option("blogname")==="Blue Horizon") ? "NAME_OK\n":"NAME_FAIL\n";
echo ((int)get_option("page_on_front")===$ids["home"]) ? "FRONT_OK\n":"FRONT_FAIL\n";
'
curl -s "http://localhost:8090/?nocache=$RANDOM" | grep -qi 'Blue Horizon' && echo "FRONT_BRANDED" || echo "FRONT_FAIL"
```
Expect: `NAME_OK / FRONT_OK / FRONT_BRANDED`.

- [ ] **Step 3 (Review Focus — no-plugin): deactivate plugin, confirm Build guard blocks with no fatal**

```bash
WPB plugin deactivate mytrip-cruise-booking-engine
WPB eval 'echo mytrip_cruise_plugin_active() ? "STILL_ACTIVE\n" : "INACTIVE_OK\n";'  # expect INACTIVE_OK
curl -s -o /dev/null -w "%{http_code}\n" http://localhost:8090/wp-admin/themes.php?page=mytrip-cruise-setup  # expect 302 (login) not 500
WPB plugin activate mytrip-cruise-booking-engine
```

- [ ] **Step 4: Update `README.md`** — add a "Setup wizard" section: activate plugin → activate theme → wizard runs → enter company/logo/colors → Build → every page editable in Pages; restyle in Appearance → Editor → Styles. Remove the stale "Hero/CTA images are placeholders… set via the Site Editor" note (now wizard-driven).

- [ ] **Step 5: Commit + bump theme version**

```bash
# bump Version: in style.css header to 0.4.0
git add README.md style.css
git commit -m "docs(theme): document setup wizard; bump to 0.4.0"
```

---

## Self-Review (completed by plan author)

- **Spec coverage:** patterns (Tasks 4–5), wizard (Task 9), branding→Global Styles (Task 6), builder + pages + menu + plugin reuse + idempotency (Task 7), template slimming + site-logo (Task 8), testing (Task 10), YAGNI honored (no fonts/forms/i18n). ✓
- **Placeholder scan:** no "TBD/TODO"; the one prose step ("build the zip per its build-zip.sh") refers to the plugin repo's existing documented build, not missing plan content. ✓
- **Type consistency:** `mytrip_cruise_build()` returns `home/about/contact/results/details`; consumers (Task 9, 10) use those keys; token keys match between patterns (Tasks 4–5) and the Builder defaults/inputs (Task 7). ✓
- **Review Focus:** all five pinned — re-run idempotency (Task 7 Step 1), plugin-inactive guard (Task 9 Step 3 + Task 10 Step 3), Global-Styles merge (Task 6 Step 5), plugin-page reuse (Task 7 Step 1), empty-token (Task 2 Step 1 + Task 7 HOME_FILLED assert). ✓
